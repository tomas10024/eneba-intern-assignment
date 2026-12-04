<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OwnerTest extends CheckoutTestCase
{
    public function test_a_revealed_key_is_the_right_one_and_recorded(): void
    {
        $order = $this->paidOrder();
        $key = $this->keyOf($order);

        $answer = $this->postJson("/api/orders/{$order->public_id}/keys/{$key}/reveal")->assertOk();

        $this->assertStringStartsWith('FAKE-', $answer->json('code'));
        $this->assertStringContainsString('no-store', $answer->headers->get('Cache-Control'));
        $this->assertSame($this->buyer->id, DB::table('key_reveals')->sole()->user_id);

        $this->postJson("/api/orders/{$order->public_id}/keys/{$key}/reveal")->assertOk();
        $this->assertSame(2, DB::table('key_reveals')->count());
    }

    public function test_key_codes_are_in_no_other_answer_and_no_log(): void
    {
        Log::spy();
        $order = $this->paidOrder();
        $code = $this->postJson("/api/orders/{$order->public_id}/keys/{$this->keyOf($order)}/reveal")->json('code');

        foreach (['/api/orders', "/api/orders/{$order->public_id}", "/api/simulated-payments/{$order->payment_session_id}", '/api/products'] as $path) {
            $body = $this->getJson($path)->assertOk()->getContent();
            $this->assertStringNotContainsString($code, $body);
            $this->assertStringNotContainsString('encrypted', $body);
        }
        Log::shouldNotHaveReceived('error');
        $this->assertStringNotContainsString($code, DB::table('payment_events')->pluck('payload')->implode(''));
    }

    public function test_everything_of_someone_else_is_not_found(): void
    {
        $order = $this->paidOrder();
        $key = $this->keyOf($order);
        $this->addKeys(1, 1);
        $open = $this->startedOrder();
        $this->actingAs(User::factory()->create(), 'web');

        $this->getJson('/api/orders')->assertOk()->assertJsonPath('orders', []);
        $this->getJson("/api/orders/{$order->public_id}")->assertNotFound()->assertExactJson(['message' => 'This was not found.']);
        $this->postJson("/api/orders/{$order->public_id}/keys/{$key}/reveal")->assertNotFound();
        foreach (['check-payment', 'open-payment', 'cancel'] as $action) {
            $this->postJson("/api/orders/{$open->public_id}/{$action}")->assertNotFound();
        }
        $this->getJson("/api/simulated-payments/{$open->payment_session_id}")->assertNotFound();
        $this->pay($open)->assertNotFound();
        $this->postJson("/api/simulated-payments/{$open->payment_session_id}/webhook")->assertNotFound();

        $this->assertStatus('pending', $open);
        $this->assertSame(0, DB::table('key_reveals')->count());
    }

    public function test_a_key_is_not_shown_through_another_order_or_before_payment(): void
    {
        $paid = $this->paidOrder();
        $key = $this->keyOf($paid);
        $this->addKeys(1, 1);
        $open = $this->startedOrder();
        $reserved = DB::table('game_keys')->where('status', 'reserved')->value('public_id');

        $this->postJson("/api/orders/{$open->public_id}/keys/{$key}/reveal")->assertNotFound();
        $this->postJson("/api/orders/{$open->public_id}/keys/{$reserved}/reveal")->assertNotFound();
        $this->postJson("/api/orders/{$paid->public_id}/keys/{$reserved}/reveal")->assertNotFound();
    }

    public function test_an_own_paid_order_does_not_open_other_keys(): void
    {
        $other = $this->paidOrder();
        $key = $this->keyOf($other);
        $mine = $this->paidOrder();
        $this->postJson("/api/orders/{$mine->public_id}/keys/{$key}/reveal")->assertNotFound();

        $this->actingAs(User::factory()->create(), 'web');
        $mine = $this->paidOrder();
        $this->postJson("/api/orders/{$mine->public_id}/keys/{$key}/reveal")->assertNotFound();
        $this->postJson("/api/orders/{$mine->public_id}/keys/{$this->keyOf($mine)}/reveal")->assertOk();

        $this->assertSame(1, DB::table('key_reveals')->count());
    }

    public function test_guests_are_refused(): void
    {
        $order = $this->paidOrder();
        $this->app['auth']->guard('web')->logout();

        $this->getJson('/api/orders')->assertUnauthorized();
        $this->start()->assertUnauthorized();
        $this->getJson("/api/orders/{$order->public_id}")->assertUnauthorized();
        $this->postJson("/api/simulated-payments/{$order->payment_session_id}/complete", ['outcome' => 'pay'])->assertUnauthorized();
    }

    public function test_odd_ids_are_not_found(): void
    {
        foreach (['1', 'abc', "'", '00000000-0000-0000-0000-00000000000g'] as $id) {
            $id = rawurlencode($id);
            $this->getJson("/api/orders/{$id}")->assertNotFound();
            $this->postJson("/api/simulated-payments/{$id}/complete", ['outcome' => 'pay'])->assertNotFound();
        }
        $this->getJson('/api/orders?page=0')->assertUnprocessable();
        $this->getJson('/api/orders?page=x')->assertUnprocessable();
    }

    public function test_the_history_is_newest_first_in_pages(): void
    {
        $this->addKeys(1, 12);
        for ($i = 0; $i < 12; $i++) {
            $this->travel(7)->minutes();
            $this->pay($this->startedOrder());
        }

        $first = $this->getJson('/api/orders')->assertOk()->assertJsonPath('has_more', true)->json('orders');
        $second = $this->getJson('/api/orders?page=2')->assertJsonPath('has_more', false)->json('orders');

        $this->assertSame(Order::query()->orderByDesc('id')->pluck('public_id')->all(), array_column([...$first, ...$second], 'id'));
    }

    public function test_unknown_outcomes_are_refused(): void
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();

        $this->pay($order, 'free')->assertUnprocessable();
    }

    private function paidOrder(): Order
    {
        $this->addKeys(1, 1);
        $order = $this->startedOrder();
        $this->pay($order)->assertJsonPath('order.status', 'fulfilled');

        return $order->fresh();
    }

    private function keyOf(Order $order): string
    {
        return $this->getJson("/api/orders/{$order->public_id}")->json('items.0.key_ids.0');
    }
}
