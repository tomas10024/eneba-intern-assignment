<?php

namespace Tests\Feature\Checkout;

use App\Checkout\OrderStatus;
use App\Checkout\RecordPayment;
use App\Models\Order;
use App\Payments\PaymentProvider;
use App\Payments\SimulatedProvider;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use LogicException;
use PHPUnit\Framework\Attributes\TestWith;

class PaymentTest extends CheckoutTestCase
{
    public function test_paying_sells_the_keys(): void
    {
        $this->addKeys(1, 3);
        $this->addKeys(3, 1);
        $order = $this->startedOrder([1 => 2, 3 => 1]);

        $this->pay($order)->assertOk()->assertJson(['status' => 'complete', 'order' => ['status' => 'fulfilled']]);

        $this->assertKeys(['sold' => 2, 'available' => 1]);
        $this->assertKeys(['sold' => 1], offer: 3);
        $this->assertSame([2, 1], DB::table('products')->orderBy('id')->pluck('sold_count')->all());
        $this->assertCount(2, $this->getJson("/api/orders/{$order->public_id}")->json('items.0.key_ids'));
        $this->assertSame(1, DB::table('payment_events')->whereNotNull('processed_at')->where('order_id', $order->id)->count());
    }

    public function test_the_webhook_twice_delivers_once(): void
    {
        $this->addKeys(1, 5);
        $order = $this->startedOrder();

        $this->pay($order, 'webhook_twice')->assertJsonPath('order.status', 'fulfilled');
        $this->postJson("/api/simulated-payments/{$order->payment_session_id}/webhook")->assertOk();

        $this->assertKeys(['sold' => 1, 'available' => 4]);
        $this->assertSame(1, DB::table('payment_events')->count());
        $this->assertSame(1, DB::table('products')->where('id', 1)->value('sold_count'));
    }

    public function test_a_later_webhook_and_the_return_page_give_the_same(): void
    {
        $this->addKeys(1, 2);

        $byWebhook = $this->startedOrder();
        $this->pay($byWebhook, 'webhook_later')->assertJson(['status' => 'complete', 'order' => ['status' => 'pending']]);
        $this->postJson("/api/simulated-payments/{$byWebhook->payment_session_id}/webhook")->assertJsonPath('order.status', 'fulfilled');

        $byReturn = $this->startedOrder();
        $this->pay($byReturn, 'webhook_later');
        $this->postJson("/api/orders/{$byReturn->public_id}/check-payment")->assertJsonPath('status', 'fulfilled');
        $this->postJson("/api/simulated-payments/{$byReturn->payment_session_id}/webhook")->assertJsonPath('order.status', 'fulfilled');

        $this->assertKeys(['sold' => 2]);
    }

    public function test_a_declined_card_changes_nothing(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();

        $this->pay($order, 'decline')->assertStatus(402)->assertJson(['reason' => 'declined']);
        $this->assertStatus('pending', $order);
        $this->assertKeys(['reserved' => 1]);
        $this->pay($order)->assertJsonPath('order.status', 'fulfilled');
    }

    public function test_the_webhook_is_not_sent_for_an_unpaid_payment(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();

        $this->postJson("/api/simulated-payments/{$order->payment_session_id}/webhook")->assertConflict();
        $this->assertStatus('pending', $order);
    }

    public function test_checking_an_unpaid_order_changes_nothing(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();

        $this->postJson("/api/orders/{$order->public_id}/check-payment")->assertJsonPath('status', 'pending');
        $this->assertKeys(['reserved' => 1]);
    }

    public function test_paying_after_the_reservation_works_while_nothing_closed_it(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->travel(15)->minutes();

        $this->pay($order)->assertJsonPath('order.status', 'fulfilled');
        $this->assertKeys(['sold' => 1]);
    }

    public function test_after_thirty_minutes_the_provider_refuses(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->travel(31)->minutes();

        $this->pay($order)->assertConflict();
        $this->assertStatus('expired', $this->checkPayment($order));
        $this->assertKeys(['available' => 1]);
    }

