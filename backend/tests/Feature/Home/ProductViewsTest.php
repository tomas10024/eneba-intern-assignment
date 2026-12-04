<?php

namespace Tests\Feature\Home;

use App\Home\ProductViews;
use App\Models\User;
use Database\Seeders\HomeSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Catalogue\CatalogueTestCase;

/** Recently viewed and recommended, for guests and signed-in users (decisions 51 and 134). */
class ProductViewsTest extends CatalogueTestCase
{
    private const string GUEST = '0b6f2c0e-6a55-4bd4-8d1f-4c3a0e3f9a01';

    private const string OTHER_GUEST = '7d0c6a3e-1f6b-4c42-9e0a-2b8d5f1c4e02';

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('home_blocks')->insert(HomeSeeder::blocks());
    }

    public function test_a_guest_sees_their_views_newest_first(): void
    {
        $this->viewProduct('alpha-steam')->assertNoContent();
        $this->travel(1)->seconds();
        $this->viewProduct('beta-steam');

        $this->recentlyViewed()->assertOk()->assertJsonPath('items.*.slug', ['beta-steam', 'alpha-steam'])
            ->assertHeader('Cache-Control', 'no-store, private')->assertCookieMissing(config('session.cookie'));
        $this->assertSame(0, DB::table('sessions')->count());

        // Viewing again moves it to the front, it is not added twice.
        $this->travel(1)->seconds();
        $this->viewProduct('alpha-steam');
        $this->recentlyViewed()->assertJsonPath('items.*.slug', ['alpha-steam', 'beta-steam']);
        $this->assertSame(2, DB::table('product_views')->count());
    }

    public function test_another_guest_does_not_see_them(): void
    {
        $this->viewProduct('alpha-steam');

        $this->recentlyViewed(self::OTHER_GUEST)->assertJsonPath('items', []);
        $this->getJson('/api/home/recently-viewed')->assertJsonPath('items', []);
        $this->recentlyViewed('not-an-id')->assertJsonPath('items', []);
    }

    public function test_without_a_guest_id_nothing_is_kept(): void
    {
        $this->postJson('/api/products/alpha-steam/views')->assertNoContent();
        $this->viewProduct('alpha-steam', 'not-an-id')->assertNoContent();

        $this->assertSame(0, DB::table('product_views')->count());
    }

    public function test_a_hidden_or_unknown_product_is_not_found(): void
    {
        $this->viewProduct('beta-gog')->assertNotFound();
        $this->viewProduct('nope')->assertNotFound();
    }

    public function test_products_that_cannot_be_bought_are_left_out(): void
    {
        $this->viewProduct('alpha-steam');
        $this->viewProduct('card');
        DB::table('game_keys')->where('offer_id', 9)->delete();

        $this->recentlyViewed()->assertJsonPath('items.*.slug', ['alpha-steam']);
    }

    public function test_only_the_newest_views_are_kept(): void
    {
        // 20 more products, each viewed earlier than the one before.
        DB::unprepared(<<<'SQL'
            INSERT INTO games (id, type, title, normalized_title, slug, description, cover_color, cover_pattern, released_on)
                SELECT 100 + n, 'game', 'G' || n, 'g' || n, 'g' || n, '', '#112233', 'dots', '2020-01-01' FROM generate_series(1, 20) n;
            INSERT INTO products (id, game_id, edition_id, platform_id, region_id, slug, title, search_text)
                SELECT 100 + n, 100 + n, 1, 1, 1, 'g' || n, 'G' || n, '' FROM generate_series(1, 20) n;
            SQL);
        foreach (range(1, 20) as $n) {
            DB::table('product_views')->insert(['product_id' => 100 + $n, 'guest_id' => self::GUEST, 'viewed_at' => now()->subMinutes($n)]);
        }

        $this->viewProduct('alpha-steam');

        $this->assertSame(ProductViews::KEPT, DB::table('product_views')->count());
        $this->assertFalse(DB::table('product_views')->where('product_id', 120)->exists());
    }

    public function test_a_signed_in_user_keeps_views_on_the_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $this->viewProduct('alpha-steam');
        $this->assertSame(['user_id' => $user->id, 'guest_id' => null], (array) DB::table('product_views')->first(['user_id', 'guest_id']));
        $this->recentlyViewed(self::OTHER_GUEST)->assertJsonPath('items.*.slug', ['alpha-steam']);
    }

    public function test_signing_in_moves_the_guests_views_and_keeps_the_newer_time(): void
    {
        $user = User::factory()->create(['password' => 'amoeba river 42']);
        DB::table('product_views')->insert([
            ['product_id' => 1, 'user_id' => $user->id, 'guest_id' => null, 'viewed_at' => now()->subDay()],
            ['product_id' => 3, 'user_id' => $user->id, 'guest_id' => null, 'viewed_at' => now()->subMinute()],
        ]);
        DB::table('product_views')->insert([
            ['product_id' => 1, 'user_id' => null, 'guest_id' => self::GUEST, 'viewed_at' => now()],
            ['product_id' => 3, 'user_id' => null, 'guest_id' => self::GUEST, 'viewed_at' => now()->subYear()],
            ['product_id' => 5, 'user_id' => null, 'guest_id' => self::GUEST, 'viewed_at' => now()->subHour()],
        ]);

        $response = $this->withHeaders(['Referer' => 'http://localhost:5173/', 'X-Guest-Id' => self::GUEST])
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'amoeba river 42'])->assertOk();

        $this->assertSame(0, DB::table('product_views')->whereNotNull('guest_id')->count());
        $this->assertSame([1, 3, 5], DB::table('product_views')->where('user_id', $user->id)
            ->orderByDesc('viewed_at')->pluck('product_id')->all());

        // A later visit with only the session cookie knows the user. JSON test requests send cookies only when asked.
        $this->app['auth']->forgetGuards();
        $this->app['session.store']->flush();
        $this->flushHeaders();
        $this->withHeader('Referer', 'http://localhost:5173/')->withCredentials()
            ->withCookie(config('session.cookie'), $response->getCookie(config('session.cookie'))->getValue())
            ->getJson('/api/home/recently-viewed')->assertJsonPath('items.*.slug', ['alpha-steam', 'beta-steam', 'card']);
    }

    public function test_registering_moves_the_guests_views_too(): void
    {
        $this->viewProduct('alpha-steam');

        $this->withHeaders(['Referer' => 'http://localhost:5173/', 'X-Guest-Id' => self::GUEST])->postJson('/api/register', [
            'email' => 'new@example.com', 'password' => 'amoeba river 42', 'password_confirmation' => 'amoeba river 42',
        ])->assertCreated();

        $this->assertSame([User::sole()->id], DB::table('product_views')->pluck('user_id')->all());
    }

    public function test_recommended_without_views_is_top_games(): void
    {
        $this->recommended()->assertOk()->assertJsonPath('items.*.slug', ['beta-steam', 'alpha-steam'])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_recommended_shares_genres_with_viewed_games_then_fills_with_top_games(): void
    {
        // Alpha is a role-playing game. Gamma shares that genre, Beta does not.
        $this->viewProduct('alpha-gog');

        $this->recommended()->assertJsonPath('items.*.slug', ['gamma-steam', 'beta-steam']);
    }

    public function test_views_are_limited_per_address(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->viewProduct('alpha-steam')->assertNoContent();
        }
        $this->viewProduct('alpha-steam')->assertTooManyRequests();
    }

    private function viewProduct(string $slug, string $guest = self::GUEST): TestResponse
    {
        return $this->withHeader('X-Guest-Id', $guest)->postJson("/api/products/{$slug}/views");
    }

    private function recentlyViewed(string $guest = self::GUEST): TestResponse
    {
        return $this->withHeader('X-Guest-Id', $guest)->getJson('/api/home/recently-viewed');
    }

    private function recommended(string $guest = self::GUEST): TestResponse
    {
        return $this->withHeader('X-Guest-Id', $guest)->getJson('/api/home/recommended');
    }
}
