<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginWiringTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_refused(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_a_guest_is_refused_even_without_asking_for_json(): void
    {
        $this->get('/api/user')->assertUnauthorized();
    }

    public function test_a_signed_in_user_gets_only_safe_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/user')->assertOk()->assertExactJson([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }

    public function test_the_session_cookie_works_only_for_our_frontend(): void
    {
        $this->assertNotNull(
            $this->getJson('/api/user', ['Referer' => 'http://localhost:5173/'])
                ->getCookie(config('session.cookie')),
        );

        $this->assertNull(
            $this->getJson('/api/user', ['Referer' => 'https://example.com/'])
                ->getCookie(config('session.cookie')),
        );
    }

    public function test_the_csrf_cookie_is_issued(): void
    {
        $this->get('/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN');
    }
}