    public function test_the_countdown_end_releases_the_keys(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->travel(10)->minutes();

        $this->getJson("/api/orders/{$order->public_id}")->assertJson(['status' => 'pending', 'seconds_left' => 0]);
        $this->postJson("/api/orders/{$order->public_id}/check-payment")->assertJson(['status' => 'expired', 'close_reason' => 'time_ran_out']);
        $this->assertKeys(['available' => 1]);
        $this->pay($order)->assertConflict();
        $this->assertStatus('expired', $order);
    }

    public function test_cancelling_releases_the_keys_and_the_payment(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();

        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJson(['status' => 'cancelled', 'close_reason' => 'buyer_cancelled']);
        $this->assertKeys(['available' => 1]);
        $this->pay($order)->assertConflict();
        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJsonPath('status', 'cancelled');
    }

    public function test_cancelling_a_paid_order_delivers_it(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->payWithoutTellingUs($order);

        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJsonPath('status', 'fulfilled');
        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJsonPath('status', 'fulfilled');
        $this->assertKeys(['sold' => 1]);
    }

    public function test_paid_while_closing(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $order->changeStatus(OrderStatus::Closing, ['close_reason' => 'time_ran_out']);
        $this->payWithoutTellingUs($order);

        $this->assertStatus('fulfilled', $this->checkPayment($order));
    }

    public function test_a_silent_provider_keeps_the_keys(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->pay($order, 'unavailable')->assertOk()->assertJsonPath('is_answering', false);

        $this->pay($order)->assertServiceUnavailable();
        $this->postJson("/api/orders/{$order->public_id}/check-payment")->assertServiceUnavailable();
        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJsonPath('status', 'closing');
        $this->assertKeys(['reserved' => 1]);

        // The original reason survives, whoever continues.
        $this->travel(61)->seconds();
        $this->postJson("/api/orders/{$order->public_id}/check-payment")->assertJson(['status' => 'cancelled', 'close_reason' => 'buyer_cancelled']);
        $this->assertKeys(['available' => 1]);
    }

    public function test_a_wrong_amount_is_refunded(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        DB::table('simulated_payment_sessions')->update(['amount_cents' => 999]);

        $this->pay($order)->assertJsonPath('order.status', 'refunded');
        $this->assertKeys(['available' => 1]);
        $this->assertSame(0, DB::table('products')->where('id', 1)->value('sold_count'));
    }

