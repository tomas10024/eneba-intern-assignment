<?php

namespace App\Checkout;

enum CloseReason: string
{
    case TimeRanOut = 'time_ran_out';
    case BuyerCancelled = 'buyer_cancelled';
    case CartReplaced = 'cart_replaced';

    public function closedStatus(): OrderStatus
    {
        return $this === self::TimeRanOut ? OrderStatus::Expired : OrderStatus::Cancelled;
    }
}
