<?php

namespace App\Checkout;

use App\Models\Order;

/** Saves that money arrived, then delivers. Two transactions: the payment stays saved if delivery fails. */
class RecordPayment
{
    public function __construct(private DeliverOrder $deliver) {}

    public function handle(Order $order, int $amountCents): Order
    {
        $order = ShortTransaction::run(function () use ($order, $amountCents): Order {
            $locked = $order->lockAgain();
            $next = match ($locked->status) {
                OrderStatus::Pending, OrderStatus::Closing => OrderStatus::Paid,
                OrderStatus::Expired, OrderStatus::Cancelled => OrderStatus::LatePayment,
                default => null, // Already saved by another request.
            };

            if ($next !== null) {
                $locked->changeStatus($next, ['paid_at' => now(), 'paid_amount_cents' => $amountCents]);
            }

            return $locked;
        });

        return $this->deliver->handle($order);
    }
}
