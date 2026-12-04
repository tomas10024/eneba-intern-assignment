<?php

namespace App\Search;

use App\Catalogue\Offers;

/**
 * What the search box shows while typing (decision 128): up to 5 game titles to search for,
 * up to 6 products that can be bought, and how many were found in all.
 */
class Suggestions
{
    public const int MIN_LETTERS = 2;

    private const int TEXTS = 5;

    private const int PRODUCTS = 6;

    public function __construct(private ProductSearch $search, private Offers $offers) {}

    /** @return array{texts: list<string>, products: list<array<string, mixed>>, total: int} */
    public function for(string $text): array
    {
        $normalized = $this->search->normalize($text);
        if (mb_strlen($normalized) < self::MIN_LETTERS) {
            return ['texts' => [], 'products' => [], 'total' => 0];
        }

        $ids = ProductSearch::idArray($this->search->matches($normalized));
        $found = $this->offers->cheapestPerProduct()->whereRaw('cheapest.product_id = any(?::bigint[])', [$ids]);
        $bestFirst = 'array_position(?::bigint[], cheapest.product_id)';

        return [
            // A game is as good as its best product.
            'texts' => (clone $found)->groupBy('cheapest.game_title')
                ->orderByRaw("min({$bestFirst})", [$ids])->limit(self::TEXTS)
                ->pluck('cheapest.game_title')->all(),
            'products' => (clone $found)->orderByRaw($bestFirst, [$ids])->limit(self::PRODUCTS)->get()
                ->map($this->offers->card(...))->values()->all(),
            'total' => $found->count(),
        ];
    }
}
