<?php

namespace Database\Seeders;

use App\Keys\KeyVault;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/** 25 sellers, exactly 1,200 offers and 10,000 keys. Prices are the same on every run, key texts are not. */
class OfferSeeder extends Seeder
{
    public const int OFFERS = 1200;

    public const int KEYS = 10000;

    private const int MOST_OFFERS_PER_PRODUCT = 14;

    // Awkward cases on purpose, so the store is tested with them.
    private const int SOLD_OUT_PRODUCTS = 8;

    private const int SOLD_OUT_OFFERS = 70;

    private const int SINGLE_KEY_OFFERS = 80;

    private const int HIDDEN_OFFERS = 15;

    private Randomizer $random;

    public function run(KeyVault $vault): void
    {
        $store = require __DIR__.'/data/store.php';
        $this->random = new Randomizer(new Mt19937(1203));

        $sellers = $this->sellers($store['sellers']);
        $offers = $this->offers($store, $sellers);
        $this->keys($vault, $offers);
    }

    private function sellers(array $sellers): array
    {
        DB::table('sellers')->insert(array_map(fn ($seller, $index) => [
            'name' => $seller[0],
            'slug' => Str::slug($seller[0]),
            'rating' => $seller[1],
            'review_count' => $seller[2],
            'is_verified' => $seller[3],
            'is_active' => $index < count($sellers) - 1,
        ], $sellers, array_keys($sellers)));

        return DB::table('sellers')->orderBy('id')->pluck('id')->all();
    }

    /** @return list<object{id: int, product_id: int}> */
    private function offers(array $store, array $sellers): array
    {
        $prices = array_column(require __DIR__.'/data/games.php', 4, 1);

        $products = DB::table('products')
            ->join('games', 'games.id', 'products.game_id')
            ->join('regions', 'regions.id', 'products.region_id')
            ->join('editions', 'editions.id', 'products.edition_id')
            ->orderBy('products.id')
            ->get(['products.id', 'products.sold_count', 'games.title', 'games.type', 'regions.name as region', 'editions.name as edition']);

        $rows = [];

        foreach ($this->offerCounts($products->pluck('sold_count')->all()) as $index => $count) {
            $product = $products[$index];
            $normal = $prices[$product->title] * $store['edition_prices'][$product->edition];
            // Gift cards are worth their value everywhere, games are cheaper in some regions.
            $usual = $product->type === 'gift_card'
                ? $normal
                : $normal * $store['region_prices'][$product->region] * $this->random->getFloat(0.35, 0.95);
            $hasOldPrice = $this->random->getInt(1, 10) <= 7;

            foreach ($this->random->pickArrayKeys($sellers, $count) as $seller) {
                $price = max(49, (int) round($usual * $this->random->getFloat(0.97, 1.18)));
                $old = (int) round($normal);

                $rows[] = [
                    'product_id' => $product->id,
                    'seller_id' => $sellers[$seller],
                    'price_cents' => $price,
                    'old_price_cents' => $hasOldPrice && $old > $price ? $old : null,
                ];
            }
        }

        DB::table('offers')->insert($rows);
        $offers = DB::table('offers')->orderBy('id')->get(['id', 'product_id'])->all();

        $hidden = $this->random->pickArrayKeys($offers, self::HIDDEN_OFFERS);
        DB::table('offers')->whereIn('id', array_map(fn ($key) => $offers[$key]->id, $hidden))->update(['is_active' => false]);

        return $offers;
    }

    /** Popular products get more sellers. Every product has at least one, and the sum is exact. */
    private function offerCounts(array $soldCounts): array
    {
        $counts = array_fill(0, count($soldCounts), 1);
        $tickets = [];

        foreach ($soldCounts as $index => $sold) {
            array_push($tickets, ...array_fill(0, 1 + intdiv($sold, 300), $index));
        }

        for ($left = self::OFFERS - count($counts); $left > 0;) {
            $index = $tickets[$this->random->getInt(0, count($tickets) - 1)];

            if ($counts[$index] < self::MOST_OFFERS_PER_PRODUCT) {
                $counts[$index]++;
                $left--;
            }
        }

        return $counts;
    }

    private function keys(KeyVault $vault, array $offers): void
    {
        $rows = [];

        foreach ($this->keyCounts($offers) as $index => $count) {
            for ($i = 0; $i < $count; $i++) {
                $code = $this->fakeCode();
                $rows[] = [
                    'offer_id' => $offers[$index]->id,
                    'encrypted_code' => $vault->encrypt($code),
                    'code_hash' => $vault->hash($code),
                ];
            }
        }

        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table('game_keys')->insert($chunk);
        }
    }

    private function keyCounts(array $offers): array
    {
        $soldOutProducts = $this->random->pickArrayKeys(
            array_flip(array_unique(array_column($offers, 'product_id'))),
            self::SOLD_OUT_PRODUCTS,
        );

        $empty = array_keys(array_filter($offers, fn ($offer) => in_array($offer->product_id, $soldOutProducts, true)));
        $rest = $this->random->shuffleArray(array_values(array_diff(array_keys($offers), $empty)));

        $single = array_slice($rest, self::SOLD_OUT_OFFERS, self::SINGLE_KEY_OFFERS);
        $normal = array_slice($rest, self::SOLD_OUT_OFFERS + self::SINGLE_KEY_OFFERS);

        $counts = array_fill(0, count($offers), 0);
        foreach ($single as $index) {
            $counts[$index] = 1;
        }
        foreach ($normal as $index) {
            $counts[$index] = 2;
        }

        // The remaining keys go to random normal offers, so the sum is exact.
        for ($left = self::KEYS - array_sum($counts); $left > 0; $left--) {
            $counts[$normal[$this->random->getInt(0, count($normal) - 1)]]++;
        }

        return $counts;
    }

    /** Truly random, because this file is public. The text shows that it is not a real key. */
    private function fakeCode(): string
    {
        return 'FAKE-'.implode('-', str_split(strtoupper(bin2hex(random_bytes(8))), 4));
    }
}
