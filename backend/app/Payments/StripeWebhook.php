<?php

namespace App\Payments;

use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Receives Stripe's messages about Checkout sessions. Like the simulated one, a message is only a hint:
 * WebhookHandler asks Stripe whether the order is paid.
 */
class StripeWebhook
{
    private const int MAX_AGE_SECONDS = 300;

    public function __construct(private WebhookHandler $handler, #[\SensitiveParameter] private ?string $secret) {}

    public function receive(string $message, string $signature): void
    {
        abort_unless($this->isSigned($message, $signature), 403, 'The signature is wrong.');

        $event = json_decode($message, true);
        $session = $event['data']['object'] ?? null;

        $values = ['id' => $event['id'] ?? null, 'type' => $event['type'] ?? null, 'session_id' => $session['id'] ?? null];
        foreach ($values as $field => $value) {
            if (! is_string($value) || ! preg_match('/^[\w.-]{1,200}$/D', $value)) {
                throw ValidationException::withMessages([$field => 'The message is not complete.']);
            }
        }

        // Stripe may be set to send other events too. They are not about a checkout, so nothing to do.
        if (! str_starts_with($values['type'], 'checkout.session.')) {
            return;
        }

        $this->handler->handle('stripe', [...$values, 'order_id' => $session['client_reference_id'] ?? null]);
    }

    /** "t=<seconds>,v1=<hash>,v1=<hash>…": Stripe signs "<seconds>.<message>" with the endpoint's secret. */
    private function isSigned(string $message, string $header): bool
    {
        if (preg_match('/^whsec_\w+$/D', (string) $this->secret) !== 1) {
            throw new RuntimeException('STRIPE_WEBHOOK_SECRET must be the endpoint\'s signing secret ("whsec_…").');
        }

        $time = null;
        $hashes = [];
        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', $part, 2), 2, '');
            match ($name) {
                't' => $time = preg_match('/^\d{1,12}$/D', $value) === 1 ? (int) $value : null,
                'v1' => $hashes[] = $value,
                default => null, // v0 and future schemes are not used
            };
        }

        if ($time === null || abs(now()->getTimestamp() - $time) > self::MAX_AGE_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$time}.{$message}", $this->secret);

        return array_any($hashes, fn (string $hash): bool => hash_equals($expected, $hash));
    }
}
