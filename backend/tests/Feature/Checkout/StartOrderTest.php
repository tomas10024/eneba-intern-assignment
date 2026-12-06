<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Models\User;
use App\Payments\PaymentPage;
use App\Payments\PaymentProviderUnavailable;
use App\Payments\SimulatedProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

class StartOrderTest extends CheckoutTestCase
{
    public function test_an_order_reserves_its_keys_and_copies_the_prices(): void
    {
        $this->addKeys(1, 3);
        $this->addKeys(3, 1);

        $answer = $this->start([3 => 1, 1 => 2])->assertCreated();

        $answer->assertJson(['status' => 'pending', 'total_cents' => 2500, 'items' => [
            ['offer_id' => 1, 'title' => 'Game EUROPE', 'seller' => 'Anna', 'quantity' => 2, 'unit_price_cents' => 1000, 'key_ids' => []],
            ['offer_id' => 3, 'title' => 'Other US', 'quantity' => 1],
        ]]);
        $this->assertEqualsWithDelta(600, $answer->json('seconds_left'), 3);
        $this->assertKeys(['reserved' => 2, 'available' => 1]);
        $this->assertKeys(['reserved' => 1], offer: 3);
        $this->assertSame($answer->json('payment_session_id'), DB::table('simulated_payment_sessions')->where('amount_cents', 2500)->value('id'));

        // O4: later changes of the offer do not touch the order.
        DB::table('offers')->update(['price_cents' => 1, 'old_price_cents' => null]);
        DB::table('products')->update(['title' => 'Renamed']);
        $this->getJson('/api/orders/'.$answer->json('id'))->assertJsonPath('total_cents', 2500)->assertJsonPath('items.0.title', 'Game EUROPE');
    }

    public function test_all_or_nothing(): void
    {
        $this->addKeys(1, 5);
        $this->addKeys(3, 1);

        $this->start([1 => 5, 3 => 2])->assertConflict()->assertJson(['reason' => 'cart_changed']);

        $this->assertSame(0, Order::query()->count());
        $this->assertKeys(['available' => 5]);
    }

    #[DataProvider('hiddenThings')]
    public function test_hidden_things_cannot_be_bought(string $table): void
    {
        $this->addKeys(1, 1);
        DB::table($table)->where('id', 1)->update(['is_active' => false]);

        $this->start()->assertConflict()->assertJson(['reason' => 'cart_changed']);
    }

    public static function hiddenThings(): array
    {
        return [['offers'], ['products'], ['sellers']];
    }

    public function test_a_changed_price_must_be_confirmed(): void
    {
        $this->addKeys(1, 1);

        $this->start(total: 999)->assertConflict()->assertJson(['reason' => 'cart_changed', 'message' => 'A price has changed. Please check the new total.']);
        $this->assertKeys(['available' => 1]);
        $this->start(total: 1000)->assertCreated();
    }

    public function test_the_same_attempt_gives_the_same_order(): void
    {
        $this->addKeys(1, 5);
        $key = (string) Str::uuid();

        $first = $this->start(key: $key)->assertCreated()->json('id');
        $this->start(key: strtoupper($key))->assertOk()->assertJsonPath('id', $first);

        // Even if the price changed meanwhile: it was already agreed.
        DB::table('offers')->where('id', 1)->update(['price_cents' => 1100]);
        $this->start(key: $key)->assertOk()->assertJsonPath('id', $first);
        $this->assertKeys(['reserved' => 1, 'available' => 4]);
    }

    public function test_the_same_key_with_another_cart_is_refused(): void
    {
        $this->addKeys(1, 5);
        $key = (string) Str::uuid();
        $this->start([1 => 1], key: $key)->assertCreated();

        $this->start([1 => 2], key: $key)->assertConflict()->assertJson(['reason' => 'order_ended']);
        $this->assertSame(1, Order::query()->count());
    }

    public function test_another_person_may_use_the_same_key(): void
    {
        $this->addKeys(1, 2);
        $key = (string) Str::uuid();
        $mine = $this->start(key: $key)->assertCreated()->json('id');

        $this->actingAs(User::factory()->create(), 'web');
        $this->assertNotSame($mine, $this->start(key: $key)->assertCreated()->json('id'));
    }

    public function test_the_same_cart_resumes_the_open_order(): void
    {
        $this->addKeys(1, 2);
        $this->addKeys(3, 2);
        $first = $this->start([1 => 1, 3 => 1])->assertCreated()->json('id');

        $this->start([3 => 1, 1 => 1])->assertOk()->assertJsonPath('id', $first);
        $this->assertKeys(['reserved' => 1, 'available' => 1]);
    }

