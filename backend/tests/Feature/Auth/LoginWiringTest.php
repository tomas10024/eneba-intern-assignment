<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginWiringTest extends TestCase
{
    use RefreshDatabase;

    private const array OUR_PAGE = ['Referer' => 'http://localhost:5173/'];

    public function test_a_guest_is_refused(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->getJson('/api/user', self::OUR_PAGE)->assertUnauthorized();
    }

    public function test_a_guest_is_refused_even_without_asking_for_json(): void
    {
        $this->get('/api/user')->assertUnauthorized();
    }

    public function test_an_unknown_bearer_token_is_refused_without_an_error(): void
    {
        $this->getJson('/api/user', ['Authorization' => 'Bearer something'])->assertUnauthorized();
    }

    public function test_a_signed_in_user_gets_only_the_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/user')->assertOk()->assertExactJson(['email' => $user->email]);
    }

    public function test_the_session_cookie_works_only_for_our_frontend(): void
    {
        $this->assertNotNull($this->getJson('/api/user', self::OUR_PAGE)->getCookie(config('session.cookie')));
        $this->assertNull($this->getJson('/api/user', ['Referer' => 'https://example.com/'])->getCookie(config('session.cookie')));
    }

    public function test_requests_from_elsewhere_cannot_sign_in_and_cause_no_error(): void
    {
        foreach (['login', 'register', 'logout'] as $action) {
            $this->postJson("/api/{$action}")->assertForbidden();
            $this->postJson("/api/{$action}", [], ['Referer' => 'https://example.com/'])->assertForbidden();
        }
    }

    public function test_public_addresses_create_no_session(): void
    {
        config(['session.driver' => 'database']);
        Route::middleware('api')->get('/api/public-example', fn () => ['ok' => true]);

        $response = $this->getJson('/api/public-example', self::OUR_PAGE)->assertOk();

        $this->assertNull($response->getCookie(config('session.cookie')));
        $this->assertSame(0, DB::table('sessions')->count());
    }

    public function test_the_csrf_cookie_is_issued(): void
    {
        $this->get('/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
    }

    public function test_another_site_cannot_send_a_request_for_the_visitor(): void
    {
        $this->checkRequestForgery();

        $this->postJson('/api/logout', [], self::OUR_PAGE)->assertStatus(419);
        $this->postJson('/api/logout', [], [...self::OUR_PAGE, 'Sec-Fetch-Site' => 'cross-site'])->assertStatus(419);
        $this->postJson('/api/logout', [], [...self::OUR_PAGE, 'Sec-Fetch-Site' => 'same-site'])->assertStatus(419);
        $this->postJson('/api/logout', [], [...self::OUR_PAGE, 'X-CSRF-TOKEN' => 'wrong'])->assertStatus(419);
    }

    public function test_our_page_passes_with_the_browser_header_or_the_token(): void
    {
        $this->checkRequestForgery();

        $this->postJson('/api/logout', [], [...self::OUR_PAGE, 'Sec-Fetch-Site' => 'same-origin'])->assertNoContent();
        $this->withSession(['_token' => 'right'])
            ->postJson('/api/logout', [], [...self::OUR_PAGE, 'X-CSRF-TOKEN' => 'right'])->assertNoContent();
    }

    /** Laravel skips this check in tests, so without this the tests would pass even if it was missing. */
    private function checkRequestForgery(): void
    {
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
    }
}
