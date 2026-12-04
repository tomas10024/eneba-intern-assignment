<?php

namespace Tests\Feature\Catalogue;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** A small store whose every case is known. */
abstract class CatalogueTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Cheapest price that can be bought: alpha-steam 10.00 (Dan is cheaper, but his shop is closed),
        // alpha-gog 8.00, beta-steam 30.00, gamma-steam 13.00 (Anna's offer has no key), card 25.00.
        // beta-gog is hidden.
        DB::unprepared(<<<'SQL'
            INSERT INTO countries VALUES ('LT', 'Lithuania'), ('US', 'United States');
            INSERT INTO regions (id, name, slug) VALUES (1, 'Europe', 'europe'), (2, 'United States', 'us');
            INSERT INTO country_region VALUES (1, 'LT'), (2, 'US');
            INSERT INTO platforms (id, name, slug) VALUES (1, 'Steam', 'steam'), (2, 'GOG', 'gog');
            INSERT INTO editions (id, name) VALUES (1, 'Standard');
            INSERT INTO genres (id, name, slug) VALUES (1, 'Role-playing', 'rpg'), (2, 'Action', 'action');
            INSERT INTO games (id, type, title, normalized_title, slug, description, cover_color, cover_pattern, released_on) VALUES
                (1, 'game', 'Alpha', 'alpha', 'alpha', '', '#112233', 'dots', '2020-01-01'),
                (2, 'game', 'Beta', 'beta', 'beta', '', '#112233', 'dots', '2022-01-01'),
                (3, 'dlc', 'Gamma', 'gamma', 'gamma', '', '#112233', 'dots', '2021-01-01'),
                (4, 'gift_card', 'Card', 'card', 'card', '', '#112233', 'dots', '2019-01-01');
            INSERT INTO game_genre VALUES (1, 1), (2, 2), (3, 1), (3, 2);
            INSERT INTO products (id, game_id, edition_id, platform_id, region_id, slug, title, search_text, sold_count, is_active) VALUES
                (1, 1, 1, 1, 1, 'alpha-steam', 'Alpha Steam', '', 10, true),
                (2, 1, 1, 2, 2, 'alpha-gog', 'Alpha GOG', '', 5, true),
                (3, 2, 1, 1, 1, 'beta-steam', 'Beta Steam', '', 30, true),
                (4, 3, 1, 1, 2, 'gamma-steam', 'Gamma Steam', '', 1, true),
                (5, 4, 1, 1, 1, 'card', 'Card', '', 20, true),
                (6, 2, 1, 2, 1, 'beta-gog', 'Beta GOG', '', 99, false);
            INSERT INTO sellers (id, name, slug, rating, review_count, is_verified, is_active) VALUES
                (1, 'Anna', 'anna', 9.5, 10, true, true), (2, 'Bob', 'bob', 9.9, 100, false, true),
                (3, 'Cara', 'cara', 9.0, 10, false, true), (4, 'Dan', 'dan', 9.99, 1, true, false);
            INSERT INTO offers (id, product_id, seller_id, price_cents) VALUES
                (1, 1, 1, 2000), (2, 1, 2, 1500), (3, 1, 3, 1000), (4, 1, 4, 500),
                (5, 2, 2, 800), (6, 3, 3, 3000), (7, 4, 1, 1200), (8, 4, 2, 1300), (9, 5, 3, 2500), (10, 6, 1, 100);
            INSERT INTO game_keys (offer_id, encrypted_code, code_hash)
                SELECT offer_id, 'x', 'hash' || offer_id FROM unnest(ARRAY[1, 2, 3, 4, 5, 6, 8, 9, 10]) AS offer_id;
            SQL);
    }
}
