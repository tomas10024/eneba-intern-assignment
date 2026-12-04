<?php

namespace App\Checkout;

use App\Models\Order;
use App\Payments\PaymentProviders;
use App\Payments\PaymentProviderUnavailable;

/** Gives the money back when a paid order cannot be delivered. */
class RefundOrder
{
    public function __construct(private PaymentProviders $providers) {}

    public function handle(Order $order): Order
    {
        if ($order->status !== OrderStatus::RefundPending) {
            return $order;
        }

        try {
            // Repeating it gives the same refund, so two requests at once refund only once (rule P5).
            $refundId = $this->providers->for($order)->refund($order->payment_session_id, $order->paid_amount_cents);
        } catch (PaymentProviderUnavailable) {
            return $order; // Tried again by ContinueOrders or the order page.
        }

        $order->changeStatus(OrderStatus::Refunded, ['refund_id' => $refundId, 'refunded_at' => now()]);

        return $order;
    }
}
