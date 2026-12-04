<?php

use Database\Seeders\HomeSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Eneba's home page blocks (decision 133). The same SQL is in docs/database.md.
return new class extends Migration
{
    public function up(): void
    {
        $hadBlocks = DB::table('home_blocks')->exists();

        DB::unprepared(<<<'SQL'
            DELETE FROM home_blocks;
            ALTER TABLE home_blocks DROP CONSTRAINT home_blocks_block_type_check;
            ALTER TABLE home_blocks
                ADD CONSTRAINT home_blocks_block_type_check CHECK (block_type IN ('banners', 'shortcuts', 'recently_viewed',
                    'recommended', 'bestsellers', 'deals', 'gift_cards', 'categories')),
                ADD CONSTRAINT home_blocks_block_type_key UNIQUE (block_type), -- U5: one address per block
                ADD COLUMN link_url text NULL CHECK (link_url ~ '^/($|[^/\\])'); -- "Show all", only inside Ameba
            SQL);

        // The public store already had the old blocks. An empty database gets them from the seeders.
        if ($hadBlocks) {
            DB::table('home_blocks')->insert(HomeSeeder::blocks());
        }
    }

    public function down(): void
    {
        $hadBlocks = DB::table('home_blocks')->exists();

        DB::unprepared(<<<'SQL'
            DELETE FROM home_blocks;
            ALTER TABLE home_blocks DROP COLUMN link_url, DROP CONSTRAINT home_blocks_block_type_key,
                DROP CONSTRAINT home_blocks_block_type_check;
            ALTER TABLE home_blocks ADD CONSTRAINT home_blocks_block_type_check CHECK (block_type IN (
                'banners', 'categories', 'bestsellers', 'deals', 'recently_viewed', 'recommended'));
            SQL);

        if ($hadBlocks) {
            DB::unprepared(<<<'SQL'
                INSERT INTO home_blocks (block_type, title, item_limit, sort_order) VALUES
                    ('banners', 'Featured', 4, 1), ('categories', 'Categories', 8, 2), ('bestsellers', 'Bestsellers', 10, 3),
                    ('deals', 'Best deals', 10, 4), ('recently_viewed', 'Recently viewed', 10, 5), ('recommended', 'Recommended for you', 10, 6);
                SQL);
        }
    }
};
