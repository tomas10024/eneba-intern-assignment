<?php

namespace Tests\Feature\Checkout;

use App\Checkout\CheckPayment;
use App\Checkout\ContinueOrders;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;

class ContinueOrdersTest extends CheckoutTestCase
{
    public function test_the_last_key_returns_when_anyone_opens_the_store(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->travel(11)->minutes();

        // Still sold out in this answer, because the work happens afterwards.
        $this->getJson('/api/products')->assertOk()->assertJsonPath('products', []);

        $this->assertStatus('expired', $order);
        $this->getJson('/api/products')->assertJsonPath('products.0.slug', 'game');
    }

    public function test_a_running_reservation_is_left_alone(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->travel(9)->minutes();
        $this->getJson('/api/products');

        $this->assertStatus('pending', $order);
    }

    public function test_the_cart_check_and_orders_continue_too(): void
    {
        foreach (['/api/cart/validate', '/api/orders'] as $path) {
            $this->addKeys(1, 1);
            $order = $this->startedOrder();
            $this->travel(11)->minutes();
            $path === '/api/orders' ? $this->getJson($path) : $this->postJson($path, ['items' => [['offer_id' => 1, 'quantity' => 1]]]);

            $this->assertStatus('expired', $order);
        }
    }

    public function test_every_stuck_status_is_finished(): void
    {
        $this->addKeys(1, 5);
        $orders = [];
        foreach (['closing', 'paid', 'refund_pending'] as $status) {
            $this->actingAs(User::factory()->create(), 'web');
            $orders[$status] = $this->startedOrder();
        }
        $this->payWithoutTellingUs($orders['paid']);
        $this->payWithoutTellingUs($orders['refund_pending']);

        $paid = ['paid_at' => now(), 'paid_amount_cents' => 1000];
        DB::table('orders')->where('id', $orders['closing']->id)->update(['status' => 'closing', 'close_reason' => 'buyer_cancelled']);
        DB::table('orders')->where('id', $orders['paid']->id)->update(['status' => 'paid', ...$paid]);
        DB::table('orders')->where('id', $orders['refund_pending']->id)->update(['status' => 'refund_pending', ...$paid]);

        $this->continue();
        $this->assertSame(['closing', 'paid', 'refund_pending'], $this->statuses(), 'Worked on a moment ago, so left alone.');

        $this->travel(31)->seconds();
        $this->continue();
        $this->assertSame(['cancelled', 'fulfilled', 'refunded'], $this->statuses());
    }

    public function test_three_at_a_time_and_a_broken_one_does_not_block_the_others(): void
    {
        $this->addKeys(1, 5);
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs(User::factory()->create(), 'web');
            $this->startedOrder();
        }
        $first = Order::query()->orderBy('id')->first();
        $this->providerIsSilent($first);
        $this->travel(11)->minutes();
        DB::table('simulated_payment_sessions')->where('order_id', $first->id)->update(['unavailable_until' => now()->addHour()]);

        $this->continue();
        $this->assertSame(['expired' => 2, 'pending' => 3], $this->amounts());
        $this->continue();
        $this->assertSame(['expired' => 4, 'pending' => 1], $this->amounts());
    }

    public function test_an_order_can_be_continued_again_after_a_pause(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->travel(11)->minutes();
        DB::table('simulated_payment_sessions')->update(['unavailable_until' => now()->addSeconds(10)]);
        $this->continue();
        $this->assertStatus('pending', $order);

        $this->travel(31)->seconds();
        $this->continue();
        $this->assertStatus('expired', $order);
    }

    public function test_an_unexpected_error_is_reported_and_the_next_order_still_continues(): void
    {
        Exceptions::fake();
        $this->addKeys(1, 2);
        $this->startedOrder();
        $this->actingAs(User::factory()->create(), 'web');
        $this->startedOrder();
        $this->travel(11)->minutes();

        $checks = 0;
        $this->mock(CheckPayment::class)->shouldReceive('handle')->twice()
            ->andReturnUsing(function () use (&$checks): never {
                $checks++;
                throw new RuntimeException("Broken order {$checks}");
            });

        $this->continue();
        Exceptions::assertReported(fn (RuntimeException $error) => $error->getMessage() === 'Broken order 1');
        Exceptions::assertReported(fn (RuntimeException $error) => $error->getMessage() === 'Broken order 2');
    }

    public function test_a_failure_after_the_answer_is_reported_and_the_visitor_never_sees_it(): void
    {
        Exceptions::fake();
        $this->mock(ContinueOrders::class)->shouldReceive('few')->once()->andThrow(new RuntimeException('Database gone'));

        $this->getJson('/api/products')->assertOk();
        Exceptions::assertReported(RuntimeException::class);
    }

    private function continue(): void
    {
        $this->app->make(ContinueOrders::class)->few();
    }

    /** @return list<string> */
    private function statuses(): array
    {
        return DB::table('orders')->orderBy('id')->pluck('status')->all();
    }

    /** @return array<string, int> */
    private function amounts(): array
    {
        return DB::table('orders')->groupBy('status')->orderBy('status')->selectRaw('status, count(*) AS amount')->pluck('amount', 'status')->all();
    }
}
