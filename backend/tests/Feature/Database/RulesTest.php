<?php

namespace Tests\Feature\Database;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Every rule in PLAN.md marked "Database" must hold even if the code forgets it. */
class RulesTest extends TestCase
{
    use RefreshDatabase;

    private const string ID_A = '00000000-0000-0000-0000-00000000000a';

    private const string ID_B = '00000000-0000-0000-0000-00000000000b';

    protected function setUp(): void
    {
        parent::setUp();

        // Two sellers offer product 1. Buyer 1 has a pending order for one key of offer 1.
        DB::unprepared(<<<'SQL'
            INSERT INTO users (id, email, password) VALUES (1, 'buyer@example.com', 'x'), (2, 'other@example.com', 'x');
            INSERT INTO countries VALUES ('LT', 'Lithuania'), ('US', 'United States');
            INSERT INTO regions (id, name, slug) VALUES (1, 'Europe', 'europe');
            INSERT INTO country_region VALUES (1, 'LT');
            INSERT INTO platforms (id, name, slug) VALUES (1, 'Steam', 'steam');
            INSERT INTO editions (id, name) VALUES (1, 'Standard');
            INSERT INTO games (id, type, title, normalized_title, slug, description, cover_color, cover_pattern, released_on) VALUES
                (1, 'game', 'Game', 'game', 'game', '', '#112233', 'dots', '2020-01-01'),
                (2, 'dlc', 'First', 'first', 'first', '', '#112233', 'dots', '2020-01-01'),
                (3, 'dlc', 'Second', 'second', 'second', '', '#112233', 'dots', '2020-01-01');
            INSERT INTO game_aliases (game_id, alias, normalized) VALUES (1, 'GTA V', 'gta 5');
            INSERT INTO products (id, game_id, edition_id, platform_id, region_id, slug, title, search_text) VALUES (1, 1, 1, 1, 1, 'game', 'Game', 'game');
            INSERT INTO sellers (id, name, slug, rating, review_count) VALUES (1, 'A', 'a', 4.9, 1), (2, 'B', 'b', 4.8, 1);
            INSERT INTO offers (id, product_id, seller_id, price_cents, old_price_cents) VALUES (1, 1, 1, 100, 200), (2, 1, 2, 120, NULL);
            INSERT INTO orders (id, user_id, status, idempotency_key, cart_hash, total_cents, reserved_until, payment_provider, payment_session_id, payment_session_expires_at)
                VALUES (1, 1, 'pending', '00000000-0000-0000-0000-00000000000a', repeat('a', 64), 100, now() + interval '10 minutes', 'simulated', 'session-1', now() + interval '30 minutes');
            INSERT INTO order_items (id, order_id, offer_id, quantity, product_title, seller_name, unit_price_cents) VALUES (1, 1, 1, 1, 'Game', 'A', 100);
            INSERT INTO game_keys (id, offer_id, encrypted_code, code_hash, status, order_item_id) VALUES
                (1, 1, 'x', repeat('a', 64), 'reserved', 1), (2, 2, 'x', repeat('b', 64), 'available', NULL);
            INSERT INTO key_reveals (game_key_id, user_id) VALUES (2, 1);
            INSERT INTO payment_events (provider, event_id, event_type, payload) VALUES ('simulated', 'event-1', 'paid', '{}');
            INSERT INTO simulated_payment_sessions (order_id, amount_cents, expires_at) VALUES (1, 100, now() + interval '30 minutes');
            INSERT INTO home_blocks (block_type, title, sort_order, item_limit) VALUES ('deals', 'Deals', 1, 10);
            INSERT INTO product_views (product_id, user_id) VALUES (1, 2);
            INSERT INTO product_views (product_id, guest_id) VALUES (1, '00000000-0000-0000-0000-00000000000a');

            -- The rows above have fixed IDs, so automatic IDs must start further away.
            SELECT setval(sequence, nextval(sequence) + 1000)
            FROM (SELECT pg_get_serial_sequence(t, 'id')::regclass AS sequence
                  FROM unnest(ARRAY['users', 'games', 'products', 'offers', 'orders', 'order_items', 'game_keys']) t) s;
            SQL);
    }

