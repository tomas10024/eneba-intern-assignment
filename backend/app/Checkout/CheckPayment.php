<?php

namespace App\Checkout;

use App\Models\Order;
use App\Payments\PaymentProviders;
use App\Payments\PaymentProviderUnavailable;

/**
 * Asks the provider and does whatever comes next. Used by the webhook, the return page
 * and ContinueOrders, so all of them do exactly the same. Repeating it changes nothing.
 */
class CheckPayment
{
    public function __construct(
        private PaymentProviders $providers,
        private PaymentSession $session,
        private RecordPayment $recordPayment,
        private DeliverOrder $deliver,
        private RefundOrder $refund,
        private CloseOrder $close,
    ) {}

    /** @throws PaymentProviderUnavailable */
    public function handle(Order $order): Order
    {
        return match ($order->status) {
            OrderStatus::Pending, OrderStatus::Closing, OrderStatus::Expired, OrderStatus::Cancelled => $this->ask($order),
            OrderStatus::Paid, OrderStatus::LatePayment => $this->deliver->handle($order),
            OrderStatus::RefundPending => $this->refund->handle($order),
            OrderStatus::Fulfilled, OrderStatus::Refunded => $order,
        };
    }

    private function ask(Order $order): Order
    {
        $state = $this->providers->for($order)->check($this->session->idOf($order));

        if ($state->isPaid()) {
            return $this->recordPayment->handle($order, $state->paidAmountCents);
        }

        $mustClose = $order->status === OrderStatus::Closing
            || ($order->status === OrderStatus::Pending && ($state->isExpired() || $order->isOverdue()));

        return $mustClose ? $this->close->handle($order, CloseReason::TimeRanOut) : $order;
    }
}
