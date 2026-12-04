<?php

namespace App\Checkout;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Closing = 'closing';
    case Paid = 'paid';
    case Fulfilled = 'fulfilled';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case LatePayment = 'late_payment';
    case RefundPending = 'refund_pending';
    case Refunded = 'refunded';

    /** The only allowed changes (rule O9). */
    public function canBecome(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Pending => [self::Closing, self::Paid],
            self::Closing => [self::Expired, self::Cancelled, self::Paid],
            self::Expired, self::Cancelled => [self::LatePayment],
            self::Paid, self::LatePayment => [self::Fulfilled, self::RefundPending],
            self::RefundPending => [self::Refunded],
            self::Fulfilled, self::Refunded => [],
        }, true);
    }

    /**
     * Something still has to happen, even if the buyer never returns.
     *
     * @return list<self>
     */
    public static function unfinished(): array
    {
        return [self::Pending, self::Closing, self::Paid, self::LatePayment, self::RefundPending];
    }
}
