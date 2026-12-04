<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

/**
 * Invented details for the product page (decision 127): platform guides, seller ratings, publishers, languages,
 * system requirements and game ratings. The same on every run. Used by the seeders for an empty database
 * and by the migration that added the columns, for the public store that already had data.
 */
class ProductDetails
{
    public function fill(): void
    {
        $store = require __DIR__.'/data/store.php';
        $details = require __DIR__.'/data/details.php';

        foreach ($details['platforms'] as $slug => [$worksOn, $steps, $notice]) {
            DB::table('platforms')->where('slug', $slug)->update([
                'works_on' => $this->textArray($worksOn),
                'activation_steps' => $this->textArray($steps),
                'notice' => $notice,
            ]);
        }

        foreach ($store['sellers'] as [$name, $rating, $reviews, $isVerified]) {
            DB::table('sellers')->where('name', $name)->update([
                'rating' => $rating,
                'review_count' => $reviews,
                'is_verified' => $isVerified,
            ]);
        }

        $gameRows = array_column(require __DIR__.'/data/games.php', null, 1);

        foreach (DB::table('games')->get(['id', 'slug', 'type', 'title', 'developer', 'released_on']) as $game) {
            $row = $gameRows[$game->title] ?? null;
            if ($row === null) {
                continue;
            }

            [, , , , , $popularity, $platforms, $genres] = $row;
            DB::table('games')->where('id', $game->id)->update($this->forGame($game, $popularity, $platforms, $genres, $details));
        }
    }

    /** @return array<string, mixed> */
    private function forGame(object $game, int $popularity, array $platforms, array $genres, array $details): array
    {
        $seed = crc32($game->slug);
        $ratingCount = intdiv($popularity ** 2, 3) + $seed % 500;

        if ($game->type === 'gift_card') {
            return ['publisher' => null, 'languages' => '{}', 'system_requirements' => null,
                'rating' => 4.6 + ($seed % 30) / 100, 'rating_count' => $ratingCount];
        }

        return [
            'publisher' => $details['publishers'][$game->developer] ?? $game->developer,
            'languages' => $this->textArray(array_slice($details['languages'], 0, min(12, 4 + intdiv($popularity, 10)))),
            'system_requirements' => array_intersect($platforms, $details['pc_platforms']) === []
                ? null
                : json_encode($this->requirements((int) substr($game->released_on, 0, 4), in_array('indie', $genres, true), $seed, $details)),
            'rating' => min(4.95, round(3.4 + $popularity / 100 * 1.4 + ($seed % 11 - 5) / 100, 2)),
            'rating_count' => $ratingCount,
        ];
    }

    private function requirements(int $year, bool $isIndie, int $seed, array $details): array
    {
        foreach ($details['requirements'] as $untilYear => $tier) {
            if ($year <= $untilYear) {
                break;
            }
        }

        [$system, $storage, $minimum, $recommended] = $tier;
        // Indie games are small. Others vary by up to a third around their tier.
        $gigabytes = $isIndie ? 1 + $seed % 10 : (int) (round($storage * (0.7 + ($seed % 61) / 100) / 5) * 5);

        $level = fn (array $parts, string $disk) => [
            'system' => $system, 'processor' => $parts[0], 'memory' => $parts[1], 'graphics' => $parts[2],
            'storage' => "{$gigabytes} GB {$disk}",
        ];

        return ['minimum' => $level($minimum, 'HDD'), 'recommended' => $level($recommended, 'SSD')];
    }

    /** A Postgres text array, like {"Windows","Xbox One"}. */
    private function textArray(array $items): string
    {
        return '{'.implode(',', array_map(fn ($item) => '"'.addcslashes($item, '"\\').'"', $items)).'}';
    }
}
