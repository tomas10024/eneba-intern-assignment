<?php

namespace App\Checkout;

use App\Models\Order;

/** Turns a paid order into sold keys, or into a refund. */
class DeliverOrder
{
    public function __construct(private RefundOrder $refund) {}

    public function handle(Order $order): Order
    {
        $order = ShortTransaction::run(function () use ($order): Order {
            $locked = $order->lockAgain();

            if (! in_array($locked->status, [OrderStatus::Paid, OrderStatus::LatePayment], true)) {
                return $locked;
            }

            Keys::lockOffers($locked);

            if ($this->canDeliver($locked) && Keys::sell($locked)) {
                // O10: saved together with the sold keys, or not at all.
                $locked->changeStatus(OrderStatus::Fulfilled, ['fulfilled_at' => now()]);
            } else {
                Keys::release($locked);
                $locked->changeStatus(OrderStatus::RefundPending);
            }

            return $locked;
        });

        return $this->refund->handle($order);
    }

    private function canDeliver(Order $order): bool
    {
        // P6
        if ($order->paid_amount_cents !== $order->total_cents) {
            return false;
        }

        if ($order->status === OrderStatus::Paid) {
            return true;
        }

        // The old keys may belong to someone else by now, so a late payment takes free ones.
        foreach ($order->items as $item) {
            if (! Keys::reserve($item)) {
                return false;
            }
        }

        return true;
    }
}
