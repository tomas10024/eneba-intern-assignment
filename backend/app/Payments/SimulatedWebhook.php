<?php

namespace App\Payments;

use Illuminate\Validation\ValidationException;

/**
 * Sends and receives the simulated provider's messages.
 * Sending gives the signed text straight to receiving: Laravel calling its own address
 * on a small server could wait on itself. The web address runs the same receive().
 */
class SimulatedWebhook
{
    public function __construct(private WebhookSignature $signature, private WebhookHandler $handler) {}

    public function send(string $sessionId, string $orderId): void
    {
        $message = json_encode([
            // The same payment always has the same event ID, so sending it twice is a repeated message.
            'id' => "event_{$sessionId}_completed",
            'type' => 'payment.completed',
            'session_id' => $sessionId,
            'order_id' => $orderId,
        ], JSON_THROW_ON_ERROR);

        $this->receive($message, $this->signature->sign($message));
    }

    public function receive(string $message, string $signature): void
    {
        abort_unless($this->signature->isValid($message, $signature), 403, 'The signature is wrong.');

        $event = json_decode($message, true);

        foreach (['id', 'type', 'session_id'] as $field) {
            if (! is_string($event[$field] ?? null) || ! preg_match('/^[\w.-]{1,200}$/D', $event[$field])) {
                throw ValidationException::withMessages([$field => 'The message is not complete.']);
            }
        }

        $this->handler->handle('simulated', $event);
    }
}
