<?php

namespace App\Catalogue;

use App\Search\ProductSearch;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** The store page: products with their cheapest offer, filtered, counted, sorted and in pages. */
class Store
{
    public const int PER_PAGE = 24;

    private const array TYPE_NAMES = ['game' => 'Game', 'dlc' => 'DLC', 'gift_card' => 'Gift card'];

    /** @var array<string, string> found product IDs by search text, as a Postgres array */
    private array $found = [];

    public function __construct(private Offers $offers, private ProductSearch $search) {}

    /** @return array{products: list<array<string, mixed>>, total: int, page: int, last_page: int} */
    public function page(StoreQuery $query): array
    {
        $products = $this->filtered($query);
        $total = (clone $products)->count();

        $rows = $this->sorted($products, $query)
            ->offset(($query->page - 1) * self::PER_PAGE)->limit(self::PER_PAGE)
            ->get();

        return [
            'products' => $rows->map($this->offers->card(...))->values()->all(),
            'total' => $total,
            'page' => $query->page,
            'last_page' => max(1, (int) ceil($total / self::PER_PAGE)),
        ];
    }

    /**
     * Every option of every group with its number of products. Each group is counted with all filters
     * except its own, so a count says what one more click would add (decision 116).
     *
     * @return list<array{key: string, title: string, options: list<array{value: string, name: string, count: int}>}>
     */
    public function filters(StoreQuery $query): array
    {
        $count = fn (string $group, string $column, ?callable $join = null) => tap(
            $this->filtered($query, except: $group),
            fn (Builder $products) => $join && $join($products),
        )->groupBy($column)->select("{$column} as value")->selectRaw('count(*) as count')->pluck('count', 'value');

        $genres = $count('genre', 'genres.slug', fn (Builder $products) => $products
            ->join('game_genre', 'game_genre.game_id', 'cheapest.game_id')
            ->join('genres', 'genres.id', 'game_genre.genre_id'));

        // Eneba's order and names.
        return [
            $this->group('type', 'Product type', self::TYPE_NAMES, $count('type', 'cheapest.type')),
            $this->group('platform', 'Platforms', DB::table('platforms')->pluck('name', 'slug')->all(), $count('platform', 'cheapest.platform_slug')),
            $this->group('genre', 'Genres', DB::table('genres')->pluck('name', 'slug')->all(), $genres),
            $this->group('region', 'Regions', DB::table('regions')->pluck('name', 'slug')->all(), $count('region', 'cheapest.region_slug')),
        ];
    }

    /** Products that can be bought and match the visitor's choices, except one group if asked. */
    public function filtered(StoreQuery $query, ?string $except = null): Builder
    {
        $products = $this->offers->cheapestPerProduct();

        // The search text is not a filter group: the counts of every group follow it.
        if ($query->text !== '') {
            $products->whereRaw('cheapest.product_id = any(?::bigint[])', [$this->found($query->text)]);
        }

        foreach (['platform' => 'platform_slug', 'region' => 'region_slug', 'type' => 'type'] as $group => $column) {
            if ($group !== $except && $query->chosenIn($group) !== []) {
                $products->whereIn("cheapest.{$column}", $query->chosenIn($group));
            }
        }

        if ($except !== 'genre' && $query->chosenIn('genre') !== []) {
            $products->whereExists(fn (Builder $genres) => $genres->selectRaw('1')->from('game_genre')
                ->join('genres', 'genres.id', 'game_genre.genre_id')
                ->whereColumn('game_genre.game_id', 'cheapest.game_id')
                ->whereIn('genres.slug', $query->chosenIn('genre')));
        }

        // The price filter has no counts, so it applies to every group.
        if ($query->priceFromCents !== null) {
            $products->where('cheapest.price_cents', '>=', $query->priceFromCents);
        }
        if ($query->priceToCents !== null) {
            $products->where('cheapest.price_cents', '<=', $query->priceToCents);
        }

        return $products;
    }

    public function sorted(Builder $products, StoreQuery $query): Builder
    {
        if ($query->sort === 'relevance') {
            return $products->orderByRaw('array_position(?::bigint[], cheapest.product_id)', [$this->found($query->text)]);
        }

        // "Biggest discount" (decision 136). Products without an old price come last, the most popular first.
        if ($query->sort === 'discount') {
            return $products->orderByRaw('(cheapest.old_price_cents - cheapest.price_cents)::numeric / cheapest.old_price_cents DESC NULLS LAST')
                ->orderByDesc('cheapest.sold_count')->orderBy('cheapest.product_id');
        }

        [$column, $direction] = match ($query->sort) {
            'price_asc' => ['price_cents', 'asc'],
            'price_desc' => ['price_cents', 'desc'],
            'newest' => ['released_on', 'desc'],
            'oldest' => ['released_on', 'asc'],
            'name_asc' => ['title', 'asc'],
            'name_desc' => ['title', 'desc'],
            default => ['sold_count', 'desc'],
        };

        // The product ID keeps the order the same between pages when the first column is equal.
        return $products->orderBy("cheapest.{$column}", $direction)->orderBy('cheapest.product_id');
    }

    /** IDs of the products found for a text, best first, as a Postgres array like `{4,1,9}`. */
    private function found(string $text): string
    {
        return $this->found[$text] ??= ProductSearch::idArray($this->search->matches($this->search->normalize($text)));
    }

    /** @param array<string, string> $names name by option */
    private function group(string $key, string $title, array $names, iterable $counts): array
    {
        $counts = collect($counts);
        $options = [];

        foreach ($names as $value => $name) {
            $options[] = ['value' => $value, 'name' => $name, 'count' => (int) $counts->get($value, 0)];
        }

        // The most products first, like Eneba.
        usort($options, fn ($a, $b) => [$b['count'], $a['name']] <=> [$a['count'], $b['name']]);

        return ['key' => $key, 'title' => $title, 'options' => $options];
    }
}
