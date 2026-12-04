<?php

namespace App\Payments;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use LogicException;
use RuntimeException;

/**
 * Stripe's hosted Checkout page in test mode (decision 146). Uses Stripe's web API directly (B73).
 * Whether an order is paid is always read from Stripe, never taken from the browser.
 */
class StripeProvider implements PaymentProvider
{
    private const string API = 'https://api.stripe.com/v1';

    /** Stripe ends a session no sooner than 30 minutes after it was made. One minute more for slow answers. */
    private const int SHORTEST_SESSION_SECONDS = 31 * 60;

    /** Repeated calls within these seconds send the same values, so Stripe gives the same session (P3, B74). */
    private const int ROUNDING_SECONDS = 300;

    public function __construct(#[\SensitiveParameter] private ?string $secretKey) {}

    public function name(): string
    {
        return 'stripe';
    }

    public function createSession(string $orderId, int $amountCents, CarbonInterface $expiresAt): PaymentPage
    {
        // The order still ends on time: CloseOrder ends the session itself when the reservation is over.
        $expires = max($expiresAt->getTimestamp(), now()->getTimestamp() + self::SHORTEST_SESSION_SECONDS);
        $expires = (int) ceil($expires / self::ROUNDING_SECONDS) * self::ROUNDING_SECONDS;
        $orderPage = rtrim((string) config('app.url'), '/')."/orders/{$orderId}";

        $session = $this->send('post', '/checkout/sessions', [
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => ['currency' => 'eur', 'unit_amount' => $amountCents, 'product_data' => ['name' => 'Ameba order']],
            ]],
            'client_reference_id' => $orderId,
            'metadata' => ['order_id' => $orderId],
            'expires_at' => $expires,
            'success_url' => "{$orderPage}?returned=1",
            'cancel_url' => $orderPage,
        ], "ameba-session-{$orderId}-{$expires}");

        return new PaymentPage($session['id'], $session['url']);
    }

    public function check(string $sessionId): PaymentState
    {
        return $this->state($this->session($sessionId));
    }

    public function expire(string $sessionId): PaymentState
    {
        $session = $this->session($sessionId);

        if ($session['status'] === 'open') {
            try {
                $session = $this->send('post', "/checkout/sessions/{$sessionId}/expire");
            } catch (StripeRefused) {
                // Only an open session can be ended. It was paid or ended a moment ago: ask again.
                $session = $this->session($sessionId);
            }
        }

        return $this->state($session);
    }

    public function refund(string $sessionId, int $amountCents): string
    {
        $session = $this->session($sessionId);
        $payment = $session['payment_intent'] ?? null;

        if ($session['payment_status'] !== 'paid' || ! is_string($payment)) {
            throw new LogicException('Only a paid session can be refunded.');
        }

        // P5: a refund made earlier is found again, also after Stripe forgot the idempotency key (24 hours).
        $earlier = $this->send('get', '/refunds', ['payment_intent' => $payment, 'limit' => 1])['data'][0]['id'] ?? null;

        return $earlier ?? $this->send('post', '/refunds', [
            'payment_intent' => $payment,
            'amount' => $amountCents,
        ], "ameba-refund-{$sessionId}")['id'];
    }

    /** @return array<string, mixed> */
    private function session(string $sessionId): array
    {
        if (preg_match('/^cs_test_\w{1,200}$/D', $sessionId) !== 1) {
            throw new LogicException('Not a Stripe test session ID.');
        }

        return $this->send('get', "/checkout/sessions/{$sessionId}");
    }

    /** @param array<string, mixed> $session */
    private function state(array $session): PaymentState
    {
        return match (true) {
            $session['payment_status'] === 'paid' => PaymentState::paid($session['amount_total']),
            $session['status'] === 'expired' => PaymentState::expired(),
            // Open, or complete with the money not there yet: nobody may take the keys away.
            default => PaymentState::open(),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array $data = [], ?string $idempotencyKey = null): array
    {
        if (DB::transactionLevel() > 0) {
            throw new LogicException('The payment provider must not be called inside a transaction.');
        }

        try {
            $request = $this->client()->withHeaders(array_filter(['Idempotency-Key' => $idempotencyKey]));
            $response = $method === 'get' ? $request->get($path, $data) : $request->post($path, $data);
        } catch (ConnectionException) {
            throw new PaymentProviderUnavailable;
        }

        // 409: the same idempotency key is still being handled. 429: too many requests.
        if ($response->serverError() || in_array($response->status(), [409, 429], true)) {
            throw new PaymentProviderUnavailable;
        }
        if ($response->failed()) {
            throw new StripeRefused($this->messageOf($response));
        }

        return $response->json();
    }

    private function client(): PendingRequest
    {
        if (preg_match('/^(sk|rk)_test_\w+$/D', (string) $this->secretKey) !== 1) {
            throw new RuntimeException('STRIPE_SECRET_KEY must be a Stripe test key ("sk_test_…"). Live keys are refused.');
        }

        return Http::baseUrl(self::API)->withToken($this->secretKey)->asForm()->acceptJson()
            ->connectTimeout(5)->timeout(15);
    }

    private function messageOf(Response $response): string
    {
        return 'Stripe refused: '.($response->json('error.message') ?? "status {$response->status()}");
    }
}
