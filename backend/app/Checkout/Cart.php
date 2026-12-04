<?php

namespace App\Checkout;

/** What a buyer wants: offer IDs and quantities. Never prices, those come from the database. */
readonly class Cart
{
    /** @var array<int, int> quantity by offer ID, sorted by offer ID, which is also the locking order */
    public array $quantities;

    /** @param array<int, int> $quantities */
    public function __construct(array $quantities)
    {
        ksort($quantities);
        $this->quantities = $quantities;
    }

    /** @param list<array{offer_id: int, quantity: int}> $items */
    public static function fromItems(array $items): self
    {
        return new self(array_map(intval(...), array_column($items, 'quantity', 'offer_id')));
    }

    /** @return list<int> */
    public function offerIds(): array
    {
        return array_keys($this->quantities);
    }

    public function totalQuantity(): int
    {
        return array_sum($this->quantities);
    }

    public function hash(): string
    {
        return hash('sha256', json_encode($this->quantities, JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT));
    }
}
