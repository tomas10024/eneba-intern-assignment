<?php

namespace App\Checkout;

use App\Models\Order;
use App\Payments\PaymentProviders;
use App\Payments\PaymentProviderUnavailable;

/** Makes sure an order has a payment session. Repeating it gives the same one (rule P3). */
class PaymentSession
{
    public function __construct(private PaymentProviders $providers) {}

    /** For starting an order: without an answer the order stays, and the next request tries again. */
    public function ensure(Order $order): Order
    {
        try {
            $this->idOf($order);
        } catch (PaymentProviderUnavailable) {
            // The browser sees an order without a session and offers "Try again".
        }

        return $order;
    }

    /** @throws PaymentProviderUnavailable */
    public function idOf(Order $order): string
    {
        if ($order->payment_session_id === null) {
            $page = $this->providers->for($order)->createSession($order->public_id, $order->total_cents, $order->payment_session_expires_at);
            Order::query()->whereKey($order->id)->whereNull('payment_session_id')
                ->update(['payment_session_id' => $page->sessionId, 'payment_url' => $page->url]);
            $order->refresh();
        }

        return $order->payment_session_id;
    }
}