    public function test_an_overdue_order_is_not_resumed(): void
    {
        $this->addKeys(1, 1);
        $old = $this->startedOrder();
        $this->travel(10)->minutes();

        $new = $this->startedOrder();

        $this->assertNotSame($old->id, $new->id);
        $this->assertStatus('expired', $old);
        $this->assertFalse($new->isOverdue());
        $this->assertKeys(['reserved' => 1]);
    }

    public function test_another_cart_closes_the_old_order(): void
    {
        $this->addKeys(1, 1);
        $this->addKeys(3, 1);
        $old = $this->startedOrder([1 => 1]);

        $this->start([3 => 1])->assertCreated();

        $this->assertStatus('cancelled', $old);
        $this->assertSame('cart_replaced', $old->fresh()->close_reason->value);
        $this->assertKeys(['available' => 1]);
        $this->assertKeys(['reserved' => 1], offer: 3);
    }

    public function test_the_keys_of_the_old_order_can_be_used_by_the_new_one(): void
    {
        $this->addKeys(1, 2);
        $this->startedOrder([1 => 1]);

        $this->start([1 => 2])->assertCreated();
        $this->assertKeys(['reserved' => 2]);
    }

    public function test_if_the_old_order_is_paid_nothing_new_starts(): void
    {
        $this->addKeys(1, 1);
        $this->addKeys(3, 1);
        $old = $this->startedOrder([1 => 1]);
        $this->payWithoutTellingUs($old);

        $this->start([3 => 1])->assertConflict()->assertJson(['reason' => 'old_order_paid', 'order_id' => $old->public_id]);

        $this->assertStatus('fulfilled', $old);
        $this->assertSame(1, Order::query()->count());
        $this->assertKeys(['available' => 1], offer: 3);
    }

    public function test_if_the_provider_is_silent_nothing_new_starts(): void
    {
        $this->addKeys(1, 1);
        $this->addKeys(3, 1);
        $old = $this->startedOrder([1 => 1]);
        $this->providerIsSilent($old);

        $this->start([3 => 1])->assertConflict()->assertJson(['reason' => 'old_order_closing', 'order_id' => $old->public_id]);
        $this->assertStatus('closing', $old);
        $this->assertKeys(['reserved' => 1]);

        $this->providerIsSilent($old, false);
        $this->start([3 => 1])->assertCreated();
        $this->assertStatus('cancelled', $old);
    }

    public function test_an_ended_attempt_must_start_with_a_new_key(): void
    {
        $this->addKeys(1, 1);
        $key = (string) Str::uuid();
        $this->start(key: $key)->assertCreated();
        $this->travel(11)->minutes();

        $this->start(key: $key)->assertConflict()->assertJson(['reason' => 'order_ended']);
        $this->assertKeys(['available' => 1]);
        $this->start()->assertCreated();
    }

    public function test_an_overdue_reservation_of_someone_else_is_freed(): void
    {
        $this->addKeys(1, 1);
        $old = $this->startedOrder();
        $this->actingAs(User::factory()->create(), 'web');

        $this->start()->assertConflict();
        $this->travel(10)->minutes();
        $this->start()->assertCreated();

        $this->assertStatus('expired', $old);
        $this->assertKeys(['reserved' => 1]);
    }

    public function test_an_overdue_reservation_that_was_paid_is_not_freed(): void
    {
        $this->addKeys(1, 1);
        $old = $this->startedOrder();
        $this->payWithoutTellingUs($old);
        $this->travel(11)->minutes();
        $this->actingAs(User::factory()->create(), 'web');

        $this->start()->assertConflict()->assertJson(['reason' => 'cart_changed']);
        $this->assertStatus('fulfilled', $old);
        $this->assertKeys(['sold' => 1]);
    }

    public function test_an_overdue_reservation_stays_while_the_provider_is_silent(): void
    {
        $this->addKeys(1, 1);
        $old = $this->startedOrder();
        $this->providerIsSilent($old);
        $this->travel(11)->minutes();
        DB::table('simulated_payment_sessions')->update(['unavailable_until' => now()->addHour()]);
        $this->actingAs(User::factory()->create(), 'web');

        $this->start()->assertConflict();
        $this->assertKeys(['reserved' => 1]);
        $this->assertNotNull($old->fresh());
    }

    public function test_an_order_without_a_payment_session_can_get_it_later(): void
    {
        $this->addKeys(1, 1);
        $this->app->instance(SimulatedProvider::class, new class extends SimulatedProvider
        {
            public function createSession(string $orderId, int $amountCents, $expiresAt): PaymentPage
            {
                throw new PaymentProviderUnavailable;
            }
        });

        $id = $this->start()->assertCreated()->assertJsonPath('payment_session_id', null)->json('id');
        $this->assertKeys(['reserved' => 1]);
        $this->postJson("/api/orders/{$id}/open-payment")->assertServiceUnavailable()->assertJson(['reason' => 'provider_unavailable']);

        $this->app->instance(SimulatedProvider::class, new SimulatedProvider);
        $session = $this->postJson("/api/orders/{$id}/open-payment")->assertOk()->json('payment_session_id');
        $this->assertNotNull($session);
        $this->postJson("/api/orders/{$id}/open-payment")->assertJsonPath('payment_session_id', $session);
    }

