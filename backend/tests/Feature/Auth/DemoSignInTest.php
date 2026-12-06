<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Decision 150: "Sign in as demo buyer". */
class DemoSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Referer', 'http://localhost:5173/');
        $this->freezeTime();
    }

    public function test_the_button_signs_in_as_the_demo_buyer(): void
    {
        $demo = User::query()->create(config('ameba.demo'));

        $this->postJson('/api/login/demo')->assertOk()->assertExactJson(['email' => 'demo@example.com']);

        $this->assertAuthenticatedAs($demo, 'web');
        $this->getJson('/api/user')->assertOk()->assertExactJson(['email' => 'demo@example.com']);
    }

    public function test_the_written_down_password_works_too(): void
    {
        User::query()->create(config('ameba.demo'));

        $this->postJson('/api/login', config('ameba.demo'))->assertOk();
    }

    public function test_wrong_passwords_typed_by_others_do_not_lock_the_button(): void
    {
        User::query()->create(config('ameba.demo'));

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/login', ['email' => 'demo@example.com', 'password' => 'wrong']);
        }
        $this->postJson('/api/login', config('ameba.demo'))->assertTooManyRequests();

        $this->postJson('/api/login/demo')->assertOk();
    }

    public function test_one_address_can_press_it_20_times_a_minute(): void
    {
        User::query()->create(config('ameba.demo'));

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/login/demo')->assertOk();
        }
        $this->postJson('/api/login/demo')->assertTooManyRequests();
    }

    public function test_without_the_demo_buyer_it_says_so(): void
    {
        $this->postJson('/api/login/demo')->assertNotFound();
        $this->assertGuest('web');
    }
}
