<?php

namespace Tests\Feature\Checkout;

use App\Checkout\CloseOrder;
use App\Checkout\CloseReason;
use App\Checkout\Keys;
use App\Checkout\OrderStatus;
use App\Checkout\RecordPayment;
use App\Models\Order;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * What another request can change at the worst moment. ParallelTest runs real processes, but
 * coverage cannot see them, so these tests make the same thing happen in this one, on purpose.
 */
class RacesTest extends CheckoutTestCase
{
    public function test_an_attempt_that_another_request_finished_meanwhile_is_resumed(): void
    {
        $this->addKeys(1, 2);
        $finished = $this->startedOrder();
        $key = (string) Str::uuid();
        $this->justBeforeLockingTheBuyer(fn () => DB::table('orders')->where('id', $finished->id)->update(['idempotency_key' => $key]));

        $this->start([1 => 1], key: $key)->assertSuccessful()->assertJsonPath('id', $finished->public_id);
        $this->assertSame(1, Order::query()->count());
    }

    public function test_the_same_attempt_finished_meanwhile_with_another_cart_is_refused(): void
    {
        $this->addKeys(1, 3);
        $finished = $this->startedOrder();
        $key = (string) Str::uuid();
        $this->justBeforeLockingTheBuyer(fn () => DB::table('orders')->where('id', $finished->id)->update(['idempotency_key' => $key]));

        $this->start([1 => 2], key: $key)->assertConflict()->assertJsonPath('reason', 'order_ended');
        $this->assertStatus('pending', $finished);
    }

    public function test_keys_taken_between_the_check_and_the_reservation_leave_nothing_behind(): void
    {
        $this->addKeys(1, 1);
        $this->justBefore('insert into "order_items"', fn () => DB::table('game_keys')->where('offer_id', 1)->delete());

        $this->start()->assertConflict()->assertJsonPath('reason', 'cart_changed');
        $this->assertSame(0, Order::query()->count());
        $this->assertKeys(['available' => 1]);
    }

    public function test_another_tab_that_keeps_starting_orders_makes_the_checkout_give_up(): void
    {
        $this->addKeys(1, 1);
        $this->justBeforeLockingTheBuyer(fn () => DB::table('orders')->insert([
            'user_id' => $this->buyer->id,
            'status' => 'pending',
            'idempotency_key' => (string) Str::uuid(),
            'cart_hash' => str_repeat('a', 64),
            'total_cents' => 500,
            'reserved_until' => now()->addMinutes(10),
            'payment_provider' => 'simulated',
            'payment_session_expires_at' => now()->addMinutes(30),
        ]), times: 4);

        $this->start()->assertConflict()->assertJsonPath('reason', 'busy');
        $this->assertSame(['cancelled' => 4], Order::query()->pluck('status')->countBy(fn (OrderStatus $status) => $status->value)->all());
        $this->assertKeys(['available' => 1]);
    }

    public function test_two_requests_closing_one_order_release_its_keys_once(): void
    {
        $this->addKeys(1, 1);
        $this->startedOrder()->changeStatus(OrderStatus::Closing, ['close_reason' => CloseReason::BuyerCancelled]);
        $old = $this->order();

        app(CloseOrder::class)->handle($this->order(), CloseReason::BuyerCancelled);
        $this->assertSame(OrderStatus::Cancelled, app(CloseOrder::class)->handle($old, CloseReason::BuyerCancelled)->status);
        $this->assertKeys(['available' => 1]);
    }

    public function test_a_payment_recorded_twice_delivers_once(): void
    {
        $this->addKeys(1, 2);
        $order = $this->startedOrder();
        $this->pay($order);

        $this->assertSame(OrderStatus::Fulfilled, app(RecordPayment::class)->handle($order, 1000)->status);
        $this->assertKeys(['sold' => 1, 'available' => 1]);
        $this->assertSame(1, (int) DB::table('products')->where('id', 1)->value('sold_count'));
    }

    public function test_keys_never_change_outside_a_transaction(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();

        $this->expectException(LogicException::class);
        Keys::release($order);
    }

    private function justBeforeLockingTheBuyer(Closure $change, int $times = 1): void
    {
        $this->justBefore('from "users" where "id" = ? limit 1 for no key update', $change, $times);
    }

    /** Runs $change once the query containing $sql is about to run, in the same transaction. */
    private function justBefore(string $sql, Closure $change, int $times = 1): void
    {
        DB::connection()->beforeExecuting(function (string $query) use ($sql, $change, &$times): void {
            if ($times > 0 && str_contains($query, $sql)) {
                $times--;
                $change();
            }
        });
    }
}
