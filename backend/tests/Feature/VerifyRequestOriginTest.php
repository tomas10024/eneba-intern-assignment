<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VerifyRequestOriginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/test-address', fn (Request $request) => ['address' => $request->ip()]);
        config(['services.origin.secret' => 'right-secret']);
    }

    public function test_a_request_without_the_secret_is_refused(): void
    {
        $this->getJson('/api/test-address')->assertForbidden();
        $this->getJson('/api/test-address', ['X-Origin-Secret' => 'wrong'])->assertForbidden();
    }

    public function test_the_visitor_address_is_used_when_the_secret_is_right(): void
    {
        $this->getJson('/api/test-address', [
            'X-Origin-Secret' => 'right-secret',
            'X-Vercel-Forwarded-For' => '203.0.113.7',
        ])->assertOk()->assertJson(['address' => '203.0.113.7']);
    }

    public function test_health_needs_no_secret(): void
    {
        $this->getJson('/api/health')->assertOk();
    }

    public function test_production_refuses_everything_when_the_secret_is_missing(): void
    {
        config(['services.origin.secret' => null]);
        $this->app['env'] = 'production';

        $this->getJson('/api/test-address')->assertForbidden();
    }

    public function test_a_faked_address_is_ignored_locally(): void
    {
        config(['services.origin.secret' => null]);

        $this->getJson('/api/test-address', ['X-Forwarded-For' => '203.0.113.7'])
            ->assertOk()
            ->assertJson(['address' => '127.0.0.1']);
    }
}
