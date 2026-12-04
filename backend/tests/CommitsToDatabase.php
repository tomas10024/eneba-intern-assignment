<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;

/**
 * Really commits and empties the tables afterwards. RefreshDatabase wraps a test in one transaction,
 * which hides its rows from other connections and hides a provider call inside a transaction.
 */
trait CommitsToDatabase
{
    protected function setUpCommitsToDatabase(): void
    {
        if (! RefreshDatabaseState::$migrated) {
            $this->artisan('migrate:fresh');
            RefreshDatabaseState::$migrated = true;
        }

        $this->emptyTables();
        $this->beforeApplicationDestroyed($this->emptyTables(...));
    }

    private function emptyTables(): void
    {
        $tables = DB::table('pg_tables')->where('schemaname', 'public')->where('tablename', '<>', 'migrations')->pluck('tablename');

        DB::statement('TRUNCATE '.$tables->implode(', ').' RESTART IDENTITY CASCADE');
        DB::disconnect();
    }
}
