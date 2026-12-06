<?php

namespace Tests\Feature\Checkout;

use App\Checkout\OrderStatus;
use App\Models\Order;
use App\Payments\PaymentProviders;
use App\Payments\PaymentProviderUnavailable;
use App\Payments\StripeProvider;
use App\Payments\StripeRefused;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use LogicException;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;

/** Decision 146. Stripe is played by a fake that keeps its sessions in memory: no keys and no network needed. */
class StripeTest extends CheckoutTestCase
{
    private const string WEBHOOK_SECRET = 'whsec_testsecret';

    /** @var array<string, array<string, mixed>> Stripe's sessions by ID */
    private array $sessions = [];

    /** @var array<string, string> session ID by idempotency key */
    private array $idempotency = [];

    /** @var list<array<string, mixed>> */
    private array $refunds = [];

    private bool $isDown = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paymentMethod = 'stripe';
        config([
            'payments.stripe.secret_key' => 'sk_test_fake',
            'payments.stripe.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => $this->stripe($request));
        $this->addKeys(1, 2);
    }

    public function test_starting_an_order_opens_a_stripe_page(): void
    {
        $this->freezeSecond();
        $answer = $this->start()->assertCreated();
        $session = $this->sessions[$answer->json('payment_session_id')];

        $this->assertSame($session['url'], $answer->json('payment_url'));
        $this->assertSame([1000, 'eur', $answer->json('id')], [
            $session['request']['line_items'][0]['price_data']['unit_amount'],
            $session['request']['line_items'][0]['price_data']['currency'],
            $session['request']['client_reference_id'],
        ]);
        $this->assertSame("http://localhost:5173/orders/{$answer->json('id')}?returned=1", $session['request']['success_url']);
        $this->assertSame('stripe', $this->order()->payment_provider);

        // Stripe refuses less than 30 minutes, so the session gets at least 31.
        $this->assertGreaterThanOrEqual(now()->addMinutes(31)->getTimestamp(), (int) $session['request']['expires_at']);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer sk_test_fake')
            && str_starts_with($request->header('Idempotency-Key')[0] ?? '', 'ameba-session-')
            // Stripe reads form fields, with brackets for nested values.
            && str_contains($request->body(), 'line_items%5B0%5D%5Bprice_data%5D%5Bunit_amount%5D=1000'));
    }

    public function test_the_same_order_gets_the_same_session(): void
    {
        $order = $this->startedOrder();
        $first = $order->payment_session_id;
        DB::table('orders')->update(['payment_session_id' => null, 'payment_url' => null]);

        // A crash after Stripe answered: the next request sends the same values and gets the same session.
        $this->start(key: $order->idempotency_key)->assertOk()->assertJsonPath('payment_session_id', $first);
        $this->assertCount(1, $this->sessions);
    }

    public function test_the_webhook_delivers_a_paid_order(): void
    {
        $order = $this->startedOrder();
        $this->payOnStripe($order);

        $this->webhook('checkout.session.completed', $order)->assertNoContent();
        $this->webhook('checkout.session.completed', $order)->assertNoContent();

        $this->assertStatus('fulfilled', $order);
        $this->assertKeys(['sold' => 1, 'available' => 1]);
        $this->assertSame(1, DB::table('payment_events')->where('provider', 'stripe')->count());
    }

    public function test_a_message_alone_does_not_make_an_order_paid(): void
    {
        $order = $this->startedOrder();

        $this->webhook('checkout.session.completed', $order)->assertNoContent();

        $this->assertStatus('pending', $order);
    }

    public function test_returning_from_stripe_checks_the_payment(): void
    {
        $order = $this->startedOrder();
        $this->payOnStripe($order);

        $this->postJson("/api/orders/{$order->public_id}/check-payment")->assertOk()->assertJsonPath('status', 'fulfilled');
    }

    public function test_cancelling_ends_the_stripe_session_and_frees_the_keys(): void
    {
        $order = $this->startedOrder();

        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJsonPath('status', 'cancelled');

        $this->assertSame('expired', $this->sessions[$order->payment_session_id]['status']);
        $this->assertKeys(['available' => 2]);
    }

    public function test_a_payment_in_the_last_second_wins_over_cancelling(): void
    {
        $order = $this->startedOrder();
        // Paid after we read the session, before we asked to end it: Stripe refuses to end it.
        $this->sessions[$order->payment_session_id]['pay_when_ended'] = true;

        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJsonPath('status', 'fulfilled');
    }

    public function test_a_wrong_amount_is_refunded_once(): void
    {
        $order = $this->startedOrder();
        $this->payOnStripe($order, 999);

        $this->assertSame(OrderStatus::Refunded, $this->checkPayment($order)->status);
        $this->assertSame([['payment_intent' => 'pi_1', 'amount' => 999]], array_map(
            fn (array $refund) => array_intersect_key($refund, ['payment_intent' => 1, 'amount' => 1]), $this->refunds));

        // Asked again later: the refund made earlier is found, no second one.
        $provider = $this->app->make(StripeProvider::class);
        $this->assertSame('re_1', $provider->refund($order->payment_session_id, 999));
        $this->assertCount(1, $this->refunds);
    }

