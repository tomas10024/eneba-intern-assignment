<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_answers_without_touching_the_database(): void
    {
        config(['session.driver' => 'database']);
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $this->getJson('/api/health', ['Referer' => 'http://localhost:5173/'])
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);

        $this->assertSame(0, $queries);
    }
}
