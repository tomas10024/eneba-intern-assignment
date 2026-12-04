<?php

namespace Tests\Feature\Home;

use Database\Seeders\HomeSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Catalogue\CatalogueTestCase;

/** The home page blocks (decisions 47, 133 and 136) on the small known store. */
class HomeBlocksTest extends CatalogueTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::table('home_blocks')->insert(HomeSeeder::blocks());
        // Discounts: alpha-steam 50 %, alpha-gog 80 % (but only for the United States), beta-steam 25 %.
        DB::table('offers')->where('id', 3)->update(['old_price_cents' => 2000]);
        DB::table('offers')->where('id', 5)->update(['old_price_cents' => 4000]);
        DB::table('offers')->where('id', 6)->update(['old_price_cents' => 4000]);
    }

    public function test_the_layout_gives_order_titles_and_addresses_from_the_database(): void
    {
        DB::table('home_blocks')->where('block_type', 'deals')->update(['title' => 'Hot right now']);
        DB::table('home_blocks')->where('block_type', 'categories')->update(['is_active' => false]);

        $blocks = $this->getJson('/api/home/layout')->assertOk()->json('blocks');

        $this->assertSame(['banners', 'shortcuts', 'recently_viewed', 'recommended', 'bestsellers', 'deals', 'gift_cards'], array_column($blocks, 'type'));
        $this->assertSame(['type' => 'deals', 'title' => 'Hot right now', 'address' => '/home/deals', 'show_all' => '/store?sort=discount'], $blocks[5]);
        $this->assertSame('/home/gift-cards', $blocks[6]['address']);
        $this->assertNull($blocks[0]['show_all']);
    }

    public function test_every_address_of_the_layout_answers(): void
    {
        foreach ($this->getJson('/api/home/layout')->json('blocks') as $block) {
            $this->getJson('/api/'.ltrim($block['address'], '/'))->assertOk()->assertJsonStructure(['items']);
        }
    }

    public function test_a_switched_off_block_is_not_found(): void
    {
        DB::table('home_blocks')->where('block_type', 'deals')->update(['is_active' => false]);

        $this->getJson('/api/home/deals')->assertNotFound();
    }

    public function test_top_games_are_games_that_can_be_bought_one_product_per_game(): void
    {
        $this->getJson('/api/home/bestsellers')->assertOk()->assertJsonPath('items.*.slug', ['beta-steam', 'alpha-steam']);

        DB::table('home_blocks')->where('block_type', 'bestsellers')->update(['item_limit' => 1]);
        $this->getJson('/api/home/bestsellers')->assertJsonPath('items.*.slug', ['beta-steam']);
    }

    public function test_best_deals_have_the_biggest_discounts_for_the_buyers_country(): void
    {
        $this->getJson('/api/home/deals')->assertOk()->assertJsonPath('items.*.slug', ['alpha-steam', 'beta-steam']);
    }

    public function test_the_store_sorts_by_biggest_discount(): void
    {
        // Products without an old price come last, the most popular first.
        $this->getJson('/api/products?sort=discount')->assertOk()
            ->assertJsonPath('products.*.slug', ['alpha-gog', 'alpha-steam', 'beta-steam', 'card', 'gamma-steam']);
    }

    public function test_gift_cards(): void
    {
        $this->getJson('/api/home/gift-cards')->assertOk()->assertJsonPath('items.*.slug', ['card'])
            ->assertJsonPath('items.0.offer.price_cents', 2500);
    }

    public function test_categories_are_genres_with_their_product_counts(): void
    {
        $this->getJson('/api/home/categories')->assertOk()->assertExactJson(['items' => [
            ['slug' => 'rpg', 'name' => 'Role-playing', 'count' => 3, 'link' => '/store?genre=rpg'],
            ['slug' => 'action', 'name' => 'Action', 'count' => 2, 'link' => '/store?genre=action'],
        ]]);
    }

    public function test_shortcuts_are_product_types_then_platforms_with_the_most_products(): void
    {
        $this->getJson('/api/home/shortcuts')->assertOk()->assertExactJson(['items' => [
            ['key' => 'type:game', 'name' => 'Games', 'link' => '/store?type=game'],
            ['key' => 'type:dlc', 'name' => 'DLC', 'link' => '/store?type=dlc'],
            ['key' => 'type:gift_card', 'name' => 'Gift cards', 'link' => '/store?type=gift_card'],
            ['key' => 'platform:steam', 'name' => 'Steam', 'link' => '/store?platform=steam'],
            ['key' => 'platform:gog', 'name' => 'GOG', 'link' => '/store?platform=gog'],
        ]]);
    }

    public function test_banners_in_their_order_without_switched_off_ones(): void
    {
        DB::table('banners')->insert([
            ['title' => 'Second', 'subtitle' => null, 'link_url' => '/store?genre=action', 'cover_color' => '#112233', 'cover_pattern' => 'dots', 'sort_order' => 2, 'is_active' => true],
            ['title' => 'First', 'subtitle' => 'Sub', 'link_url' => '/store', 'cover_color' => '#445566', 'cover_pattern' => 'waves', 'sort_order' => 1, 'is_active' => true],
            ['title' => 'Hidden', 'subtitle' => null, 'link_url' => '/', 'cover_color' => '#445566', 'cover_pattern' => 'waves', 'sort_order' => 3, 'is_active' => false],
        ]);

        $this->getJson('/api/home/banners')->assertOk()->assertExactJson(['items' => [
            ['title' => 'First', 'subtitle' => 'Sub', 'link' => '/store', 'cover' => ['color' => '#445566', 'pattern' => 'waves']],
            ['title' => 'Second', 'subtitle' => null, 'link' => '/store?genre=action', 'cover' => ['color' => '#112233', 'pattern' => 'dots']],
        ]]);
    }
}
