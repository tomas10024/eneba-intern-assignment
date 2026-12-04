<?php

namespace App\Checkout;

use App\Catalogue\Offers;
use Illuminate\Support\Facades\DB;

/** Compares a cart with the store: prices, sold out offers, regions. Changes nothing. */
class CartCheck
{
    public function __construct(private Offers $offers) {}

    /** @return list<CartLine> */
    public function lines(Cart $cart): array
    {
        $offers = $this->offers->active($cart->offerIds());
        $available = DB::table('game_keys')->whereIn('offer_id', $cart->offerIds())->where('status', 'available')
            ->groupBy('offer_id')->selectRaw('offer_id, count(*) AS amount')->pluck('amount', 'offer_id');

        return array_map(fn (int $id) => new CartLine(
            $id,
            $cart->quantities[$id],
            $offers->get($id),
            $offers->has($id) ? (int) ($available[$id] ?? 0) : 0,
        ), $cart->offerIds());
    }

    /** @param list<CartLine> $lines */
    public static function totalCents(array $lines): int
    {
        return array_sum(array_map(fn (CartLine $line) => $line->totalCents(), $lines));
    }

    /** @param list<CartLine> $lines */
    public static function canBeBought(array $lines): bool
    {
        return $lines !== []
            && array_all($lines, fn (CartLine $line) => $line->isFine())
            && array_sum(array_map(fn (CartLine $line) => $line->quantity, $lines)) <= config('ameba.max_per_order');
    }

    /**
     * What the browser sees.
     *
     * @return array<string, mixed>
     */
    public function describe(Cart $cart): array
    {
        $lines = $this->lines($cart);

        return [
            'lines' => array_map($this->describeLine(...), $lines),
            'total_cents' => self::totalCents($lines),
            'can_be_bought' => self::canBeBought($lines),
        ];
    }

    /** @return array<string, mixed> */
    private function describeLine(CartLine $line): array
    {
        return [
            'offer_id' => $line->offerId,
            'quantity' => $line->quantity,
            'status' => match (true) {
                $line->isFine() => 'ok',
                $line->available > 0 => 'not_enough',
                default => 'sold_out',
            },
            // How many more a seller has is nobody's business.
            'available' => min($line->available, config('ameba.max_per_offer')),
            'product' => $line->offer === null ? null : $this->offers->describeProduct($line->offer),
            'seller' => $line->offer?->seller,
            'price_cents' => $line->offer?->price_cents,
            'next_offer' => $line->isFine() ? null : $this->offers->cheapestInstead($line->offerId),
        ];
    }
}
