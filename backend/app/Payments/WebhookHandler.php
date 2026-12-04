<?php

namespace App\Payments;

use App\Checkout\CheckPayment;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Handles a message whose signature was already checked.
 * The message is only a hint: whether an order is paid is always asked from the provider.
 */
class WebhookHandler
{
    public function __construct(private CheckPayment $checkPayment) {}

    /** @param array{id: string, type: string, session_id: string} $event */
    public function handle(string $provider, array $event): void
    {
        $order = Order::query()->where('payment_provider', $provider)
            ->where('payment_session_id', $event['session_id'])->first()
            ?? $this->byOwnReference($event);

        DB::table('payment_events')->insertOrIgnore([
            'provider' => $provider,
            'event_id' => $event['id'],
            'event_type' => $event['type'],
            'order_id' => $order?->id,
            'payload' => json_encode($event, JSON_THROW_ON_ERROR),
            'received_at' => now(),
        ]);

        $saved = DB::table('payment_events')->where('provider', $provider)->where('event_id', $event['id']);

        // P1: handled once. After a crash it is still empty, so a repeated message is tried again.
        if ((clone $saved)->whereNotNull('processed_at')->exists()) {
            return;
        }

        if ($order !== null) {
            $this->checkPayment->handle($order);
        }

        (clone $saved)->whereNull('processed_at')->update(['processed_at' => now(), 'order_id' => $order?->id]);
    }

    /** The server may have stopped after the session was created and before its ID was saved. */
    private function byOwnReference(array $event): ?Order
    {
        $id = $event['order_id'] ?? null;

        return is_string($id) && Str::isUuid($id)
            ? Order::query()->where('public_id', $id)->whereNull('payment_session_id')->first()
            : null;
    }
}
