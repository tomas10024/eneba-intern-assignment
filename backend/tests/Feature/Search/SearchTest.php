<?php

namespace Tests\Feature\Search;

use Illuminate\Support\Facades\DB;
use Tests\Feature\Catalogue\CatalogueTestCase;

/** Search in the store, suggestions while typing, the kept results and the limits (decisions 125, 128 to 132). */
class SearchTest extends CatalogueTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::table('products')->update(['search_text' => DB::raw("lower(title) || ' game'")]);
    }

    public function test_the_store_shows_only_found_products_best_first(): void
    {
        // Both are Alpha, so the more popular one comes first.
        $this->getJson('/api/products?q=alpha')->assertOk()
            ->assertJsonPath('products.*.slug', ['alpha-steam', 'alpha-gog'])->assertJsonPath('total', 2);

        $this->getJson('/api/products?q=Alpha+GOG')->assertOk()
            ->assertJsonPath('products.0.slug', 'alpha-gog');
    }

    public function test_hidden_products_and_products_without_keys_are_not_found(): void
    {
        $this->getJson('/api/products?q=beta')->assertOk()->assertJsonPath('products.*.slug', ['beta-steam']);

        DB::table('game_keys')->where('offer_id', 9)->delete();
        $this->getJson('/api/products?q=card')->assertOk()->assertJsonPath('total', 0);
    }

    public function test_another_sort_and_filters_work_with_a_search(): void
    {
        $this->getJson('/api/products?q=alpha&sort=price_asc')->assertOk()
            ->assertJsonPath('products.*.slug', ['alpha-gog', 'alpha-steam']);

        $this->getJson('/api/products?q=alpha&platform=gog')->assertOk()->assertJsonPath('products.*.slug', ['alpha-gog']);
    }

    public function test_relevance_without_a_text_is_popular(): void
    {
        $this->getJson('/api/products?sort=relevance')->assertOk()
            ->assertJsonPath('products.*.slug', ['beta-steam', 'card', 'alpha-steam', 'alpha-gog', 'gamma-steam']);
    }

    public function test_filter_counts_follow_the_search(): void
    {
        $platforms = collect($this->getJson('/api/filters?q=alpha')->assertOk()->json('groups'))
            ->firstWhere('key', 'platform')['options'];

        $this->assertEqualsCanonicalizing(
            [['value' => 'steam', 'name' => 'Steam', 'count' => 1], ['value' => 'gog', 'name' => 'GOG', 'count' => 1]],
            $platforms,
        );
    }

    public function test_nothing_found(): void
    {
        $this->getJson('/api/products?q=zzzz')->assertOk()->assertJsonPath('products', [])->assertJsonPath('total', 0);
        $this->getJson('/api/products?q=%21%21%21')->assertOk()->assertJsonPath('total', 0);
    }

    public function test_a_text_longer_than_100_letters_is_refused(): void
    {
        $this->getJson('/api/products?q='.str_repeat('a', 101))->assertUnprocessable();
        $this->getJson('/api/search/suggestions?q='.str_repeat('a', 101))->assertUnprocessable();
    }

    public function test_suggestions_give_titles_6_products_and_the_total(): void
    {
        DB::table('products')->where('id', 1)->update(['title' => 'Alpha Steam EUROPE']);

        $this->getJson('/api/search/suggestions?q=alp')->assertOk()->assertExactJson([
            'texts' => ['Alpha'],
            'products' => [
                $this->card('alpha-steam', 'Alpha Steam EUROPE', 'Steam', 'Europe', true, 'Alpha', 3, 'Cara', 1000),
                $this->card('alpha-gog', 'Alpha GOG', 'GOG', 'United States', false, 'Alpha', 5, 'Bob', 800),
            ],
            'total' => 2,
        ]);
    }

    public function test_suggestions_start_at_2_letters_and_allow_typos_from_3(): void
    {
        $this->getJson('/api/search/suggestions?q=a')->assertOk()->assertExactJson(['texts' => [], 'products' => [], 'total' => 0]);
        $this->getJson('/api/search/suggestions?q=al')->assertOk()->assertJsonPath('total', 2);
        $this->getJson('/api/search/suggestions?q=gamna')->assertOk()->assertJsonPath('texts', ['Gamma']);
    }

    public function test_found_products_are_kept_for_10_minutes_but_prices_are_live(): void
    {
        $this->getJson('/api/products?q=alpha')->assertJsonPath('total', 2);

        DB::table('products')->where('id', 2)->update(['search_text' => '']);
        DB::table('games')->where('id', 1)->update(['normalized_title' => 'renamed']);
        DB::table('offers')->where('id', 5)->update(['price_cents' => 700]);

        $this->getJson('/api/products?q=alpha')->assertJsonPath('total', 2)->assertJsonPath('products.1.offer.price_cents', 700);

        $this->travel(11)->minutes();
        $this->getJson('/api/products?q=alpha')->assertJsonPath('products.*.slug', ['alpha-steam']);
    }

    public function test_30_suggestions_in_10_seconds(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/search/suggestions?q=al')->assertOk();
        }
        $this->getJson('/api/search/suggestions?q=al')->assertTooManyRequests()
            ->assertJson(['message' => 'Too many searches. Please wait a few seconds and try again.']);

        // Full results are counted apart.
        $this->getJson('/api/products?q=al')->assertOk();

        $this->travel(11)->seconds();
        $this->getJson('/api/search/suggestions?q=al')->assertOk();
    }

    public function test_300_suggestions_in_10_minutes(): void
    {
        for ($i = 1; $i <= 300; $i++) {
            $this->getJson('/api/search/suggestions?q=a')->assertOk();
            if ($i % 30 === 0) {
                $this->travel(11)->seconds();
            }
        }
        $this->getJson('/api/search/suggestions?q=a')->assertTooManyRequests();

        $this->travel(10)->minutes();
        $this->getJson('/api/search/suggestions?q=a')->assertOk();
    }

    public function test_the_store_is_counted_only_with_a_search_text(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->getJson('/api/products?q=alpha')->assertOk();
            $this->getJson('/api/filters?q=alpha')->assertOk();
        }
        $this->getJson('/api/products?q=alpha')->assertTooManyRequests();
        $this->getJson('/api/filters?q=beta')->assertTooManyRequests();

        $this->getJson('/api/products')->assertOk();
        $this->getJson('/api/filters?platform=steam')->assertOk();
    }

    public function test_another_address_has_its_own_limit(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/search/suggestions?q=al')->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->getJson('/api/search/suggestions?q=al')->assertOk();
    }

    private function card(string $slug, string $title, string $platform, string $region, bool $usable, string $game, int $offer, string $seller, int $price): array
    {
        return [
            'slug' => $slug,
            'title' => $title,
            'platform' => $platform,
            'region' => ['name' => $region, 'is_usable' => $usable],
            'cover' => ['title' => $game, 'color' => '#112233', 'pattern' => 'dots', 'motif' => null],
            'offer' => ['id' => $offer, 'seller' => $seller, 'price_cents' => $price, 'old_price_cents' => null],
        ];
    }
}
