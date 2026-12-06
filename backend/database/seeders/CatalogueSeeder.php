<?php

namespace Database\Seeders;

use App\Search\TextNormalizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/** Regions, platforms, games and exactly 300 products. The same on every run. */
class CatalogueSeeder extends Seeder
{
    public const int PRODUCTS = 300;

    /** Switched off on purpose, so the store is tested with them. */
    private const int HIDDEN_PRODUCTS = 2;

    private array $store;

    private Randomizer $random;

    private Covers $covers;

    public function run(TextNormalizer $normalizer, Covers $covers): void
    {
        $this->store = require __DIR__.'/data/store.php';
        $this->covers = $covers;
        $this->random = new Randomizer(new Mt19937(2026));

        $regions = $this->regions();
        $platforms = $this->named('platforms', array_map(fn ($platform) => $platform[0], $this->store['platforms']));
        $genres = $this->named('genres', $this->store['genres']);

        DB::table('editions')->insert(array_map(fn ($name) => ['name' => $name], $this->store['editions']));
        $editions = DB::table('editions')->pluck('id', 'name')->all();

        $games = $this->games($normalizer, $genres);
        $products = $this->choose($games);
        $rows = [];

        foreach ($products as $index => [$game, $platform, $region, $edition]) {
            [$platformName, $keyText] = $this->store['platforms'][$platform];
            $title = $this->title($game, $keyText, $region, $edition);

            $rows[] = [
                'game_id' => $game['id'],
                'edition_id' => $editions[$edition],
                'platform_id' => $platforms[$platform],
                'region_id' => $regions[$region],
                'slug' => Str::slug("{$platformName} {$title}"),
                'title' => $title,
                'search_text' => $normalizer->normalize(implode(' ', [
                    $title, $platformName, $edition, $region, $game['developer'], ...$game['aliases'],
                    ...array_map(fn ($genre) => $this->store['genres'][$genre], $game['genres']),
                ])),
                'sold_count' => (int) ($game['popularity'] ** 2 * $this->random->getFloat(0.1, 0.5)
                    * ($platform === 'steam' ? 1.5 : 1) * ($edition === 'Standard' ? 1 : 0.4)
                    * (in_array($region, ['Global', 'Europe', 'EMEA'], true) ? 1 : 0.3)),
                'is_active' => $index < self::PRODUCTS - self::HIDDEN_PRODUCTS,
            ];
        }

        DB::table('products')->insert($rows);
    }

    private function regions(): array
    {
        $countries = require __DIR__.'/data/countries.php';

        DB::table('countries')->insert(array_map(
            fn ($code, $name) => ['code' => $code, 'name' => $name],
            array_keys($countries),
            $countries,
        ));

        $ids = $this->named('regions', array_combine(
            array_map(Str::slug(...), array_keys($this->store['regions'])),
            array_keys($this->store['regions']),
        ));
        $byName = [];
        $rows = [];

        foreach ($this->store['regions'] as $name => $codes) {
            $byName[$name] = $ids[Str::slug($name)];

            foreach ($codes === '*' ? array_keys($countries) : $codes as $code) {
                $rows[] = ['region_id' => $byName[$name], 'country_code' => $code];
            }
        }

        DB::table('country_region')->insert($rows);

        return $byName;
    }

    /** @return array<string, int> slug => id */
    private function named(string $table, array $names): array
    {
        DB::table($table)->insert(array_map(
            fn ($slug, $name) => ['slug' => $slug, 'name' => $name],
            array_keys($names),
            $names,
        ));

        return DB::table($table)->pluck('id', 'slug')->all();
    }

    private function games(TextNormalizer $normalizer, array $genres): array
    {
        $games = [];

        foreach (require __DIR__.'/data/games.php' as $row) {
            $game = array_combine(['type', 'title', 'developer', 'released_on', 'price', 'popularity',
                'platforms', 'genres', 'aliases', 'editions', 'description'], $row);

            $slug = Str::slug($game['title']);
            // Decision 152: a drawn cover where there is one, otherwise the same random colour and pattern as before.
            $cover = $this->covers->for($game['title'], $game['genres']) ?? [
                'cover_color' => $this->pick('cover_colors', $slug),
                'cover_pattern' => $this->pick('cover_patterns', $slug),
                'cover_motif' => null,
            ];
            $game['id'] = DB::table('games')->insertGetId([...$cover,
                'type' => $game['type'],
                'title' => $game['title'],
                'normalized_title' => $normalizer->normalize($game['title']),
                'slug' => $slug,
                'description' => $game['description'],
                'developer' => $game['developer'],
                'released_on' => $game['released_on'],
            ]);

            DB::table('game_genre')->insert(array_map(
                fn ($genre) => ['game_id' => $game['id'], 'genre_id' => $genres[$genre]],
                $game['genres'],
            ));

            // "GTA V" and "GTA 5" are the same after normalizing, so one is enough.
            $aliases = [];
            foreach ($game['aliases'] as $alias) {
                $normalized = $normalizer->normalize($alias);
                $aliases[$normalized] ??= ['game_id' => $game['id'], 'alias' => $alias, 'normalized' => $normalized];
            }
            DB::table('game_aliases')->insert(array_values($aliases));

            $games[] = $game;
        }

        return $games;
    }

    /** The first region of every platform always exists. The rest is chosen at random, up to 300. */
    private function choose(array $games): array
    {
        $always = [];
        $extra = [];
        $usedEditions = [];

        foreach ($games as $game) {
            foreach ($game['platforms'] as $platform) {
                [, , $regions] = $this->store['platforms'][$platform];

                if ($game['type'] === 'gift_card') {
                    $regions = [str_ends_with($game['title'], 'USD') ? 'United States' : 'Europe'];
                }

                foreach ($regions as $index => $region) {
                    if ($index === 0) {
                        $always[] = [$game, $platform, $region, 'Standard'];
                    } else {
                        $extra[] = [$game, $platform, $region, 'Standard'];
                    }
                }

                foreach ($game['editions'] as $edition) {
                    // The first product of every edition always exists, so no edition is empty.
                    if (isset($usedEditions[$edition])) {
                        $extra[] = [$game, $platform, $regions[0], $edition];
                    } else {
                        $usedEditions[$edition] = true;
                        $always[] = [$game, $platform, $regions[0], $edition];
                    }
                }
            }
        }

        $extra = $this->random->shuffleArray($extra);

        return [...$always, ...array_slice($extra, 0, self::PRODUCTS - count($always))];
    }

    private function title(array $game, string $keyText, string $region, string $edition): string
    {
        // The card's name already says what it is.
        if ($game['type'] === 'gift_card') {
            return "{$game['title']} Key ".strtoupper($region);
        }

        $name = $game['title'].match ($edition) {
            'Standard' => '',
            default => " {$edition} Edition",
        };

        return ($game['type'] === 'dlc' ? "{$name} (DLC)" : $name)." {$keyText} ".strtoupper($region);
    }

    /** The same game always gets the same colour and pattern. */
    private function pick(string $list, string $slug): string
    {
        return $this->store[$list][crc32($list.$slug) % count($this->store[$list])];
    }
}