    public function test_the_payment_is_saved_even_if_delivery_fails(): void
    {
        Exceptions::fake();
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        DB::unprepared("CREATE FUNCTION break_it() RETURNS trigger LANGUAGE plpgsql AS 'BEGIN RAISE EXCEPTION ''broken''; END';
            CREATE TRIGGER break_it BEFORE UPDATE ON products FOR EACH ROW EXECUTE FUNCTION break_it()");

        try {
            $this->pay($order)->assertOk()->assertJsonPath('order.status', 'paid');
            $this->assertKeys(['reserved' => 1]);
            $this->assertNull(DB::table('payment_events')->value('processed_at'));
        } finally {
            Exceptions::assertReported(QueryException::class);
            DB::unprepared('DROP TRIGGER break_it ON products; DROP FUNCTION break_it()');
        }

        // The same webhook again finishes it.
        $this->postJson("/api/simulated-payments/{$order->payment_session_id}/webhook")->assertJsonPath('order.status', 'fulfilled');
        $this->assertNotNull(DB::table('payment_events')->value('processed_at'));
        $this->assertKeys(['sold' => 1]);
    }

    public function test_a_paid_order_without_its_keys_is_refunded_once(): void
    {
        $this->addKeys(1, 2);
        $order = $this->startedOrder([1 => 2]);
        DB::table('game_keys')->limit(1)->where('id', DB::table('game_keys')->min('id'))->update(['status' => 'available', 'order_item_id' => null]);

        $this->pay($order)->assertJsonPath('order.status', 'refunded');
        $refund = $order->fresh()->refund_id;
        $this->assertNotNull($refund);
        $this->checkPayment($order);
        $this->assertSame($refund, $order->fresh()->refund_id);
        $this->assertKeys(['available' => 2]);
    }

    public function test_a_late_payment_gets_free_keys(): void
    {
        [$order] = $this->lateOrder(keysLeft: 1);

        app(RecordPayment::class)->handle($order, 1000);

        $this->assertStatus('fulfilled', $order);
        $this->assertKeys(['sold' => 2]);
    }

    public function test_a_late_payment_without_free_keys_is_refunded(): void
    {
        [$order, $owner] = $this->lateOrder(keysLeft: 0);
        DB::table('simulated_payment_sessions')->where('order_id', $order->id)->update(['status' => 'complete', 'expired_at' => null, 'completed_at' => now()]);

        // By the webhook, like it would really happen.
        $this->postJson("/api/simulated-payments/{$order->payment_session_id}/webhook")->assertJsonPath('order.status', 'refunded');

        // The new owner keeps the key.
        $this->assertSame($owner->id, DB::table('game_keys')->join('order_items', 'order_items.id', 'order_item_id')->value('order_id'));
        $this->assertKeys(['sold' => 1]);
    }

    public function test_a_late_payment_for_two_keys_with_one_left_takes_none(): void
    {
        $this->addKeys(1, 2);
        $order = $this->startedOrder([1 => 2]);
        $this->postJson("/api/orders/{$order->public_id}/cancel");
        DB::table('game_keys')->where('id', DB::table('game_keys')->min('id'))->delete();
        DB::table('simulated_payment_sessions')->update(['status' => 'complete', 'expired_at' => null, 'completed_at' => now()]);

        app(RecordPayment::class)->handle($order->fresh(), 2000);

        $this->assertStatus('refunded', $order);
        $this->assertKeys(['available' => 1]);
    }

    public function test_a_refund_waits_for_the_provider(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        DB::table('simulated_payment_sessions')->update(['amount_cents' => 999]);
        $this->payWithoutTellingUs($order);
        $this->providerIsSilent($order);

        app(RecordPayment::class)->handle($order, 999);
        $this->assertStatus('refund_pending', $order);

        $this->providerIsSilent($order, false);
        $this->assertStatus('refunded', $this->checkPayment($order));
    }

    public function test_the_provider_is_never_called_inside_a_transaction(): void
    {
        $this->expectException(LogicException::class);

        DB::transaction(fn () => $this->app->make(PaymentProvider::class)->check('00000000-0000-0000-0000-00000000000a'));
    }

    #[TestWith(['createSession'])]
    #[TestWith(['expire'])]
    #[TestWith(['refund'])]
    #[TestWith(['pay'])]
    public function test_no_provider_call_works_inside_a_transaction(string $call): void
    {
        $id = '00000000-0000-0000-0000-00000000000a';
        $this->expectExceptionMessage('inside a transaction');

        DB::transaction(fn () => match ($call) {
            'createSession' => new SimulatedProvider()->createSession($id, 1, now()),
            'refund' => new SimulatedProvider()->refund($id, 1),
            default => new SimulatedProvider()->{$call}($id),
        });
    }

    public function test_a_forbidden_status_change_is_refused(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->expectException(LogicException::class);

        $order->changeStatus(OrderStatus::Fulfilled, ['fulfilled_at' => now()]);
    }

    public function test_a_status_change_based_on_old_knowledge_does_nothing(): void
    {
        $this->addKeys(1, 1);
        $mine = $this->startedOrder();
        $same = $this->order();
        $this->assertTrue($same->changeStatus(OrderStatus::Closing, ['close_reason' => 'buyer_cancelled']));

        $this->assertFalse($mine->changeStatus(OrderStatus::Paid, ['paid_at' => now(), 'paid_amount_cents' => 1000]));
        $this->assertSame(OrderStatus::Closing, $mine->status);
        $this->assertNull($mine->fresh()->paid_at);
    }

    /** @return array{Order, Order} an expired order, and the order that bought its key */
    private function lateOrder(int $keysLeft): array
    {
        $this->addKeys(1, 1);
        $late = $this->startedOrder();
        $this->postJson("/api/orders/{$late->public_id}/cancel");
        $owner = $this->startedOrder();
        $this->pay($owner);
        $this->addKeys(1, $keysLeft);

        return [$late->fresh(), $owner];
    }
}
