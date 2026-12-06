<?php

namespace App\Catalogue;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Reads offers. One can be bought if it, its product and its seller are active and it has a free key (rule C6). */
class Offers
{
    /**
     * Active offers by ID, with or without free keys.
     *
     * @param  list<int>  $ids
     * @return Collection<int, object>
     */
    public function active(array $ids): Collection
    {
        return $this->query()->whereIn('offers.id', $ids)->get()->keyBy('id');
    }

    /**
     * Another offer of the same product, the cheapest one that can be bought.
     *
     * @return array{offer_id: int, price_cents: int, seller: string}|null
     */
    public function cheapestInstead(int $offerId): ?array
    {
        $offer = $this->inStock($this->query())
            ->where('offers.product_id', DB::table('offers')->where('id', $offerId)->select('product_id'))
            ->where('offers.id', '<>', $offerId)
            ->orderBy('offers.price_cents')->orderBy('offers.id')
            ->first();

        return $offer === null ? null : ['offer_id' => $offer->id, 'price_cents' => $offer->price_cents, 'seller' => $offer->seller];
    }

    /**
     * The cheapest offer of every product that can be bought, one row per product (rules C6 and C8).
     * Read it as the table `cheapest`.
     */
    public function cheapestPerProduct(): Builder
    {
        $cheapest = $this->inStock($this->query())
            ->distinct('offers.product_id')
            ->orderBy('offers.product_id')->orderBy('offers.price_cents')->orderBy('offers.id');

        return DB::query()->fromSub($cheapest, 'cheapest');
    }

    /**
     * Offers of one product that can be bought, cheapest first.
     *
     * @return Collection<int, object>
     */
    public function ofProduct(int $productId): Collection
    {
        return $this->inStock($this->query())
            ->where('offers.product_id', $productId)
            ->orderBy('offers.price_cents')->orderBy('offers.id')
            ->get();
    }

    /** A product card with its cheapest offer. */
    public function card(object $row): array
    {
        return [
            ...$this->describeProduct($row),
            'offer' => [
                'id' => $row->id,
                'seller' => $row->seller,
                'price_cents' => $row->price_cents,
                'old_price_cents' => $row->old_price_cents,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function describeProduct(object $row): array
    {
        return [
            'slug' => $row->slug,
            'title' => $row->title,
            'platform' => $row->platform,
            'region' => ['name' => $row->region, 'is_usable' => $row->is_usable],
            'cover' => ['title' => $row->game_title, 'color' => $row->cover_color, 'pattern' => $row->cover_pattern, 'motif' => $row->cover_motif],
        ];
    }

    private function inStock(Builder $query): Builder
    {
        return $query->whereExists(fn (Builder $keys) => $keys->selectRaw('1')->from('game_keys')
            ->whereColumn('game_keys.offer_id', 'offers.id')->where('game_keys.status', 'available'));
    }

    private function query(): Builder
    {
        return DB::table('offers')
            ->join('products', 'products.id', 'offers.product_id')
            ->join('games', 'games.id', 'products.game_id')
            ->join('platforms', 'platforms.id', 'products.platform_id')
            ->join('regions', 'regions.id', 'products.region_id')
            ->join('sellers', 'sellers.id', 'offers.seller_id')
            ->where('offers.is_active', true)->where('products.is_active', true)->where('sellers.is_active', true)
            ->select([
                'offers.id', 'offers.product_id', 'offers.price_cents', 'offers.old_price_cents',
                'products.slug', 'products.title', 'products.sold_count', 'products.game_id',
                'games.title as game_title', 'games.cover_color', 'games.cover_pattern', 'games.cover_motif', 'games.type', 'games.released_on',
                'platforms.name as platform', 'platforms.slug as platform_slug', 'regions.name as region', 'regions.slug as region_slug',
                'sellers.name as seller', 'sellers.rating as seller_rating', 'sellers.review_count as seller_review_count',
                'sellers.is_verified as seller_is_verified',
            ])
            ->selectRaw(
                'EXISTS (SELECT 1 FROM country_region WHERE country_region.region_id = regions.id AND country_code = ?) AS is_usable',
                [config('ameba.buyer_country')],
            );
    }
}
