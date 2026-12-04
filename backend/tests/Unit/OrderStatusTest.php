<?php

namespace Tests\Unit;

use App\Checkout\OrderStatus;
use PHPUnit\Framework\TestCase;

/** Rule O9: the arrows of "Order statuses" in PLAN.md, and no others. */
class OrderStatusTest extends TestCase
{
    private const array ARROWS = [
        'pending' => ['closing', 'paid'],
        'closing' => ['expired', 'cancelled', 'paid'],
        'expired' => ['late_payment'],
        'cancelled' => ['late_payment'],
        'paid' => ['fulfilled', 'refund_pending'],
        'late_payment' => ['fulfilled', 'refund_pending'],
        'refund_pending' => ['refunded'],
        'fulfilled' => [],
        'refunded' => [],
    ];

    public function test_only_the_planned_status_changes_are_allowed(): void
    {
        foreach (OrderStatus::cases() as $from) {
            $allowed = array_values(array_map(
                fn (OrderStatus $to) => $to->value,
                array_filter(OrderStatus::cases(), fn (OrderStatus $to) => $from->canBecome($to)),
            ));

            $this->assertEqualsCanonicalizing(self::ARROWS[$from->value], $allowed, "From {$from->value}");
        }
    }

    public function test_unfinished_orders_are_the_ones_the_server_must_finish_on_its_own(): void
    {
        // Expired and cancelled orders change only if money arrives, which the provider tells us.
        $this->assertEqualsCanonicalizing(['pending', 'closing', 'paid', 'late_payment', 'refund_pending'],
            array_map(fn (OrderStatus $status) => $status->value, OrderStatus::unfinished()));
    }
}
