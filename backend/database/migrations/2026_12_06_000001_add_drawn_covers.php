<?php

use Database\Seeders\Covers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Drawn covers (decision 152). The same SQL is in docs/database.md.
return new class extends Migration
{
    public function up(): void
    {
        // A symbol the frontend draws, like "sword". Empty for games without a drawing: they keep a plain pattern.
        // For games with a motif, cover_pattern names the background scene, like "fantasy".
        DB::statement('ALTER TABLE games ADD COLUMN cover_motif text NULL');

        // The public store already has games. An empty database gets the covers from the seeder.
        app(Covers::class)->fill();
    }

    public function down(): void
    {
        // The plain patterns come back, the old random colours do not: any colour still works.
        DB::statement("UPDATE games SET cover_pattern = 'dots' WHERE cover_motif IS NOT NULL");
        DB::statement('ALTER TABLE games DROP COLUMN cover_motif');
    }
};