    /** @return array<string, array{string, string}> what is tried, and what must refuse it */
    public static function brokenRules(): array
    {
        $a = "'".self::ID_A."'";
        $b = "'".self::ID_B."'";
        $paid = 'paid_at = now(), paid_amount_cents = 100';

        return [
            'G1 price of zero' => ['UPDATE offers SET price_cents = 0 WHERE id = 2', 'offers_price_cents_check'],
            'G1 negative price' => ['UPDATE offers SET price_cents = -5 WHERE id = 2', 'offers_price_cents_check'],
            'G1 order total of zero' => ['UPDATE orders SET total_cents = 0', 'orders_total_cents_check'],
            'G1 item price of zero' => ['UPDATE order_items SET unit_price_cents = 0', 'order_items_unit_price_cents_check'],
            'G1 session amount of zero' => ['UPDATE simulated_payment_sessions SET amount_cents = 0', 'simulated_payment_sessions_amount_cents_check'],
            'G4 unknown order status' => ["UPDATE orders SET status = 'banana'", 'orders_status_check'],
            'G4 unknown key status' => ["UPDATE game_keys SET status = 'banana' WHERE id = 2", 'key_status_matches'],
            'G4 unknown session status' => ["UPDATE simulated_payment_sessions SET status = 'banana'", 'session_status_matches'],
            'G4 unknown close reason' => ["UPDATE orders SET status = 'closing', close_reason = 'banana'", 'orders_close_reason_check'],
            'G4 unknown game type' => ["UPDATE games SET type = 'banana'", 'games_type_check'],
            'G4 unknown home block' => ["UPDATE home_blocks SET block_type = 'banana'", 'home_blocks_block_type_check'],
            'G5 delete a buyer' => ['DELETE FROM users WHERE id = 1', 'orders_user_id_fkey'],
            'G5 delete an order' => ['DELETE FROM orders', 'order_items_order_id_fkey'],
            'G5 delete an order item' => ['DELETE FROM order_items', 'game_keys_order_item_id_offer_id_fkey'],
            'G5 delete an offer' => ['DELETE FROM offers WHERE id = 1', 'order_items_offer_id_fkey'],
            'G5 delete a seller' => ['DELETE FROM sellers WHERE id = 1', 'offers_seller_id_fkey'],
            'G5 delete a product' => ['DELETE FROM products', 'offers_product_id_fkey'],
            'G5 delete a game' => ['DELETE FROM games WHERE id = 1', 'products_game_id_fkey'],
            'G5 delete a platform' => ['DELETE FROM platforms', 'products_platform_id_fkey'],
            'G5 delete a revealed key' => ['DELETE FROM game_keys WHERE id = 2', 'key_reveals_game_key_id_fkey'],
            'G6 same product address' => [self::product(2, 'game'), 'products_slug_key'],
            'C1 product without a game' => [self::product(99, 'new'), 'products_game_id_fkey'],
            'C2 same product twice' => [self::product(1, 'new'), 'products_game_id_edition_id_platform_id_region_id_key'],
            'C2 product without an edition' => [self::product(2, 'new', 'NULL'), 'column "edition_id"'],
            'C3 second offer of a seller' => ['INSERT INTO offers (product_id, seller_id, price_cents) VALUES (1, 1, 5)', 'offers_seller_id_product_id_key'],
            'C4 same alias twice' => ["INSERT INTO game_aliases (game_id, alias, normalized) VALUES (1, 'gta v', 'gta 5')", 'game_aliases_game_id_normalized_key'],
            'C5 old price below the price' => ['UPDATE offers SET old_price_cents = 50 WHERE id = 1', 'offers_check'],
            'C5 old price equal to the price' => ['UPDATE offers SET old_price_cents = 100 WHERE id = 1', 'offers_check'],
            'C7 country twice in a region' => ["INSERT INTO country_region VALUES (1, 'LT')", 'country_region_pkey'],
            'C7 unknown country' => ["INSERT INTO country_region VALUES (1, 'XX')", 'country_region_country_code_fkey'],
            'K1 key without an offer' => ["INSERT INTO game_keys (encrypted_code, code_hash) VALUES ('x', 'c')", 'column "offer_id"'],
            'K2 same key text twice' => ["INSERT INTO game_keys (offer_id, encrypted_code, code_hash) VALUES (2, 'x', repeat('a', 64))", 'game_keys_code_hash_key'],
            'K4 available key with an item' => ["UPDATE game_keys SET status = 'available' WHERE id = 1", 'key_status_matches'],
            'K4 reserved key without an item' => ["UPDATE game_keys SET status = 'reserved' WHERE id = 2", 'key_status_matches'],
            'K4 sold key without an item' => ["UPDATE game_keys SET status = 'sold', sold_at = now() WHERE id = 2", 'key_status_matches'],
            'K4 sold key without a time' => ["UPDATE game_keys SET status = 'sold' WHERE id = 1", 'key_status_matches'],
            'K5 key of another offer' => ["UPDATE game_keys SET status = 'reserved', order_item_id = 1 WHERE id = 2", 'game_keys_order_item_id_offer_id_fkey'],
            'K5 key moved to another offer' => ['UPDATE game_keys SET offer_id = 2 WHERE id = 1', 'game_keys_order_item_id_offer_id_fkey'],
            'K6 sold key returned' => [self::sell()."UPDATE game_keys SET status = 'available', order_item_id = NULL, sold_at = NULL WHERE id = 1", 'A sold key never changes'],
            'K6 sold key with another code' => [self::sell()."UPDATE game_keys SET encrypted_code = 'y' WHERE id = 1", 'A sold key never changes'],
            'K6 sold key deleted' => [self::sell().'DELETE FROM game_keys WHERE id = 1', 'A sold key never changes'],
            'O1 order without a user' => [self::order(99, 'pending', $b), 'orders_user_id_fkey'],
            'O2 two pending orders' => [self::order(1, 'pending', $b), 'one_open_order_per_user'],
            'O2 pending and closing' => [self::order(1, 'closing', $b, "'time_ran_out'"), 'one_open_order_per_user'],
            'O3 same idempotency key' => [self::order(1, 'cancelled', $a, "'buyer_cancelled'", 'now()'), 'orders_user_id_idempotency_key_key'],
            'O3 no idempotency key' => [self::order(2, 'pending', 'NULL'), 'column "idempotency_key"'],
            'O5 quantity of zero' => ['UPDATE order_items SET quantity = 0', 'order_items_quantity_check'],
            'O5 quantity of six' => ['UPDATE order_items SET quantity = 6', 'order_items_quantity_check'],
            'O5 same offer twice' => ["INSERT INTO order_items (order_id, offer_id, quantity, product_title, seller_name, unit_price_cents) VALUES (1, 1, 1, 'G', 'A', 100)", 'order_items_order_id_offer_id_key'],
            'O10 fulfilled without a time' => ["UPDATE orders SET status = 'fulfilled', {$paid}", 'fulfilled_in_full'],
            'O11 closing without a reason' => ["UPDATE orders SET status = 'closing'", 'closing_has_reason'],
            'O11 pending with a reason' => ["UPDATE orders SET close_reason = 'time_ran_out'", 'pending_has_no_close_reason'],
            'O11 expired although cancelled' => ["UPDATE orders SET status = 'expired', close_reason = 'buyer_cancelled', closed_at = now()", 'expired_by_time'],
            'O11 expired without a reason' => ["UPDATE orders SET status = 'expired', closed_at = now()", 'expired_by_time'],
            'O11 cancelled although expired' => ["UPDATE orders SET status = 'cancelled', close_reason = 'time_ran_out', closed_at = now()", 'cancelled_by_buyer'],
            'P1 same event twice' => ["INSERT INTO payment_events (provider, event_id, event_type, payload) VALUES ('simulated', 'event-1', 'paid', '{}')", 'payment_events_provider_event_id_key'],
            'P2 same session for two orders' => [self::order(2, 'pending', $b, session: "'session-1'"), 'orders_payment_provider_payment_session_id_key'],
            'P3 second session of an order' => ['INSERT INTO simulated_payment_sessions (order_id, amount_cents, expires_at) VALUES (1, 100, now())', 'simulated_payment_sessions_order_id_key'],
            'P4 paid and expired' => ["UPDATE simulated_payment_sessions SET status = 'complete', completed_at = now(), expired_at = now()", 'session_status_matches'],
            'P5 refund of an unpaid session' => ["UPDATE simulated_payment_sessions SET refund_id = 'r', refunded_at = now()", 'refund_needs_payment'],
            'P5 refunded without a refund' => ["UPDATE orders SET status = 'refunded', {$paid}, refunded_at = now()", 'refunded_has_refund'],
            'P6 fulfilled with a wrong amount' => ["UPDATE orders SET status = 'fulfilled', paid_at = now(), paid_amount_cents = 99, fulfilled_at = now()", 'fulfilled_in_full'],
            'paid without a payment' => ["UPDATE orders SET status = 'paid'", 'paid_statuses_have_payment'],
            'pending with a payment' => ["UPDATE orders SET {$paid}", 'unpaid_statuses_have_no_payment'],
            'payment time without an amount' => ["UPDATE orders SET status = 'paid', paid_at = now()", 'paid_together'],
            'U1 same email in capitals' => ["INSERT INTO users (email, password) VALUES ('BUYER@example.com', 'x')", 'users_email_unique'],
            'U2 second view of a user' => [self::productView('2, NULL'), 'product_views_user_id_product_id_key'],
            'U2 second view of a guest' => [self::productView("NULL, {$a}"), 'product_views_guest_id_product_id_key'],
            'U3 view of nobody' => [self::productView('NULL, NULL'), 'one_visitor'],
            'U3 view of a user and a guest' => [self::productView("1, {$b}"), 'one_visitor'],
            'U4 same block position' => ["INSERT INTO home_blocks (block_type, title, sort_order, item_limit) VALUES ('bestsellers', 'Top', 1, 10)", 'home_blocks_sort_order_key'],
            'U5 same block twice' => ["INSERT INTO home_blocks (block_type, title, sort_order, item_limit) VALUES ('deals', 'Deals', 2, 10)", 'home_blocks_block_type_key'],
            '"Show all" to another site' => ["UPDATE home_blocks SET link_url = '//example.com'", 'home_blocks_link_url_check'],
            'banner to another site' => [self::banner('https://example.com'), 'banners_link_url_check'],
            'banner to another site without https' => [self::banner('//example.com'), 'banners_link_url_check'],
            'banner to another site with a backslash' => [self::banner('/\\example.com'), 'banners_link_url_check'],
        ];
    }

