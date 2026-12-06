<?php

namespace App\Catalogue;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Everything on a product page (decision 127). Hidden products are not found. */
class ProductPage
{
    private const int ALSO_VIEWED = 8;

    public function __construct(private Offers $offers) {}

    public function find(string $slug): ?object
    {
        return DB::table('products')
            ->join('games', 'games.id', 'products.game_id')
            ->join('platforms', 'platforms.id', 'products.platform_id')
            ->join('regions', 'regions.id', 'products.region_id')
            ->join('editions', 'editions.id', 'products.edition_id')
            ->where('products.slug', $slug)->where('products.is_active', true)
            ->select([
                'products.id', 'products.slug', 'products.title', 'products.game_id',
                'games.type', 'games.title as game_title', 'games.description', 'games.developer', 'games.publisher',
                'games.released_on', 'games.system_requirements', 'games.rating', 'games.rating_count',
                'games.cover_color', 'games.cover_pattern', 'games.cover_motif', 'editions.name as edition',
                'platforms.name as platform', 'platforms.slug as platform_slug', 'platforms.notice',
                'regions.id as region_id', 'regions.name as region', 'regions.slug as region_slug',
            ])
            // Text arrays as JSON, so PHP reads them without a parser of its own.
            ->selectRaw('array_to_json(games.languages) AS languages, array_to_json(platforms.works_on) AS works_on')
            ->selectRaw('array_to_json(platforms.activation_steps) AS activation_steps')
            ->first();
    }

    /** @return array<string, mixed> */
    public function details(object $product): array
    {
        $countries = DB::table('country_region')
            ->join('countries', 'countries.code', 'country_region.country_code')
            ->where('region_id', $product->region_id)
            ->orderBy('countries.name')
            ->pluck('countries.name', 'countries.code');

        return [
            'slug' => $product->slug,
            'title' => $product->title,
            'type' => $product->type,
            'edition' => $product->edition,
            'cover' => ['title' => $product->game_title, 'color' => $product->cover_color, 'pattern' => $product->cover_pattern, 'motif' => $product->cover_motif],
            'platform' => [
                'name' => $product->platform,
                'slug' => $product->platform_slug,
                'works_on' => json_decode($product->works_on),
                'activation_steps' => json_decode($product->activation_steps),
                'notice' => $product->notice,
            ],
            'region' => [
                'name' => $product->region,
                'slug' => $product->region_slug,
                'is_usable' => $countries->has(config('ameba.buyer_country')),
                'countries' => $countries->values()->all(),
            ],
            'genres' => DB::table('game_genre')->join('genres', 'genres.id', 'game_genre.genre_id')
                ->where('game_id', $product->game_id)->orderBy('genres.name')->get(['genres.name', 'genres.slug'])->all(),
            'description' => $product->description,
            'developer' => $product->developer,
            'publisher' => $product->publisher,
            'released_on' => $product->released_on,
            'languages' => json_decode($product->languages),
            'system_requirements' => $product->system_requirements === null ? null : json_decode($product->system_requirements, true),
            'rating' => $product->rating === null ? null : ['average' => (float) $product->rating, 'count' => $product->rating_count],
        ];
    }

    /**
     * The offers as on Eneba (decision 126): the cheapest one of a verified seller, then the best rated
     * seller, then all others from the cheapest. Without a verified seller the cheapest offer is featured.
     *
     * @return array{featured: ?array, top_rated: ?array, others: list<array>}
     */
    public function offers(object $product): array
    {
        $all = $this->offers->ofProduct($product->id);

        $featured = $all->firstWhere('seller_is_verified', true) ?? $all->first();
        $rest = $all->reject(fn (object $offer) => $offer === $featured);
        // Higher rating first, then more reviews, then the cheaper offer.
        $topRated = $rest->sort(fn (object $a, object $b) => [(float) $b->seller_rating, $b->seller_review_count, $a->price_cents, $a->id]
            <=> [(float) $a->seller_rating, $a->seller_review_count, $b->price_cents, $b->id])->first();

        return [
            'featured' => $featured === null ? null : $this->offer($featured),
            'top_rated' => $topRated === null ? null : $this->offer($topRated),
            'others' => $rest->reject(fn (object $offer) => $offer === $topRated)->map($this->offer(...))->values()->all(),
        ];
    }

    /**
     * "Gamers also viewed": popular products of other games that share a genre with this one.
     * Gift cards have no genre, so they get other gift cards. Real view history comes with the home page.
     *
     * @return list<array<string, mixed>>
     */
    public function alsoViewed(object $product): array
    {
        $products = $this->offers->cheapestPerProduct()->where('cheapest.game_id', '<>', $product->game_id);

        if ($product->type === 'gift_card') {
            $products->where('cheapest.type', 'gift_card');
        } else {
            $products->whereExists(fn (Builder $genres) => $genres->selectRaw('1')
                ->from('game_genre as theirs')
                ->join('game_genre as ours', 'ours.genre_id', 'theirs.genre_id')
                ->whereColumn('theirs.game_id', 'cheapest.game_id')
                ->where('ours.game_id', $product->game_id));
        }

        return $products->orderByDesc('cheapest.sold_count')->orderBy('cheapest.product_id')
            ->limit(self::ALSO_VIEWED)
            ->get()
            ->map($this->offers->card(...))->all();
    }

    private function offer(object $row): array
    {
        return [
            'id' => $row->id,
            'price_cents' => $row->price_cents,
            'old_price_cents' => $row->old_price_cents,
            'seller' => [
                'name' => $row->seller,
                'rating' => (float) $row->seller_rating,
                'review_count' => $row->seller_review_count,
                'is_verified' => $row->seller_is_verified,
            ],
        ];
    }
}