    public function test_only_a_paid_session_can_be_refunded(): void
    {
        $order = $this->startedOrder();
        $this->expectException(LogicException::class);

        $this->app->make(StripeProvider::class)->refund($order->payment_session_id, 1000);
    }

    public function test_while_stripe_is_down_the_keys_stay_reserved(): void
    {
        $order = $this->startedOrder();
        $this->isDown = true;

        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJsonPath('status', 'closing');
        $this->postJson("/api/orders/{$order->public_id}/check-payment")->assertServiceUnavailable();
        $this->assertKeys(['reserved' => 1, 'available' => 1]);

        $this->isDown = false;
        $this->postJson("/api/orders/{$order->public_id}/check-payment")->assertJsonPath('status', 'cancelled');
    }

    public function test_an_order_without_an_answer_gets_its_page_later(): void
    {
        $this->isDown = true;
        $id = $this->start()->assertCreated()->assertJsonPath('payment_url', null)->json('id');

        $this->isDown = false;
        $this->postJson("/api/orders/{$id}/open-payment")->assertOk()->assertJsonPath('payment_url', 'https://checkout.stripe.com/c/pay/cs_test_1');
    }

    public function test_a_refusal_from_stripe_is_an_error(): void
    {
        $this->expectException(StripeRefused::class);
        $this->expectExceptionMessage('Stripe refused: No such checkout.session');

        $this->app->make(StripeProvider::class)->check('cs_test_unknown');
    }

