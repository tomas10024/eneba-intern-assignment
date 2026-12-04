<?php

namespace App\Catalogue;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Reads offers. One can be bought if it, its product and its seller are active and it has a free key (rule C6). */
class Offers
{
    private const int PER_PAGE = 24;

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
     * The cheapest offer of every product, popular products first (rules C6 and C8).
     *
     * @return array{products: list<array<string, mixed>>, has_more: bool}
     */
    public function popularProducts(int $page): array
    {
        $cheapest = $this->inStock($this->query())
            ->distinct('offers.product_id')
            ->orderBy('offers.product_id')->orderBy('offers.price_cents')->orderBy('offers.id');

        $rows = DB::query()->fromSub($cheapest, 'cheapest')
            ->orderByDesc('sold_count')->orderBy('product_id')
            ->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE + 1)->get();

        return [
            'products' => $rows->take(self::PER_PAGE)->map(fn (object $row) => [
                ...$this->describeProduct($row),
                'offer' => [
                    'id' => $row->id,
                    'seller' => $row->seller,
                    'price_cents' => $row->price_cents,
                    'old_price_cents' => $row->old_price_cents,
                ],
            ])->values()->all(),
            'has_more' => $rows->count() > self::PER_PAGE,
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
            'cover' => ['title' => $row->game_title, 'color' => $row->cover_color, 'pattern' => $row->cover_pattern],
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
                'products.slug', 'products.title', 'products.sold_count',
                'games.title as game_title', 'games.cover_color', 'games.cover_pattern',
                'platforms.name as platform', 'regions.name as region', 'sellers.name as seller',
            ])
            ->selectRaw(
                'EXISTS (SELECT 1 FROM country_region WHERE country_region.region_id = regions.id AND country_code = ?) AS is_usable',
                [config('ameba.buyer_country')],
            );
    }
}
