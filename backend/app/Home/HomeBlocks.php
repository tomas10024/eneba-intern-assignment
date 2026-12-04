<?php

namespace App\Home;

use App\Catalogue\Offers;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The home page (decisions 47 and 133). The layout says which blocks there are, in which order, with their
 * titles and addresses. Each block has its own address and reads its item limit from its row.
 */
class HomeBlocks
{
    private const string DISCOUNT = '(cheapest.old_price_cents - cheapest.price_cents)::numeric / cheapest.old_price_cents';

    private const array TYPE_NAMES = ['game' => 'Games', 'dlc' => 'DLC', 'gift_card' => 'Gift cards'];

    public function __construct(private Offers $offers) {}

    /** @return list<array{type: string, title: string, address: string, show_all: string|null}> */
    public function layout(): array
    {
        return DB::table('home_blocks')->where('is_active', true)->orderBy('sort_order')
            ->get(['block_type', 'title', 'link_url'])
            ->map(fn (object $block) => [
                'type' => $block->block_type,
                'title' => $block->title,
                'address' => '/home/'.str_replace('_', '-', $block->block_type),
                'show_all' => $block->link_url,
            ])->all();
    }

    /** The most items of an active block, or null when the block is switched off. */
    public function limit(string $type): ?int
    {
        return DB::table('home_blocks')->where('block_type', $type)->where('is_active', true)->value('item_limit');
    }

    public function banners(int $limit): array
    {
        return DB::table('banners')->where('is_active', true)->orderBy('sort_order')->limit($limit)
            ->get(['title', 'subtitle', 'link_url', 'cover_color', 'cover_pattern'])
            ->map(fn (object $banner) => [
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'link' => $banner->link_url,
                'cover' => ['color' => $banner->cover_color, 'pattern' => $banner->cover_pattern],
            ])->all();
    }

    /** Product types, then platforms with the most products. Only those with products that can be bought. */
    public function shortcuts(int $limit): array
    {
        $types = $this->offers->cheapestPerProduct()->groupBy('cheapest.type')->pluck('cheapest.type')->all();
        $platforms = $this->offers->cheapestPerProduct()->groupBy('cheapest.platform_slug', 'cheapest.platform')
            ->orderByRaw('count(*) DESC')->orderBy('cheapest.platform')
            ->get(['cheapest.platform_slug as slug', 'cheapest.platform as name']);

        $shortcuts = [];
        foreach (self::TYPE_NAMES as $type => $name) {
            if (in_array($type, $types, true)) {
                $shortcuts[] = ['key' => "type:{$type}", 'name' => $name, 'link' => "/store?type={$type}"];
            }
        }
        foreach ($platforms as $platform) {
            $shortcuts[] = ['key' => "platform:{$platform->slug}", 'name' => $platform->name, 'link' => "/store?platform={$platform->slug}"];
        }

        return array_slice($shortcuts, 0, $limit);
    }

    /** "Top games": the most sold games. */
    public function bestsellers(int $limit, array $exceptGames = []): array
    {
        return $this->cards($this->popularPerGame($this->buyable()->where('cheapest.type', 'game')
            ->whereNotIn('cheapest.game_id', $exceptGames)), $limit);
    }

    public function giftCards(int $limit): array
    {
        return $this->cards($this->popularPerGame($this->buyable()->where('cheapest.type', 'gift_card')), $limit);
    }

    /**
     * The biggest discounts, one product per game (rule C5: a deal needs an old price). Only keys that work
     * in the buyer's country: the deepest discounts are often for other regions.
     */
    public function deals(int $limit): array
    {
        $best = $this->buyable()->whereNotNull('cheapest.old_price_cents')->where('cheapest.is_usable', true)
            ->distinct('cheapest.game_id')->orderBy('cheapest.game_id')
            ->orderByRaw(self::DISCOUNT.' DESC')->orderByDesc('cheapest.sold_count');

        return DB::query()->fromSub($best, 'cheapest')
            ->orderByRaw(self::DISCOUNT.' DESC')->orderByDesc('cheapest.sold_count')->orderBy('cheapest.product_id')
            ->limit($limit)->get()->map($this->offers->card(...))->all();
    }

    /** Genres with their number of products that can be bought, the biggest first. */
    public function categories(int $limit): array
    {
        return $this->buyable()
            ->join('game_genre', 'game_genre.game_id', 'cheapest.game_id')
            ->join('genres', 'genres.id', 'game_genre.genre_id')
            ->groupBy('genres.slug', 'genres.name')
            ->orderByRaw('count(*) DESC')->orderBy('genres.name')->limit($limit)
            ->get(['genres.slug', 'genres.name', DB::raw('count(*) AS count')])
            ->map(fn (object $genre) => [
                'slug' => $genre->slug, 'name' => $genre->name, 'count' => (int) $genre->count, 'link' => "/store?genre={$genre->slug}",
            ])->all();
    }

    /** Newest view first. Products that cannot be bought now are left out. */
    public function recentlyViewed(Visitor $visitor, int $limit): array
    {
        if (! $visitor->isKnown()) {
            return [];
        }

        return $visitor->ownViews($this->buyable()->join('product_views', 'product_views.product_id', 'cheapest.product_id'))
            ->select('cheapest.*')->orderByDesc('product_views.viewed_at')->orderByDesc('product_views.id')
            ->limit($limit)->get()->map($this->offers->card(...))->all();
    }

    /**
     * Games sharing the most genres with the last 10 viewed games, then bestsellers to fill the row (decision 51).
     * Viewed games are left out.
     */
    public function recommended(Visitor $visitor, int $limit): array
    {
        $viewed = $visitor->isKnown()
            ? $visitor->ownViews(DB::table('product_views'))->join('products', 'products.id', 'product_views.product_id')
                ->orderByDesc('product_views.viewed_at')->limit(10)->pluck('products.game_id')->unique()->values()->all()
            : [];

        $scores = DB::table('game_genre AS candidate')
            ->join('game_genre AS seen', 'seen.genre_id', 'candidate.genre_id')
            ->whereIn('seen.game_id', $viewed)->whereNotIn('candidate.game_id', $viewed)
            ->groupBy('candidate.game_id')->selectRaw('candidate.game_id, count(*) AS score')
            ->pluck('score', 'game_id');

        $liked = $this->popularPerGame($this->buyable()->whereIn('cheapest.game_id', $scores->keys()->all()))->get()
            ->sortBy([fn ($a, $b) => $scores[$b->game_id] <=> $scores[$a->game_id], fn ($a, $b) => $b->sold_count <=> $a->sold_count])
            ->take($limit)->map($this->offers->card(...))->values()->all();

        $fill = $limit - count($liked);

        return $fill > 0 ? [...$liked, ...$this->bestsellers($fill, [...$viewed, ...$scores->keys()->all()])] : $liked;
    }

    private function buyable(): Builder
    {
        return $this->offers->cheapestPerProduct();
    }

    /** The most sold product of each game, so one game does not fill the row. */
    private function popularPerGame(Builder $products): Builder
    {
        $best = $products->distinct('cheapest.game_id')->orderBy('cheapest.game_id')
            ->orderByDesc('cheapest.sold_count')->orderBy('cheapest.product_id');

        return DB::query()->fromSub($best, 'cheapest');
    }

    private function cards(Builder $products, int $limit): array
    {
        return $products->orderByDesc('cheapest.sold_count')->orderBy('cheapest.product_id')->limit($limit)
            ->get()->map($this->offers->card(...))->all();
    }
}