    public function test_orders_from_before_the_payment_address_get_it(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $migration = ['--path' => 'database/migrations/2026_12_04_000004_add_payment_url_to_orders.php'];

        $this->artisan('migrate:rollback', $migration)->assertSuccessful();
        $this->artisan('migrate', $migration)->assertSuccessful();

        $this->assertSame("/pay/{$order->payment_session_id}", $order->fresh()->payment_url);
        $this->getJson("/api/orders/{$order->public_id}")->assertJsonPath('payment_url', "/pay/{$order->payment_session_id}");
    }

    public function test_a_session_created_just_before_a_crash_is_found_again(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $session = $order->payment_session_id;
        DB::table('orders')->update(['payment_session_id' => null]);

        $this->start()->assertOk()->assertJsonPath('payment_session_id', $session);

        // Closing it also needs the session first.
        DB::table('orders')->update(['payment_session_id' => null]);
        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJsonPath('status', 'cancelled');
        $this->assertSame('expired', DB::table('simulated_payment_sessions')->where('id', $session)->value('status'));
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function badRequests(): array
    {
        $line = ['offer_id' => 1, 'quantity' => 1];

        return [
            'no items' => [['items' => []]],
            'no payment method' => [['payment_method' => null]],
            'unknown payment method' => [['payment_method' => 'paypal']],
            'Stripe without its keys' => [['payment_method' => 'stripe']],
            'items are not a list' => [['items' => ['a' => $line]]],
            'item is text' => [['items' => ['x']]],
            'offer ID is text' => [['items' => [['offer_id' => 'x', 'quantity' => 1]]]],
            'offer ID is text with a number' => [['items' => [['offer_id' => '1', 'quantity' => 1]]]],
            'offer ID is too big' => [['items' => [['offer_id' => 9.3e18, 'quantity' => 1]]]],
            'the same offer twice' => [['items' => [$line, $line]]],
            'quantity of zero' => [['items' => [['offer_id' => 1, 'quantity' => 0]]]],
            'quantity below zero' => [['items' => [['offer_id' => 1, 'quantity' => -1]]]],
            'quantity of six' => [['items' => [['offer_id' => 1, 'quantity' => 6]]]],
            'quantity is not whole' => [['items' => [['offer_id' => 1, 'quantity' => 1.5]]]],
            'more than ten keys' => [['items' => [['offer_id' => 1, 'quantity' => 5], ['offer_id' => 2, 'quantity' => 5], ['offer_id' => 3, 'quantity' => 1]]]],
            'key is not a UUID' => [['idempotency_key' => 'abc']],
            'key is a list' => [['idempotency_key' => ['a']]],
            'no key' => [['idempotency_key' => null]],
            'no total' => [['shown_total_cents' => null]],
            'total is text' => [['shown_total_cents' => '1000']],
            'total is huge' => [['shown_total_cents' => 99999999999]],
        ];
    }

    #[DataProvider('badRequests')]
    public function test_bad_requests_are_refused_before_the_database(array $change): void
    {
        $this->addKeys(1, 5);

        $this->postJson('/api/orders', [
            'items' => [['offer_id' => 1, 'quantity' => 1]], 'shown_total_cents' => 1000, 'idempotency_key' => (string) Str::uuid(), 'payment_method' => 'simulated', ...$change,
        ])->assertUnprocessable();
        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_lock_that_takes_too_long_gives_up(): void
    {
        Exceptions::fake();
        $this->addKeys(1, 1);
        config(['database.connections.other' => config('database.connections.pgsql')]);
        $other = DB::connection('other');
        $other->beginTransaction();
        $other->select('SELECT 1 FROM offers WHERE id = 1 FOR UPDATE');
        // So this test fails instead of waiting without end if the 5 seconds are missing.
        DB::statement("SET statement_timeout = '15s'");

        $this->start()->assertServiceUnavailable()->assertJson(['reason' => 'busy']);
        $this->assertKeys(['available' => 1]);

        $other->rollBack();
        $this->start()->assertCreated();
        DB::purge('other');
    }

    public function test_the_order_limit(): void
    {
        $this->addKeys(1, 1);

        for ($i = 0; $i < 10; $i++) {
            $this->start()->assertSuccessful();
        }
        $this->start()->assertTooManyRequests();
    }
}