    public function test_a_connection_problem_means_unavailable(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));
        $this->expectException(PaymentProviderUnavailable::class);

        $this->app->make(StripeProvider::class)->check('cs_test_1');
    }

    #[TestWith([null])]
    #[TestWith(['sk_live_real'])]
    #[TestWith(['pk_test_public'])]
    public function test_only_a_secret_test_key_is_accepted(?string $key): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Live keys are refused');

        new StripeProvider($key)->check('cs_test_1');
    }

    #[TestWith(['cs_live_1'])]
    #[TestWith(['../refunds'])]
    public function test_only_a_test_session_id_is_sent(string $id): void
    {
        $this->expectException(LogicException::class);

        $this->app->make(StripeProvider::class)->check($id);
    }

    public function test_stripe_is_never_called_inside_a_transaction(): void
    {
        $this->expectExceptionMessage('inside a transaction');

        DB::transaction(fn () => $this->app->make(StripeProvider::class)->check('cs_test_1'));
    }

    public function test_the_simulated_page_needs_no_stripe(): void
    {
        $this->paymentMethod = 'simulated';
        $order = $this->startedOrder();

        $this->assertSame('/pay/'.$order->payment_session_id, $this->getJson("/api/orders/{$order->public_id}")->json('payment_url'));
        $this->postJson("/api/orders/{$order->public_id}/cancel")->assertJsonPath('status', 'cancelled');
        Http::assertNothingSent();
    }

    public function test_another_payment_method_replaces_the_open_order(): void
    {
        $this->paymentMethod = 'simulated';
        $first = $this->startedOrder();

        $this->paymentMethod = 'stripe';
        $second = $this->startedOrder();

        $this->assertStatus('cancelled', $first);
        $this->assertSame('cart_replaced', $first->fresh()->close_reason->value);
        $this->assertSame('stripe', $second->payment_provider);
        $this->assertSame('stripe', $this->app->make(PaymentProviders::class)->for($second)->name());
        $this->assertKeys(['reserved' => 1, 'available' => 1]);
    }

    public function test_an_unknown_provider_is_refused(): void
    {
        $this->expectExceptionMessage('Unknown payment provider "paypal"');

        $this->app->make(PaymentProviders::class)->named('paypal');
    }

    public function test_the_cart_check_offers_stripe_only_with_both_keys(): void
    {
        $check = fn () => $this->postJson('/api/cart/validate', ['items' => [['offer_id' => 1, 'quantity' => 1]]])->assertOk();

        $check()->assertJsonPath('payment_methods', ['simulated', 'stripe']);
        config(['payments.stripe.webhook_secret' => null]);
        $check()->assertJsonPath('payment_methods', ['simulated']);
    }

    #[TestWith(['t=%t,v1=0000'])]
    #[TestWith(['v1=%h'])]
    #[TestWith(['t=%old,v1=%h'])]
    #[TestWith([''])]
    public function test_a_wrong_or_old_signature_is_refused(string $header): void
    {
        $order = $this->startedOrder();
        $this->payOnStripe($order);
        $message = $this->message('checkout.session.completed', $order);
        $time = now()->getTimestamp();
        $header = strtr($header, ['%old' => (string) ($time - 301), '%t' => (string) $time, '%h' => hash_hmac('sha256', "{$time}.{$message}", self::WEBHOOK_SECRET)]);

        $this->sendWebhook($message, $header)->assertForbidden();
        $this->assertStatus('pending', $order);
    }

    public function test_one_right_hash_among_several_is_enough(): void
    {
        $order = $this->startedOrder();
        $this->payOnStripe($order);
        $message = $this->message('checkout.session.completed', $order);
        $time = now()->getTimestamp();
        $hash = hash_hmac('sha256', "{$time}.{$message}", self::WEBHOOK_SECRET);

        $this->sendWebhook($message, "t={$time},v1=".str_repeat('0', 64).",v1={$hash},v0=old")->assertNoContent();
        $this->assertStatus('fulfilled', $order);
    }

    public function test_other_events_are_ignored(): void
    {
        $order = $this->startedOrder();

        $this->webhook('payment_intent.created', $order)->assertNoContent();
        $this->assertSame(0, DB::table('payment_events')->count());
    }

    public function test_a_signed_but_broken_message_is_refused(): void
    {
        $this->sendWebhook('{"id":"evt_1","type":"checkout.session.completed","data":{"object":{}}}')->assertUnprocessable();
    }

    public function test_a_missing_webhook_secret_is_an_error(): void
    {
        config(['payments.stripe.webhook_secret' => null]);

        $this->withoutExceptionHandling();
        $this->expectExceptionMessage('STRIPE_WEBHOOK_SECRET');
        $this->sendWebhook('{}', 't=1,v1=00');
    }

    private function payOnStripe(Order $order, ?int $amountCents = null): void
    {
        $this->sessions[$order->fresh()->payment_session_id] = [
            ...$this->sessions[$order->fresh()->payment_session_id],
            'status' => 'complete',
            'payment_status' => 'paid',
            'payment_intent' => 'pi_1',
            'amount_total' => $amountCents ?? $order->total_cents,
        ];
    }

    private function webhook(string $type, Order $order): TestResponse
    {
        return $this->sendWebhook($this->message($type, $order));
    }

    private function message(string $type, Order $order): string
    {
        $order = $order->fresh();

        return json_encode(['id' => "evt_{$type}", 'type' => $type, 'data' => ['object' => [
            'id' => $order->payment_session_id, 'object' => 'checkout.session', 'client_reference_id' => $order->public_id,
        ]]]);
    }

    private function sendWebhook(string $message, ?string $signature = null): TestResponse
    {
        $time = now()->getTimestamp();
        $signature ??= "t={$time},v1=".hash_hmac('sha256', "{$time}.{$message}", self::WEBHOOK_SECRET);

        return $this->call('POST', '/api/payments/stripe/webhook', server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $signature,
        ], content: $message);
    }

    /** A small Stripe: Checkout sessions, ending them, and refunds. */
    private function stripe(Request $request): PromiseInterface
    {
        if ($this->isDown) {
            return Http::response(['error' => ['message' => 'Something went wrong on our end.']], 500);
        }

        $path = (string) parse_url($request->url(), PHP_URL_PATH);
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $data = $request->method() === 'GET' ? $query : $request->data();
        $session = preg_match('#^/v1/checkout/sessions/(\w+)#', $path, $match) === 1 ? $match[1] : null;

        if ($session !== null && ! isset($this->sessions[$session])) {
            return Http::response(['error' => ['message' => "No such checkout.session: '{$session}'"]], 404);
        }

        return match ($request->method().' '.preg_replace('#/cs_\w+#', '/{id}', $path)) {
            'POST /v1/checkout/sessions' => Http::response($this->createSession($request, $data)),
            'GET /v1/checkout/sessions/{id}' => Http::response($this->sessions[$session]),
            'POST /v1/checkout/sessions/{id}/expire' => $this->endSession($session),
            'GET /v1/refunds' => Http::response(['data' => array_values(array_filter(
                $this->refunds, fn (array $refund) => $refund['payment_intent'] === $data['payment_intent']))]),
            'POST /v1/refunds' => Http::response($this->refunds[] = [...$data, 'id' => 're_'.(count($this->refunds) + 1)]),
        };
    }

    /** @param array<string, mixed> $data */
    private function createSession(Request $request, array $data): array
    {
        $key = $request->header('Idempotency-Key')[0];
        $id = $this->idempotency[$key] ??= 'cs_test_'.(count($this->sessions) + 1);
        $this->sessions[$id] ??= [
            'id' => $id,
            'url' => "https://checkout.stripe.com/c/pay/{$id}",
            'status' => 'open',
            'payment_status' => 'unpaid',
            'payment_intent' => null,
            'amount_total' => (int) $data['line_items'][0]['price_data']['unit_amount'],
            'request' => $data,
        ];

        return $this->sessions[$id];
    }

    private function endSession(string $id): PromiseInterface
    {
        if ($this->sessions[$id]['pay_when_ended'] ?? false) {
            $this->sessions[$id] = [...$this->sessions[$id], 'status' => 'complete', 'payment_status' => 'paid',
                'payment_intent' => 'pi_1'];
        }
        if ($this->sessions[$id]['status'] !== 'open') {
            return Http::response(['error' => ['message' => 'Only Checkout Sessions with a status of open can be expired.']], 400);
        }
        $this->sessions[$id]['status'] = 'expired';

        return Http::response($this->sessions[$id]);
    }
}
