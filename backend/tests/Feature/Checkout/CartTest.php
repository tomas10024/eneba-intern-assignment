<?php

namespace Tests\Feature\Checkout;

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

class CartTest extends CheckoutTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The cart is checked for guests too.
        $this->app['auth']->guard('web')->logout();
        $this->flushHeaders();
    }

    public function test_it_shows_prices_stock_and_regions(): void
    {
        $this->addKeys(1, 9);
        $this->addKeys(3, 1);

        $this->check([1 => 2, 3 => 1])->assertJson([
            'total_cents' => 2500,
            'can_be_bought' => true,
            'lines' => [
                ['offer_id' => 1, 'status' => 'ok', 'available' => 5, 'price_cents' => 1000, 'seller' => 'Anna', 'next_offer' => null,
                    'product' => ['slug' => 'game', 'platform' => 'Steam', 'region' => ['name' => 'Europe', 'is_usable' => true]]],
                ['offer_id' => 3, 'product' => ['region' => ['is_usable' => false]]],
            ],
        ]);
    }

    public function test_it_suggests_the_next_offer(): void
    {
        $this->addKeys(1, 1);
        $this->addKeys(2, 1);

        $this->check([1 => 2])->assertJson(['can_be_bought' => false, 'total_cents' => 0, 'lines' => [
            ['status' => 'not_enough', 'available' => 1, 'next_offer' => ['offer_id' => 2, 'price_cents' => 1200, 'seller' => 'Bob']],
        ]]);

        DB::table('offers')->where('id', 1)->update(['is_active' => false]);
        $this->check([1 => 1])->assertJson(['lines' => [['status' => 'sold_out', 'product' => null, 'next_offer' => ['offer_id' => 2]]]]);

        DB::table('sellers')->where('id', 2)->update(['is_active' => false]);
        $this->check([1 => 1])->assertJson(['lines' => [['status' => 'sold_out', 'next_offer' => null]]]);
    }

    public function test_an_unknown_offer_is_sold_out(): void
    {
        $this->check([PHP_INT_MAX => 1])->assertOk()->assertJson(['lines' => [['status' => 'sold_out', 'next_offer' => null]]]);
    }

    public function test_more_than_ten_keys_cannot_be_bought(): void
    {
        foreach ([1, 2, 3] as $offer) {
            $this->addKeys($offer, 5);
        }

        $this->check([1 => 5, 2 => 5])->assertJsonPath('can_be_bought', true);
        $this->check([1 => 5, 2 => 5, 3 => 1])->assertJsonPath('can_be_bought', false);
    }

    public function test_the_store_shows_the_cheapest_offer_that_can_be_bought(): void
    {
        $this->addKeys(2, 1);
        $this->addKeys(3, 1);
        DB::table('products')->where('id', 2)->update(['sold_count' => 5]);

        $products = $this->getJson('/api/products')->assertOk()->assertJsonPath('has_more', false)->json('products');
        $this->assertSame(['other' => 3, 'game' => 2], array_combine(array_column($products, 'slug'), array_map(fn ($product) => $product['offer']['id'], $products)));

        $this->addKeys(1, 1);
        $this->assertSame(1, $this->getJson('/api/products')->json('products.1.offer.id'));
        $this->getJson('/api/products?page=2')->assertJsonPath('products', []);
        $this->getJson('/api/products?page=x')->assertUnprocessable();
    }

    public function test_it_starts_no_session_and_changes_nothing(): void
    {
        config(['session.driver' => 'database']);
        $this->addKeys(1, 1);

        $this->check([1 => 1])->assertOk()->assertCookieMissing(config('session.cookie'));
        $this->assertSame(0, DB::table('sessions')->count());
        $this->assertKeys(['available' => 1]);
    }

    public function test_the_limit_per_address(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->check([1 => 1])->assertOk();
        }
        $this->check([1 => 1])->assertTooManyRequests();
    }

    private function check(array $cart): TestResponse
    {
        return $this->postJson('/api/cart/validate', [
            'items' => array_map(fn (int $offer) => ['offer_id' => $offer, 'quantity' => $cart[$offer]], array_keys($cart)),
        ]);
    }
}
