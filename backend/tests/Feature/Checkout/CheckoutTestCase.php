<?php

namespace Tests\Feature\Checkout;

use App\Checkout\CheckPayment;
use App\Keys\KeyVault;
use App\Models\Order;
use App\Models\User;
use App\Payments\SimulatedProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\CommitsToDatabase;
use Tests\TestCase;

abstract class CheckoutTestCase extends TestCase
{
    use CommitsToDatabase;

    protected User $buyer;

    /** What start() sends as the payment method. */
    protected string $paymentMethod = 'simulated';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCommitsToDatabase();

        $this->withHeader('Referer', 'http://localhost:5173/');
        $this->buyer = User::factory()->create(['email' => 'buyer@example.com']);
        $this->actingAs($this->buyer, 'web');

        // Offers 1 and 2: the same product from two sellers. Offer 3: another product, not usable in Lithuania.
        DB::unprepared(<<<'SQL'
            INSERT INTO countries VALUES ('LT', 'Lithuania'), ('US', 'United States');
            INSERT INTO regions (id, name, slug) VALUES (1, 'Europe', 'europe'), (2, 'United States', 'us');
            INSERT INTO country_region VALUES (1, 'LT'), (2, 'US');
            INSERT INTO platforms (id, name, slug) VALUES (1, 'Steam', 'steam');
            INSERT INTO editions (id, name) VALUES (1, 'Standard');
            INSERT INTO games (id, type, title, normalized_title, slug, description, cover_color, cover_pattern, released_on) VALUES
                (1, 'game', 'Game', 'game', 'game', '', '#112233', 'dots', '2020-01-01'),
                (2, 'game', 'Other', 'other', 'other', '', '#112233', 'dots', '2020-01-01');
            INSERT INTO products (id, game_id, edition_id, platform_id, region_id, slug, title, search_text) VALUES
                (1, 1, 1, 1, 1, 'game', 'Game EUROPE', 'game'), (2, 2, 1, 1, 2, 'other', 'Other US', 'other');
            INSERT INTO sellers (id, name, slug, rating, review_count) VALUES (1, 'Anna', 'anna', 4.9, 1), (2, 'Bob', 'bob', 4.8, 1);
            INSERT INTO offers (id, product_id, seller_id, price_cents, old_price_cents) VALUES
                (1, 1, 1, 1000, 2000), (2, 1, 2, 1200, NULL), (3, 2, 1, 500, NULL);
            SQL);
    }

    protected function addKeys(int $offer, int $amount): void
    {
        $vault = $this->app->make(KeyVault::class);

        for ($i = 0; $i < $amount; $i++) {
            $code = 'FAKE-'.Str::random(16);
            DB::table('game_keys')->insert(['offer_id' => $offer, 'encrypted_code' => $vault->encrypt($code), 'code_hash' => $vault->hash($code)]);
        }
    }

    /** @param array<int, int> $cart quantity by offer ID */
    protected function start(array $cart = [1 => 1], ?int $total = null, ?string $key = null): TestResponse
    {
        $prices = [1 => 1000, 2 => 1200, 3 => 500];
        $total ??= array_sum(array_map(fn (int $offer) => ($prices[$offer] ?? 1) * $cart[$offer], array_keys($cart)));

        return $this->postJson('/api/orders', [
            'items' => array_map(fn (int $offer) => ['offer_id' => $offer, 'quantity' => $cart[$offer]], array_keys($cart)),
            'shown_total_cents' => $total,
            'idempotency_key' => $key ?? (string) Str::uuid(),
            'payment_method' => $this->paymentMethod,
        ]);
    }

    /** @param array<int, int> $cart */
    protected function startedOrder(array $cart = [1 => 1]): Order
    {
        return $this->order($this->start($cart)->assertCreated()->json('id'));
    }

    protected function order(?string $publicId = null): Order
    {
        return $publicId === null ? Order::query()->sole() : Order::query()->where('public_id', $publicId)->sole();
    }

    protected function pay(Order $order, string $outcome = 'pay'): TestResponse
    {
        return $this->postJson("/api/simulated-payments/{$order->payment_session_id}/complete", ['outcome' => $outcome]);
    }

    /** The provider knows about the payment, we do not yet. */
    protected function payWithoutTellingUs(Order $order): void
    {
        $this->assertTrue($this->app->make(SimulatedProvider::class)->pay($order->payment_session_id));
    }

    protected function providerIsSilent(Order $order, bool $silent = true): void
    {
        DB::table('simulated_payment_sessions')->where('order_id', $order->id)
            ->update(['unavailable_until' => $silent ? now()->addHour() : null]);
    }

    protected function checkPayment(Order $order): Order
    {
        return $this->app->make(CheckPayment::class)->handle($order->fresh());
    }

    protected function assertStatus(string $status, Order $order): void
    {
        $this->assertSame($status, $order->fresh()->status->value);
    }

    /** @param array<string, int> $expected amounts by status, statuses without keys left out */
    protected function assertKeys(array $expected, int $offer = 1): void
    {
        $this->assertEquals($expected, DB::table('game_keys')->where('offer_id', $offer)->groupBy('status')
            ->selectRaw('status, count(*) AS amount')->pluck('amount', 'status')->all());
    }
}
