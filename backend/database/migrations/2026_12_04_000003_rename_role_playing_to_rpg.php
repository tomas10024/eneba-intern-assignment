<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Eneba's genre name, so search finds "rpg" too (decision B41). It was first added to an earlier migration
// that the public database had already run, so it never reached it (B72). A new database gets "RPG" from the seeders.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            UPDATE genres SET name = 'RPG' WHERE slug = 'rpg';
            UPDATE products SET search_text = replace(search_text, 'role playing', 'rpg') WHERE search_text LIKE '%role playing%';
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            UPDATE genres SET name = 'Role-playing' WHERE slug = 'rpg';
            UPDATE products SET search_text = replace(search_text, 'rpg', 'role playing') WHERE search_text LIKE '%rpg%';
            SQL);
    }
};
