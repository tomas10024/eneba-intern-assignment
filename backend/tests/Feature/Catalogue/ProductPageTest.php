<?php

namespace Tests\Feature\Catalogue;

use Illuminate\Support\Facades\DB;

/** The product page and its offers (decisions 126 and 127). */
class ProductPageTest extends CatalogueTestCase
{
    public function test_the_page_has_every_detail(): void
    {
        DB::table('platforms')->where('id', 1)->update(['works_on' => '{Windows}', 'activation_steps' => '{"Open Steam","Type in the key, \"quoted\""}', 'notice' => 'Steam only']);
        DB::table('games')->where('id', 1)->update(['publisher' => 'Alpha Games', 'languages' => '{English,"Spanish - Spain"}',
            'system_requirements' => json_encode(['minimum' => ['memory' => '8 GB RAM']]), 'rating' => 4.56, 'rating_count' => 12,
            'cover_motif' => 'sword', 'cover_pattern' => 'fantasy']);

        $this->getJson('/api/products/alpha-steam')->assertOk()
            ->assertJsonPath('title', 'Alpha Steam')
            ->assertJsonPath('cover', ['title' => 'Alpha', 'color' => '#112233', 'pattern' => 'fantasy', 'motif' => 'sword'])
            ->assertJsonPath('type', 'game')
            ->assertJsonPath('edition', 'Standard')
            ->assertJsonPath('platform', ['name' => 'Steam', 'slug' => 'steam', 'works_on' => ['Windows'],
                'activation_steps' => ['Open Steam', 'Type in the key, "quoted"'], 'notice' => 'Steam only'])
            ->assertJsonPath('region', ['name' => 'Europe', 'slug' => 'europe', 'is_usable' => true, 'countries' => ['Lithuania']])
            ->assertJsonPath('genres', [['name' => 'Role-playing', 'slug' => 'rpg']])
            ->assertJsonPath('publisher', 'Alpha Games')
            ->assertJsonPath('released_on', '2020-01-01')
            ->assertJsonPath('languages', ['English', 'Spanish - Spain'])
            ->assertJsonPath('system_requirements', ['minimum' => ['memory' => '8 GB RAM']])
            ->assertJsonPath('rating', ['average' => 4.56, 'count' => 12]);

        $this->getJson('/api/products/alpha-gog')->assertJsonPath('region.is_usable', false);
        $this->getJson('/api/products/beta-steam')->assertJsonPath('system_requirements', null)
            ->assertJsonPath('rating', null)->assertJsonPath('languages', [])->assertJsonPath('publisher', null);
    }

    public function test_hidden_and_unknown_products_are_not_found(): void
    {
        foreach (['beta-gog', 'nope'] as $slug) {
            $this->getJson("/api/products/{$slug}")->assertNotFound();
            $this->getJson("/api/products/{$slug}/offers")->assertNotFound();
        }
    }

    public function test_the_featured_offer_is_the_cheapest_of_a_verified_seller_then_the_best_rated_then_the_cheapest(): void
    {
        // Dan is verified and cheapest, but his shop is closed. Cara is the cheapest of the rest.
        $this->assertSame(['featured' => 'Anna', 'top_rated' => 'Bob', 'others' => ['Cara']], $this->offers('alpha-steam'));

        DB::table('sellers')->insert(['id' => 5, 'name' => 'Eve', 'slug' => 'eve', 'rating' => 8.0, 'review_count' => 1, 'is_verified' => true]);
        DB::table('offers')->insert(['id' => 11, 'product_id' => 1, 'seller_id' => 5, 'price_cents' => 1900]);
        DB::table('game_keys')->insert(['offer_id' => 11, 'encrypted_code' => 'x', 'code_hash' => 'hash11']);
        $this->assertSame(['featured' => 'Eve', 'top_rated' => 'Bob', 'others' => ['Cara', 'Anna']], $this->offers('alpha-steam'));
    }

    public function test_without_a_verified_seller_the_cheapest_offer_is_featured(): void
    {
        // Anna is verified, but her offer of gamma has no key.
        $this->assertSame(['featured' => 'Bob', 'top_rated' => null, 'others' => []], $this->offers('gamma-steam'));
    }

    public function test_equal_ratings_go_to_more_reviews_then_the_cheaper_offer(): void
    {
        DB::table('sellers')->where('name', 'Cara')->update(['rating' => 9.9, 'review_count' => 50]);
        $this->assertSame('Bob', $this->offers('alpha-steam')['top_rated']);

        DB::table('sellers')->where('name', 'Cara')->update(['review_count' => 100]);
        $this->assertSame(['featured' => 'Anna', 'top_rated' => 'Cara', 'others' => ['Bob']], $this->offers('alpha-steam'));
    }

    public function test_offers_show_price_and_seller(): void
    {
        $this->getJson('/api/products/alpha-steam/offers')->assertOk()->assertJsonPath('featured', [
            'id' => 1, 'price_cents' => 2000, 'old_price_cents' => null,
            'seller' => ['name' => 'Anna', 'rating' => 9.5, 'review_count' => 10, 'is_verified' => true],
        ]);
    }

    public function test_a_sold_out_product_still_opens(): void
    {
        DB::table('game_keys')->where('offer_id', 9)->delete();

        $this->getJson('/api/products/card')->assertOk();
        $this->assertSame(['featured' => null, 'top_rated' => null, 'others' => []], $this->offers('card'));
    }

    public function test_gamers_also_viewed_other_games_of_the_same_genre(): void
    {
        $alsoViewed = fn (string $slug) => array_column($this->getJson("/api/products/{$slug}")->json('also_viewed'), 'slug');

        $this->assertSame(['gamma-steam'], $alsoViewed('alpha-steam'));
        // Beta GOG is hidden, so only gamma is left.
        $this->assertSame(['gamma-steam'], $alsoViewed('beta-steam'));
        $this->assertSame(['beta-steam', 'alpha-steam', 'alpha-gog'], $alsoViewed('gamma-steam'));
        // Gift cards get other gift cards, and there is none.
        $this->assertSame([], $alsoViewed('card'));
    }

    /** @return array{featured: ?string, top_rated: ?string, others: list<string>} seller names */
    private function offers(string $slug): array
    {
        $offers = $this->getJson("/api/products/{$slug}/offers")->assertOk()->json();

        return [
            'featured' => $offers['featured']['seller']['name'] ?? null,
            'top_rated' => $offers['top_rated']['seller']['name'] ?? null,
            'others' => array_map(fn ($offer) => $offer['seller']['name'], $offers['others']),
        ];
    }
}
