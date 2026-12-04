<?php

namespace Tests\Feature\Checkout;

use App\Models\Order;
use App\Payments\WebhookSignature;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;

class WebhookTest extends CheckoutTestCase
{
    private Order $paidOrder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->addKeys(1, 1);
        $this->paidOrder = $this->startedOrder();
        $this->flushHeaders();
    }

    public function test_the_web_address_delivers_a_paid_order(): void
    {
        $this->payWithoutTellingUs($this->paidOrder);

        $this->send($this->message())->assertNoContent();
        $this->send($this->message())->assertNoContent();

        $this->assertStatus('fulfilled', $this->paidOrder);
        $this->assertSame(1, DB::table('payment_events')->count());
    }

    public function test_a_handled_message_is_not_handled_again(): void
    {
        $this->send($this->message())->assertNoContent();
        $this->payWithoutTellingUs($this->paidOrder);

        $this->send($this->message())->assertNoContent();
        $this->assertStatus('pending', $this->paidOrder);

        // The order is not lost: every other way still asks the provider.
        $this->assertSame('fulfilled', $this->checkPayment($this->paidOrder)->status->value);
    }

    public function test_a_true_signature_alone_does_not_make_an_order_paid(): void
    {
        $this->send($this->message())->assertNoContent();

        $this->assertStatus('pending', $this->paidOrder);
    }

    #[TestWith([''])]
    #[TestWith(['nonsense'])]
    #[TestWith(['t=1,v1=00'])]
    public function test_a_wrong_signature_is_refused(string $signature): void
    {
        $this->payWithoutTellingUs($this->paidOrder);

        $this->send($this->message(), $signature)->assertForbidden();
        $this->assertStatus('pending', $this->paidOrder);
        $this->assertSame(0, DB::table('payment_events')->count());
    }

    public function test_a_changed_message_or_time_is_refused(): void
    {
        $signature = $this->signature()->sign($this->message());

        $this->send(str_replace('event_1', 'event_2', $this->message()), $signature)->assertForbidden();
        $this->send($this->message(), preg_replace('/t=\d+/', 't='.(now()->getTimestamp() + 1), $signature))->assertForbidden();
        $this->send($this->message(), $signature)->assertNoContent();
    }

    public function test_an_old_message_is_refused(): void
    {
        $signature = $this->signature()->sign($this->message());
        $this->travel(301)->seconds();

        $this->send($this->message(), $signature)->assertForbidden();
    }

    #[TestWith(['not json'])]
    #[TestWith(['{"id":"a"}'])]
    #[TestWith(['{"id":["a"],"type":"b","session_id":"c"}'])]
    #[TestWith(['{"id":"a b","type":"b","session_id":"c"}'])]
    public function test_a_signed_but_broken_message_is_refused(string $message): void
    {
        $this->send($message)->assertUnprocessable();
    }

    public function test_an_unknown_payment_is_noted_and_ignored(): void
    {
        $this->send(json_encode(['id' => 'event_x', 'type' => 'payment.completed', 'session_id' => 'unknown', 'order_id' => str_repeat('-', 36)]))->assertNoContent();

        $this->assertNull(DB::table('payment_events')->value('order_id'));
    }

    public function test_the_order_is_found_even_if_its_session_was_not_saved(): void
    {
        $message = $this->message();
        $this->payWithoutTellingUs($this->paidOrder);
        DB::table('orders')->update(['payment_session_id' => null]);

        $this->send($message)->assertNoContent();
        $this->assertStatus('fulfilled', $this->paidOrder);
    }

    public function test_a_silent_provider_lets_the_sender_try_again(): void
    {
        $this->payWithoutTellingUs($this->paidOrder);
        $this->providerIsSilent($this->paidOrder);
        $this->send($this->message())->assertServiceUnavailable();

        $this->providerIsSilent($this->paidOrder, false);
        $this->send($this->message())->assertNoContent();
        $this->assertStatus('fulfilled', $this->paidOrder);
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['base64:c2hvcnQ='])]
    public function test_a_missing_or_weak_secret_is_refused(?string $secret): void
    {
        $this->expectException(RuntimeException::class);

        new WebhookSignature($secret);
    }

    private function message(): string
    {
        return json_encode(['id' => 'event_1', 'type' => 'payment.completed', 'session_id' => $this->paidOrder->payment_session_id, 'order_id' => $this->paidOrder->public_id]);
    }

    private function signature(): WebhookSignature
    {
        return $this->app->make(WebhookSignature::class);
    }

    private function send(string $message, ?string $signature = null): TestResponse
    {
        return $this->call('POST', '/api/payments/simulated/webhook', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIMULATED_SIGNATURE' => $signature ?? $this->signature()->sign($message),
        ], content: $message);
    }
}
