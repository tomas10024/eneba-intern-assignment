<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_runs_on_the_postgres_test_database(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertSame('ameba_test', DB::connection()->getDatabaseName());
    }

    public function test_trigram_search_finds_a_word_with_a_typo(): void
    {
        $similarity = DB::scalar('SELECT word_similarity(?, ?)', ['cyberpnk', 'cyberpunk 2077']);

        $this->assertGreaterThan(0.5, (float) $similarity);
    }

    public function test_accents_can_be_removed(): void
    {
        $this->assertSame('Pokemon', DB::scalar("SELECT unaccent('Pokémon')"));
    }

    /** The checkout depends on this: two buyers must never get the same row. */
    public function test_two_connections_skip_each_others_locked_rows(): void
    {
        $first = $this->separateConnection();
        $second = $this->separateConnection();

        $first->exec('DROP TABLE IF EXISTS lock_check');
        $first->exec('CREATE TABLE lock_check (id int PRIMARY KEY)');

        try {
            $first->exec('INSERT INTO lock_check VALUES (1), (2)');
            $sql = 'SELECT id FROM lock_check ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED';

            $first->beginTransaction();
            $second->beginTransaction();

            $this->assertSame(1, $first->query($sql)->fetchColumn());
            $this->assertSame(2, $second->query($sql)->fetchColumn());
        } finally {
            $second->inTransaction() && $second->rollBack();
            $first->inTransaction() && $first->rollBack();
            $first->exec('DROP TABLE IF EXISTS lock_check');
        }
    }

    private function separateConnection(): PDO
    {
        $config = config('database.connections.pgsql');

        return new PDO(
            "pgsql:host={$config['host']};port={$config['port']};dbname={$config['database']}",
            $config['username'],
            $config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
    }
}
