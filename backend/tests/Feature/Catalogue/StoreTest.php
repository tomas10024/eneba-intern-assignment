<?php

namespace Tests\Feature\Catalogue;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;

/** The store page: filters, counts, sorting and pages (decisions 115 to 122). */
class StoreTest extends CatalogueTestCase
{
    public function test_the_store_shows_every_product_that_can_be_bought_with_its_cheapest_offer(): void
    {
        $response = $this->store()->assertOk()->assertJsonPath('total', 5)->assertJsonPath('page', 1)->assertJsonPath('last_page', 1);

        $this->assertSame(['beta-steam', 'card', 'alpha-steam', 'alpha-gog', 'gamma-steam'], $this->slugs($response));
        $this->assertSame([3000, 2500, 1000, 800, 1300], array_column(array_column($response->json('products'), 'offer'), 'price_cents'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function filters(): array
    {
        return [
            'one platform' => ['platform=gog', ['alpha-gog']],
            'two platforms are joined with or' => ['platform=steam&platform=gog', ['beta-steam', 'card', 'alpha-steam', 'alpha-gog', 'gamma-steam']],
            'a genre' => ['genre=rpg', ['alpha-steam', 'alpha-gog', 'gamma-steam']],
            'two genres' => ['genre=rpg&genre=action', ['beta-steam', 'alpha-steam', 'alpha-gog', 'gamma-steam']],
            'a type' => ['type=dlc', ['gamma-steam']],
            'groups are joined with and' => ['region=europe&type=game', ['beta-steam', 'alpha-steam']],
            'price from and to, in euros' => ['price_from=10&price_to=20', ['alpha-steam', 'gamma-steam']],
            'cents' => ['price_from=8.01', ['beta-steam', 'card', 'alpha-steam', 'gamma-steam']],
            'an unknown option finds nothing' => ['platform=nope', []],
            'from above to' => ['price_from=20&price_to=10', []],
        ];
    }

    #[DataProvider('filters')]
    public function test_filters(string $query, array $slugs): void
    {
        $this->assertSame($slugs, $this->slugs($this->store($query)->assertOk()));
    }

    public function test_each_group_is_counted_without_its_own_choice(): void
    {
        $counts = $this->counts('platform=gog');
        $this->assertSame(['steam' => 4, 'gog' => 1], $counts['platform']);
        $this->assertSame(['us' => 1, 'europe' => 0], $counts['region']);
        $this->assertSame(['rpg' => 1, 'action' => 0], $counts['genre']);
        $this->assertSame(['game' => 1, 'dlc' => 0, 'gift_card' => 0], $counts['type']);

        $counts = $this->counts('genre=rpg&price_to=12');
        $this->assertSame(['rpg' => 2, 'action' => 0], $counts['genre']);
        $this->assertSame(['gog' => 1, 'steam' => 1], $counts['platform']);
    }

    public function test_options_have_names_and_the_most_products_come_first(): void
    {
        $platforms = $this->getJson('/api/filters')->assertOk()->json('groups.1');

        $this->assertSame('Platforms', $platforms['title']);
        $this->assertSame(['value' => 'steam', 'name' => 'Steam', 'count' => 4], $platforms['options'][0]);
        $this->assertSame(['Product type', 'Platforms', 'Genres', 'Regions'], array_column($this->getJson('/api/filters')->json('groups'), 'title'));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function sorts(): array
    {
        return [
            'most popular' => ['popular', ['beta-steam', 'card', 'alpha-steam', 'alpha-gog', 'gamma-steam']],
            'price low to high' => ['price_asc', ['alpha-gog', 'alpha-steam', 'gamma-steam', 'card', 'beta-steam']],
            'price high to low' => ['price_desc', ['beta-steam', 'card', 'gamma-steam', 'alpha-steam', 'alpha-gog']],
            'newest release' => ['newest', ['beta-steam', 'gamma-steam', 'alpha-steam', 'alpha-gog', 'card']],
            'oldest release' => ['oldest', ['card', 'alpha-steam', 'alpha-gog', 'gamma-steam', 'beta-steam']],
            'name a to z' => ['name_asc', ['alpha-gog', 'alpha-steam', 'beta-steam', 'card', 'gamma-steam']],
            'name z to a' => ['name_desc', ['gamma-steam', 'card', 'beta-steam', 'alpha-steam', 'alpha-gog']],
        ];
    }

    #[DataProvider('sorts')]
    public function test_sorting(string $sort, array $slugs): void
    {
        $this->assertSame($slugs, $this->slugs($this->store("sort={$sort}")->assertOk()));
    }

    public function test_pages_hold_24_products_and_never_repeat_one(): void
    {
        foreach (range(100, 124) as $id) {
            DB::table('games')->insert(['id' => $id, 'type' => 'game', 'title' => 'Extra', 'normalized_title' => 'extra', 'slug' => "extra-{$id}",
                'description' => '', 'cover_color' => '#112233', 'cover_pattern' => 'dots', 'released_on' => '2020-01-01']);
            DB::table('products')->insert(['id' => $id, 'game_id' => $id, 'edition_id' => 1, 'platform_id' => 1, 'region_id' => 1,
                'slug' => "extra-{$id}", 'title' => 'Extra', 'search_text' => '', 'sold_count' => 7]);
            DB::table('game_keys')->insert(['offer_id' => DB::table('offers')->insertGetId(['id' => $id, 'product_id' => $id, 'seller_id' => 3, 'price_cents' => 900]),
                'encrypted_code' => 'x', 'code_hash' => "extra-{$id}"]);
        }

        $first = $this->store('sort=price_asc')->assertJsonPath('total', 30)->assertJsonPath('last_page', 2);
        $second = $this->store('sort=price_asc&page=2')->assertJsonPath('page', 2);

        $this->assertCount(24, $first->json('products'));
        $this->assertCount(6, $second->json('products'));
        $this->assertSame([], array_intersect($this->slugs($first), $this->slugs($second)));
        $this->store('page=3')->assertOk()->assertJsonPath('products', [])->assertJsonPath('total', 30);
    }

    /** @return array<string, array{string}> */
    public static function wrongAddresses(): array
    {
        return [
            'unknown sort' => ['sort=cheap'],
            'unknown type' => ['type=software'],
            'price is not a number' => ['price_from=ten'],
            'more than cents' => ['price_to=1.005'],
            'negative price' => ['price_from=-1'],
            'page 0' => ['page=0'],
            'page is not a number' => ['page=x'],
        ];
    }

    #[DataProvider('wrongAddresses')]
    public function test_a_wrong_address_is_refused(string $query): void
    {
        $this->store($query)->assertUnprocessable();
        $this->getJson("/api/filters?{$query}")->assertUnprocessable();
    }

    public function test_it_starts_no_session(): void
    {
        config(['session.driver' => 'database']);

        $this->store()->assertOk()->assertCookieMissing(config('session.cookie'));
        $this->getJson('/api/filters')->assertOk()->assertCookieMissing(config('session.cookie'));
        $this->assertSame(0, DB::table('sessions')->count());
    }

    private function store(string $query = ''): TestResponse
    {
        return $this->getJson("/api/products?{$query}");
    }

    /** @return list<string> */
    private function slugs(TestResponse $response): array
    {
        return array_column($response->json('products'), 'slug');
    }

    /** @return array<string, array<string, int>> counts by group and option, in the order they are shown */
    private function counts(string $query): array
    {
        $groups = $this->getJson("/api/filters?{$query}")->assertOk()->json('groups');

        return array_combine(
            array_column($groups, 'key'),
            array_map(fn ($group) => array_column($group['options'], 'count', 'value'), $groups),
        );
    }
}
