<?php

namespace App\Checkout;

use App\Models\Order;
use App\Payments\PaymentProviders;
use App\Payments\PaymentProviderUnavailable;

/** Ends an unpaid order. Keys are released only after the provider says nobody can pay any more (decision 28). */
class CloseOrder
{
    public function __construct(
        private PaymentProviders $providers,
        private PaymentSession $session,
        private RecordPayment $recordPayment,
    ) {}

    public function handle(Order $order, CloseReason $reason): Order
    {
        // Saved first, so the reason is known if the provider does not answer now.
        if ($order->status === OrderStatus::Pending) {
            $order->changeStatus(OrderStatus::Closing, ['close_reason' => $reason]);
        }
        if ($order->status !== OrderStatus::Closing) {
            return $order;
        }

        try {
            $state = $this->providers->for($order)->expire($this->session->idOf($order));
        } catch (PaymentProviderUnavailable) {
            return $order;
        }

        if ($state->isPaid()) {
            return $this->recordPayment->handle($order, $state->paidAmountCents);
        }
        if ($state->isExpired()) {
            $this->release($order);
        }

        return $order->refresh();
    }

    private function release(Order $order): void
    {
        ShortTransaction::run(function () use ($order): void {
            $locked = $order->lockAgain();

            if ($locked->status !== OrderStatus::Closing) {
                return;
            }

            Keys::lockOffers($locked);
            Keys::release($locked);
            $locked->changeStatus($locked->close_reason->closedStatus(), ['closed_at' => now()]);
        });
    }
}
