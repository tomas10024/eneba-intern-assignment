<?php

namespace App\Payments;

/** What the provider says about a session. */
readonly class PaymentState
{
    private function __construct(public bool $isOpen, public ?int $paidAmountCents) {}

    public static function open(): self
    {
        return new self(true, null);
    }

    public static function expired(): self
    {
        return new self(false, null);
    }

    public static function paid(int $amountCents): self
    {
        return new self(false, $amountCents);
    }

    public function isPaid(): bool
    {
        return $this->paidAmountCents !== null;
    }

    /** Nobody can pay any more. Only then may keys be released (decision 28). */
    public function isExpired(): bool
    {
        return ! $this->isOpen && ! $this->isPaid();
    }
}
