<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LimitsTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'amoeba river 42';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Referer', 'http://localhost:5173/');
        $this->freezeTime();
        User::factory()->create(['email' => 'buyer@example.com', 'password' => self::PASSWORD]);
    }

    public function test_five_failures_per_minute_for_one_email_and_address(): void
    {
        $this->fail5();

        // Even the right password must wait, or guessing would still be possible.
        $this->signIn(self::PASSWORD)->assertTooManyRequests()
            ->assertHeader('Retry-After', '60')->assertJson(['message' => 'Too many attempts. Try again in 60 seconds.']);

        $this->travel(61)->seconds();
        $this->signIn(self::PASSWORD)->assertOk();
    }

    public function test_another_address_and_another_email_are_not_affected(): void
    {
        $this->fail5();

        $this->signIn(self::PASSWORD, address: '203.0.113.9')->assertOk();
        $this->signIn('wrong', 'other@example.com')->assertUnprocessable();
    }

    public function test_a_success_forgets_earlier_failures(): void
    {
        for ($round = 0; $round < 3; $round++) {
            for ($i = 0; $i < 4; $i++) {
                $this->signIn('wrong')->assertUnprocessable();
            }
            $this->signIn(self::PASSWORD)->assertOk();
            $this->travel(61)->seconds();
        }
    }

    public function test_twenty_attempts_per_minute_for_one_address(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->signIn('wrong', "person{$i}@example.com")->assertUnprocessable();
        }

        $this->signIn('wrong', 'person21@example.com')->assertTooManyRequests();
    }

    public function test_thirty_failures_per_hour_for_one_email_from_anywhere(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $this->signIn('wrong', address: "203.0.113.{$i}")->assertUnprocessable();
        }

        $this->signIn('wrong', address: '203.0.113.99')->assertTooManyRequests();
        $this->travel(61)->minutes();
        $this->signIn(self::PASSWORD, address: '203.0.113.99')->assertOk();
    }

    public function test_successes_do_not_count_towards_the_hour(): void
    {
        for ($i = 1; $i <= 35; $i++) {
            $this->signIn(self::PASSWORD, address: "203.0.113.{$i}")->assertOk();
        }
    }

    public function test_one_ipv6_network_counts_as_one_address(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->signIn('wrong', address: "2001:db8:1:2::{$i}")->assertUnprocessable();
        }

        $this->signIn('wrong', address: '2001:db8:1:2:ffff::1')->assertTooManyRequests();
        $this->signIn('wrong', address: '2001:db8:1:3::1')->assertUnprocessable();
    }

    public function test_ten_registrations_per_hour_for_one_address(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->register("new{$i}@example.com")->assertCreated();
        }

        $this->register('late@example.com')->assertTooManyRequests()->assertJson(['message' => 'Too many attempts. Try again in 60 minutes.']);
        $this->assertFalse(User::where('email', 'late@example.com')->exists());
    }

    public function test_trying_taken_emails_counts_but_typing_mistakes_do_not(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->register('new@example.com', 'different')->assertUnprocessable();
        }
        for ($i = 0; $i < 10; $i++) {
            $this->register('buyer@example.com')->assertJsonValidationErrors('email');
        }

        $this->register('buyer@example.com')->assertTooManyRequests();
    }

    public function test_emails_and_addresses_are_not_stored_as_text(): void
    {
        config(['cache.default' => 'database']);
        $this->app->forgetInstance(RateLimiter::class);
        $this->signIn('wrong');

        $keys = DB::table('cache')->pluck('key')->implode(' ');
        $this->assertStringContainsString('sign-in', $keys);
        $this->assertStringNotContainsString('buyer@example.com', $keys);
        $this->assertStringNotContainsString('127.0.0.1', $keys);
    }

    private function fail5(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->signIn('wrong')->assertUnprocessable();
        }
    }

    private function signIn(string $password, string $email = 'buyer@example.com', string $address = '127.0.0.1'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $address])
            ->postJson('/api/login', ['email' => $email, 'password' => $password]);
    }

    private function register(string $email, string $confirmation = self::PASSWORD): TestResponse
    {
        return $this->postJson('/api/register', ['email' => $email, 'password' => self::PASSWORD, 'password_confirmation' => $confirmation]);
    }
}
