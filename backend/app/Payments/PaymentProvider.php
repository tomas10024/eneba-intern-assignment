<?php

namespace App\Payments;

use Carbon\CarbonInterface;

/**
 * What the checkout needs from a payment provider. Every call may be repeated safely.
 * Never called while a database transaction is open: a slow provider would hold locks.
 *
 * All methods throw PaymentProviderUnavailable when there is no answer.
 */
interface PaymentProvider
{
    public function name(): string;

    /**
     * The same order always gets the same session.
     *
     * @return string session ID
     */
    public function createSession(string $orderId, int $amountCents, CarbonInterface $expiresAt): string;

    public function check(string $sessionId): PaymentState;

    /** Ends the session if it is still open, and says what it is now. */
    public function expire(string $sessionId): PaymentState;

    /**
     * The same session is refunded at most once.
     *
     * @return string refund ID
     */
    public function refund(string $sessionId, int $amountCents): string;
}
