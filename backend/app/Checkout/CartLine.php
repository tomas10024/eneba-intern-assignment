<?php

namespace App\Checkout;

/** One line of a cart as the store sees it now. */
readonly class CartLine
{
    /** @param object|null $offer empty when the offer does not exist or is hidden */
    public function __construct(
        public int $offerId,
        public int $quantity,
        public ?object $offer,
        public int $available,
    ) {}

    public function isFine(): bool
    {
        return $this->offer !== null && $this->available >= $this->quantity;
    }

    public function totalCents(): int
    {
        return $this->isFine() ? $this->offer->price_cents * $this->quantity : 0;
    }
}