    #[DataProvider('brokenRules')]
    public function test_the_database_refuses(string $sql, string $refusedBy): void
    {
        try {
            DB::unprepared($sql);
        } catch (QueryException $exception) {
            // Only the database's own answer. The full message also repeats our SQL.
            $this->assertStringContainsString($refusedBy, $exception->getPrevious()->getMessage());

            return;
        }

        $this->fail('The database accepted it.');
    }

    /** @return array<string, array{list<string>}> */
    public static function orderPaths(): array
    {
        $paid = "UPDATE orders SET status = 'paid', paid_at = now(), paid_amount_cents = 100";
        $late = "UPDATE orders SET status = 'late_payment', paid_at = now(), paid_amount_cents = 100";
        $fulfilled = "UPDATE orders SET status = 'fulfilled', fulfilled_at = now()";
        $expired = "UPDATE orders SET status = 'expired', closed_at = now()";
        $cancelled = "UPDATE orders SET status = 'cancelled', closed_at = now()";
        $closing = fn (string $reason): string => "UPDATE orders SET status = 'closing', close_reason = '{$reason}'";
        $refund = ["UPDATE orders SET status = 'refund_pending'", "UPDATE orders SET status = 'refunded', refund_id = 'r', refunded_at = now()"];

        return [
            'paid in time' => [[$paid, $fulfilled]],
            'paid while closing' => [[$closing('time_ran_out'), $paid, $fulfilled]],
            'time ran out, paid late, key found' => [[$closing('time_ran_out'), $expired, $late, $fulfilled]],
            'time ran out, paid late, refunded' => [[$closing('time_ran_out'), $expired, $late, ...$refund]],
            'cancelled, paid late, refunded' => [[$closing('buyer_cancelled'), $cancelled, $late, ...$refund]],
            'cart replaced' => [[$closing('cart_replaced'), $cancelled]],
            'wrong amount, refunded' => [["UPDATE orders SET status = 'paid', paid_at = now(), paid_amount_cents = 99", ...$refund]],
        ];
    }

