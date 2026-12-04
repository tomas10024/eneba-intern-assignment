<?php

use Database\Seeders\ProductDetails;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Details for the product page (decisions 126 and 127). The same SQL is in docs/database.md.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            -- Ratings from 0 to 10 with two decimals, like "9.87 Superb".
            ALTER TABLE sellers DROP CONSTRAINT sellers_rating_check;
            ALTER TABLE sellers ALTER COLUMN rating TYPE numeric(4,2) USING rating * 2;
            ALTER TABLE sellers ADD CONSTRAINT sellers_rating_check CHECK (rating BETWEEN 0 AND 10);
            ALTER TABLE sellers ADD COLUMN is_verified boolean NOT NULL DEFAULT false;

            ALTER TABLE games
                ADD COLUMN publisher            text NULL,
                ADD COLUMN languages            text[] NOT NULL DEFAULT '{}',
                ADD COLUMN system_requirements  jsonb NULL, -- PC only: {"minimum": {...}, "recommended": {...}}
                ADD COLUMN rating               numeric(3,2) NULL CHECK (rating BETWEEN 1 AND 5),
                ADD COLUMN rating_count         integer NOT NULL DEFAULT 0 CHECK (rating_count >= 0),
                ADD CONSTRAINT rating_has_count CHECK ((rating IS NULL) = (rating_count = 0));

            ALTER TABLE platforms
                ADD COLUMN works_on          text[] NOT NULL DEFAULT '{}',
                ADD COLUMN activation_steps  text[] NOT NULL DEFAULT '{}',
                ADD COLUMN notice            text NULL;

            -- Eneba's genre name. Search finds "rpg" too (decision B41).
            UPDATE genres SET name = 'RPG' WHERE slug = 'rpg';
            UPDATE products SET search_text = replace(search_text, 'role playing', 'rpg') WHERE search_text LIKE '%role playing%';
            SQL);

        // The public store already has games and sellers. An empty database gets them from the seeders.
        app(ProductDetails::class)->fill();
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            UPDATE genres SET name = 'Role-playing' WHERE slug = 'rpg';
            UPDATE products SET search_text = replace(search_text, 'rpg', 'role playing') WHERE search_text LIKE '%rpg%';
            ALTER TABLE platforms DROP COLUMN works_on, DROP COLUMN activation_steps, DROP COLUMN notice;
            ALTER TABLE games DROP CONSTRAINT rating_has_count, DROP COLUMN publisher, DROP COLUMN languages,
                DROP COLUMN system_requirements, DROP COLUMN rating, DROP COLUMN rating_count;
            ALTER TABLE sellers DROP COLUMN is_verified;
            ALTER TABLE sellers DROP CONSTRAINT sellers_rating_check;
            ALTER TABLE sellers ALTER COLUMN rating TYPE numeric(2,1) USING round(rating / 2, 1);
            ALTER TABLE sellers ADD CONSTRAINT sellers_rating_check CHECK (rating BETWEEN 0 AND 5);
            SQL);
    }
};
