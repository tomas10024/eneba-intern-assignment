<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

/**
 * Drawn covers (decision 152): each game gets a hand-picked motif and colour from data/covers.php, and a background
 * scene from its first genre. The frontend draws both. Used by the seeder for an empty database and by the migration
 * that added the motif, for the public store that already had games.
 */
class Covers
{
    /** Every motif the frontend can draw (frontend/src/features/catalogue/coverArt.tsx). */
    public const MOTIFS = [
        'axe', 'ball', 'biohazard', 'car', 'castle', 'city', 'crosshair', 'crown', 'cup', 'diamond', 'dice', 'dino',
        'eye', 'fish', 'fist', 'flag', 'flame', 'flashlight', 'ghost', 'gift', 'globe', 'hammer', 'hat', 'heart',
        'hood', 'horns', 'katana', 'mask', 'mountain', 'neon-city', 'pickaxe', 'planet', 'plane', 'portal', 'ring',
        'ship', 'shield', 'skull', 'snowflake', 'sprout', 'star', 'sword', 'tree', 'truck', 'web', 'wolf',
    ];

    /** First genre => background scene. Gift cards have no genre and get "shine". A few games name their own. */
    public const SCENES = [
        'rpg' => 'fantasy', 'action' => 'burst', 'fighting' => 'burst', 'adventure' => 'hills', 'open-world' => 'hills',
        'co-op' => 'hills', 'shooter' => 'radar', 'survival' => 'forest', 'strategy' => 'map', 'simulation' => 'blueprint',
        'racing' => 'road', 'sports' => 'field', 'horror' => 'fog', 'indie' => 'pixels', 'puzzle' => 'tiles',
    ];

    /** Scenes only some games pick, besides the ones above and "shine". */
    public const OWN_SCENES = ['neon', 'sea', 'space', 'sky'];

    /** @var array<string, array{0: string, 1: string, 2?: string}> */
    private array $covers;

    public function __construct()
    {
        $this->covers = require __DIR__.'/data/covers.php';
    }

    /**
     * @param  list<string>  $genres  in the order of data/games.php
     * @return array{cover_color: string, cover_pattern: string, cover_motif: string}|null null for a game without a drawing
     */
    public function for(string $title, array $genres): ?array
    {
        if (! isset($this->covers[$title])) {
            return null;
        }
        [$motif, $color] = $this->covers[$title];

        return [
            'cover_color' => $color,
            'cover_pattern' => $this->covers[$title][2] ?? ($genres === [] ? 'shine' : self::SCENES[$genres[0]]),
            'cover_motif' => $motif,
        ];
    }

    public function fill(): void
    {
        foreach (require __DIR__.'/data/games.php' as $row) {
            [, $title] = $row;
            $cover = $this->for($title, $row[7]);
            if ($cover !== null) {
                DB::table('games')->where('title', $title)->update($cover);
            }
        }
    }
}