    #[DataProvider('orderPaths')]
    public function test_the_database_allows_every_planned_order_path(array $steps): void
    {
        foreach ($steps as $step) {
            $this->assertSame(1, DB::update($step));
        }
    }

    public function test_a_closed_order_lets_the_buyer_start_again(): void
    {
        DB::update("UPDATE orders SET status = 'cancelled', close_reason = 'cart_replaced', closed_at = now()");

        $this->assertTrue(DB::unprepared(self::order(1, 'pending', "'".self::ID_B."'")));
    }

    public function test_several_dlcs_can_share_a_platform_and_region(): void
    {
        $this->assertTrue(DB::unprepared(self::product(2, 'first')));
        $this->assertTrue(DB::unprepared(self::product(3, 'second')));
    }

    public function test_a_key_goes_through_its_whole_life(): void
    {
        $this->assertSame(1, DB::update("UPDATE game_keys SET status = 'available', order_item_id = NULL WHERE id = 1"));
        $this->assertSame(1, DB::update("UPDATE game_keys SET status = 'reserved', order_item_id = 1 WHERE id = 1"));
        $this->assertSame(1, DB::update("UPDATE game_keys SET status = 'sold', sold_at = now() WHERE id = 1"));
    }

    public function test_a_banner_can_open_our_own_pages(): void
    {
        $this->assertTrue(DB::unprepared(self::banner('/store?genre=horror')));
    }

