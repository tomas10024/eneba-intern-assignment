<?php

namespace Tests\Feature\Database;

use App\Keys\KeyVault;
use App\Models\Order;
use App\Models\User;
use App\Search\TextNormalizer;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\Covers;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HomeSeeder;
use Database\Seeders\OfferSeeder;
use Illuminate\Support\Facades\DB;
use Tests\CommitsToDatabase;
use Tests\TestCase;

class SeedTest extends TestCase
{
    // The demo buyer's order runs the real checkout, which refuses to run inside a transaction.
    use CommitsToDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCommitsToDatabase();
    }

    public function test_the_store_is_filled_as_decided(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertCounts();
        $this->assertFiltersHaveResults();
        $this->assertAwkwardCasesExist();
        $this->assertRegions();
        $this->assertKeysAreEncryptedAndFake();
        $this->assertSearchTextIsReady();
        $this->assertProductPageDetails();
        $this->assertDrawnCovers();
        $this->assertDemoBuyer();

        // A second run must not add anything.
        $this->seed(DatabaseSeeder::class);
        $this->assertCounts();
        $this->assertDemoBuyer();
    }

    public function test_the_migration_fills_details_of_a_store_that_already_has_data(): void
    {
        // The public store was filled before the product page details existed.
        $this->seed(DatabaseSeeder::class);
        $this->rollBackThrough('2026_12_04_000001_add_product_page_details');
        $this->assertSame('4.9', DB::table('sellers')->where('name', 'Keyharbour')->value('rating'));

        $this->artisan('migrate')->assertSuccessful();
        $this->assertProductPageDetails();
    }

    public function test_the_migration_replaces_the_home_blocks_of_a_store_that_already_has_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->rollBackThrough('2026_12_04_000002_change_home_page_blocks');
        $this->assertSame(['banners', 'categories', 'bestsellers', 'deals', 'recently_viewed', 'recommended'],
            DB::table('home_blocks')->orderBy('sort_order')->pluck('block_type')->all());

        $this->artisan('migrate')->assertSuccessful();
        $this->assertSame(array_column(HomeSeeder::blocks(), 'block_type'), DB::table('home_blocks')->orderBy('sort_order')->pluck('block_type')->all());
        $this->assertSame('/store?sort=discount', DB::table('home_blocks')->where('block_type', 'deals')->value('link_url'));
    }

    public function test_the_migration_renames_the_genre_of_a_store_that_already_has_data(): void
    {
        // The public store was filled when the genre was still "Role-playing" (B72).
        $this->seed(DatabaseSeeder::class);
        $this->rollBackThrough('2026_12_04_000003_rename_role_playing_to_rpg');
        $this->assertSame('Role-playing', DB::table('genres')->where('slug', 'rpg')->value('name'));
        $this->assertFalse($this->searchFinds('rpg'));

        $this->artisan('migrate')->assertSuccessful();
        $this->assertSame('RPG', DB::table('genres')->where('slug', 'rpg')->value('name'));
        $this->assertTrue($this->searchFinds('rpg'));
        $this->assertFalse($this->searchFinds('role playing'));
    }

    public function test_the_migration_draws_the_covers_of_a_store_that_already_has_data(): void
    {
        // The public store was filled with random colours and plain patterns.
        $this->seed(DatabaseSeeder::class);
        $this->rollBackThrough('2026_12_06_000001_add_drawn_covers');
        $this->assertSame(['dots'], DB::table('games')->distinct()->pluck('cover_pattern')->all());

        $this->artisan('migrate')->assertSuccessful();
        $this->assertDrawnCovers();
    }

    public function test_every_run_gives_the_same_store(): void
    {
        $this->seed(DatabaseSeeder::class);
        $first = $this->fingerprint();

        DB::statement('TRUNCATE games, regions, countries, platforms, editions, genres, sellers, home_blocks, banners, users RESTART IDENTITY CASCADE');
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($first, $this->fingerprint());
    }

    public function test_a_store_filled_before_the_demo_buyer_gets_it(): void
    {
        // The public store, as it was before decision 150.
        $this->seed([CatalogueSeeder::class, OfferSeeder::class, HomeSeeder::class]);
        $this->assertSame(0, User::query()->count());

        $this->seed(DatabaseSeeder::class);
        $this->assertDemoBuyer();
    }

    /** Decision 150: one finished order with a revealed key, made by the real checkout. */
    private function assertDemoBuyer(): void
    {
        $demo = User::query()->where('email', 'demo@example.com')->sole();
        $order = Order::query()->where('user_id', $demo->id)->sole();

        $this->assertSame('fulfilled', $order->status->value);
        $this->assertSame('Elden Ring', DB::table('offers')->join('products', 'products.id', 'offers.product_id')
            ->join('games', 'games.id', 'products.game_id')->where('offers.id', $order->items()->sole()->offer_id)->value('games.title'));
        $this->assertSame(1, DB::table('key_reveals')->where('user_id', $demo->id)->count());
    }

    private function assertCounts(): void
    {
        $tables = ['games', 'products', 'sellers', 'offers', 'game_keys', 'home_blocks', 'banners'];

        $this->assertSame([80, 300, 25, 1200, 10000, 8, 4], array_map(fn ($table) => DB::table($table)->count(), $tables));
    }

    private function assertFiltersHaveResults(): void
    {
        foreach (['platforms' => 'platform_id', 'regions' => 'region_id', 'editions' => 'edition_id'] as $table => $column) {
            $unused = DB::table($table)->whereNotIn('id', DB::table('products')->select($column))->pluck('name')->all();
            $this->assertSame([], $unused, "Unused {$table}");
        }

        $this->assertSame([], DB::table('genres')->whereNotIn('id', DB::table('game_genre')->select('genre_id'))->pluck('name')->all());
        $this->assertSame(['dlc', 'game', 'gift_card'], DB::table('games')->distinct()->orderBy('type')->pluck('type')->all());

        // Banners open a filtered store page, so the filter must exist.
        foreach (DB::table('banners')->pluck('link_url') as $link) {
            parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
            $this->assertTrue(DB::table('genres')->where('slug', $query['genre'])->exists(), $link);
        }
    }

    private function assertAwkwardCasesExist(): void
    {
        $keys = DB::table('offers')->leftJoin('game_keys', 'game_keys.offer_id', 'offers.id')
            ->groupBy('offers.id')->selectRaw('count(game_keys.id) AS amount')->pluck('amount');

        $this->assertGreaterThan(50, $keys->filter(fn (int $amount) => $amount === 0)->count(), 'Sold out offers');
        $this->assertGreaterThan(50, $keys->filter(fn (int $amount) => $amount === 1)->count(), 'Offers with one key');
        $this->assertSame(2, DB::table('products')->where('is_active', false)->count());
        $this->assertSame(15, DB::table('offers')->where('is_active', false)->count());
        $this->assertTrue(DB::table('offers')->join('sellers', 'sellers.id', 'offers.seller_id')->where('sellers.is_active', false)->exists());

        $withKeys = DB::table('offers')->join('game_keys', 'game_keys.offer_id', 'offers.id')->select('product_id');
        $this->assertGreaterThanOrEqual(8, DB::table('products')->whereNotIn('id', $withKeys)->count(), 'Sold out products');
    }

    private function assertRegions(): void
    {
        $countries = fn (string $region) => DB::table('country_region')->join('regions', 'regions.id', 'region_id')
            ->where('slug', $region)->pluck('country_code');

        $this->assertSame(DB::table('countries')->count(), $countries('global')->count());
        $this->assertContains('LT', $countries('europe'));
        $this->assertNotContains('LT', $countries('turkey'));

        $usable = DB::table('products')
            ->whereIn('region_id', DB::table('country_region')->where('country_code', 'LT')->select('region_id'))->count();

        $this->assertGreaterThan(150, $usable);
        $this->assertLessThan(270, $usable);
    }

    private function assertKeysAreEncryptedAndFake(): void
    {
        $vault = $this->app->make(KeyVault::class);
        $key = DB::table('game_keys')->first();
        $code = $vault->decrypt($key->encrypted_code);

        $this->assertMatchesRegularExpression('/^FAKE(-[0-9A-F]{4}){4}$/', $code);
        $this->assertSame($key->code_hash, $vault->hash($code));
        $this->assertSame(0, DB::table('game_keys')->where('encrypted_code', 'like', 'FAKE%')->count());
        // One is the demo buyer's (decision 150).
        $this->assertEquals(['available' => 9999, 'sold' => 1], DB::table('game_keys')->groupBy('status')
            ->selectRaw('status, count(*) AS amount')->pluck('amount', 'status')->all());
    }

    /** Undoes this migration and every later one, so a new migration does not change these tests. */
    private function rollBackThrough(string $migration): void
    {
        $steps = DB::table('migrations')->where('migration', '>=', $migration)->count();
        $this->artisan('migrate:rollback', ['--step' => $steps])->assertSuccessful();
    }

    private function searchFinds(string $words): bool
    {
        return DB::table('products')
            ->whereRaw("to_tsvector('simple', search_text) @@ plainto_tsquery('simple', ?)", [$words])->exists();
    }

    private function assertSearchTextIsReady(): void
    {
        $normalizer = new TextNormalizer;

        foreach (DB::table('games')->get() as $game) {
            $this->assertSame($normalizer->normalize($game->title), $game->normalized_title);
        }

        foreach (DB::table('products')->pluck('search_text') as $text) {
            $this->assertSame($normalizer->normalize($text), $text);
        }

        // "GTA V" is stored as "gta 5", and words outside the title are searchable.
        $this->assertTrue(DB::table('game_aliases')->where('normalized', 'gta 5')->exists());
        $this->assertTrue(DB::table('products')
            ->whereRaw("to_tsvector('simple', search_text) @@ plainto_tsquery('simple', ?)", ['elden ring steam fromsoftware'])->exists());
    }

    /** Decision 152: every game has a symbol the frontend draws and a scene that exists. */
    private function assertDrawnCovers(): void
    {
        $scenes = [...array_values(Covers::SCENES), ...Covers::OWN_SCENES, 'shine'];
        foreach (DB::table('games')->get(['title', 'cover_motif', 'cover_pattern']) as $game) {
            $this->assertContains($game->cover_motif, Covers::MOTIFS, $game->title);
            $this->assertContains($game->cover_pattern, $scenes, $game->title);
        }

        $cover = fn (string $title) => (array) DB::table('games')->where('title', $title)->first(['cover_motif', 'cover_pattern', 'cover_color']);
        $this->assertSame(['cover_motif' => 'ring', 'cover_pattern' => 'fantasy', 'cover_color' => '#b8862b'], $cover('Elden Ring'));
        $this->assertSame(['cover_motif' => 'neon-city', 'cover_pattern' => 'neon', 'cover_color' => '#f3e600'], $cover('Cyberpunk 2077'));
        $this->assertSame(['cover_motif' => 'gift', 'cover_pattern' => 'shine', 'cover_color' => '#1b2838'], $cover('Steam Gift Card 20 EUR'));
    }

    private function assertProductPageDetails(): void
    {
        $this->assertSame('9.87', DB::table('sellers')->where('name', 'Keyharbour')->value('rating'));
        $this->assertSame(6, DB::table('sellers')->where('is_verified', true)->count());
        $this->assertSame(0, DB::table('platforms')->where('works_on', '{}')->orWhere('activation_steps', '{}')->orWhereNull('notice')->count());

        $games = DB::table('games')->where('type', '<>', 'gift_card');
        $this->assertSame(0, (clone $games)->where(fn ($game) => $game->whereNull('publisher')->orWhere('languages', '{}')->orWhereNull('rating'))->count());
        $this->assertSame(0, DB::table('games')->whereNull('rating')->count());
        $this->assertSame('Rockstar Games', DB::table('games')->where('title', 'Grand Theft Auto V')->value('publisher'));

        // Only games with a computer platform have system requirements.
        $this->assertNull(DB::table('games')->where('title', 'Gran Turismo 7')->value('system_requirements'));
        $requirements = json_decode(DB::table('games')->where('title', 'Elden Ring')->value('system_requirements'), true);
        $this->assertEqualsCanonicalizing(['system', 'processor', 'memory', 'graphics', 'storage'], array_keys($requirements['minimum']));
        $this->assertSame('16 GB RAM', $requirements['recommended']['memory']);
    }

    private function fingerprint(): string
    {
        return md5(json_encode([
            DB::table('products')->orderBy('slug')->get(['slug', 'sold_count', 'is_active', 'search_text']),
            DB::table('offers')->join('products', 'products.id', 'product_id')->join('sellers', 'sellers.id', 'seller_id')
                ->orderBy('products.slug')->orderBy('sellers.slug')
                ->get([
                    'products.slug', 'sellers.slug as seller', 'price_cents', 'old_price_cents', 'offers.is_active',
                    DB::raw('(SELECT count(*) FROM game_keys WHERE offer_id = offers.id) AS keys'),
                ]),
        ], JSON_THROW_ON_ERROR));
    }
}