    public function test_money_is_stored_in_whole_numbers(): void
    {
        $types = DB::table('information_schema.columns')->where('table_schema', 'public')
            ->where('column_name', 'like', '%\_cents')->distinct()->pluck('data_type')->all();

        $this->assertSame(['integer'], $types);
    }

    public function test_every_time_has_a_time_zone(): void
    {
        $this->assertSame([], DB::table('information_schema.columns')->where('table_schema', 'public')
            ->where('data_type', 'timestamp without time zone')->pluck('table_name')->all());
    }

    public function test_every_connection_is_a_foreign_key(): void
    {
        // Random public values and addresses of the payment provider, not connections.
        $others = ['public_id', 'guest_id', 'event_id', 'payment_session_id', 'refund_id'];

        $columns = DB::select(<<<'SQL'
            SELECT c.table_name || '.' || c.column_name AS name, c.column_name
            FROM information_schema.columns c
            WHERE c.table_schema = 'public' AND (c.column_name LIKE '%\_id' OR c.column_name = 'country_code')
              AND NOT EXISTS (
                SELECT 1 FROM pg_constraint f
                JOIN pg_attribute a ON a.attrelid = f.conrelid AND a.attnum = ANY (f.conkey)
                WHERE f.contype = 'f' AND f.conrelid = format('%I', c.table_name)::regclass AND a.attname = c.column_name)
            SQL);

        $missing = array_filter($columns, fn (object $column): bool => ! in_array($column->column_name, $others, true));

        $this->assertSame([], array_column($missing, 'name'));
    }

    private static function order(int $user, string $status, string $key, string $reason = 'NULL', string $closedAt = 'NULL', string $session = 'NULL'): string
    {
        return 'INSERT INTO orders (user_id, status, idempotency_key, cart_hash, total_cents, reserved_until, payment_provider, payment_session_expires_at, close_reason, closed_at, payment_session_id) '
            ."VALUES ({$user}, '{$status}', {$key}, repeat('a', 64), 100, now(), 'simulated', now(), {$reason}, {$closedAt}, {$session})";
    }

    private static function sell(): string
    {
        return "UPDATE game_keys SET status = 'sold', sold_at = now() WHERE id = 1; ";
    }

    private static function product(int $game, string $slug, string $edition = '1'): string
    {
        return "INSERT INTO products (game_id, edition_id, platform_id, region_id, slug, title, search_text) VALUES ({$game}, {$edition}, 1, 1, '{$slug}', 'P', 'p')";
    }

    private static function banner(string $link): string
    {
        return "INSERT INTO banners (title, link_url, cover_color, cover_pattern, sort_order) VALUES ('B', '{$link}', '#112233', 'dots', 1)";
    }

    private static function productView(string $visitor): string
    {
        return "INSERT INTO product_views (product_id, user_id, guest_id) VALUES (1, {$visitor})";
    }
}
