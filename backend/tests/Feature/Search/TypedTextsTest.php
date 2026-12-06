<?php

namespace Tests\Feature\Search;

use App\Search\ProductSearch;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\OfferSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Texts people type, with typos and short names, against the seeded store (decisions 52 and 58). */
class TypedTextsTest extends TestCase
{
    use RefreshDatabase;

    /** Typed text => the game of the first product found. */
    private const array FIRST_FOUND = [
        // Whole and unfinished titles
        'elden ring' => 'Elden Ring',
        'elden' => 'Elden Ring',
        'elden ring steam' => 'Elden Ring',
        'phantom liberty' => 'Cyberpunk 2077: Phantom Liberty',
        'witcher 3' => 'The Witcher 3: Wild Hunt',
        'blood and wine' => 'The Witcher 3: Wild Hunt - Blood and Wine',
        'baldurs gate' => "Baldur's Gate 3",
        "baldur's gate 3" => "Baldur's Gate 3",
        'red dead' => 'Red Dead Redemption 2',
        'sims' => 'The Sims 4',
        'stardew' => 'Stardew Valley',
        'zelda' => 'The Legend of Zelda: Tears of the Kingdom',
        'resident evil 4' => 'Resident Evil 4',
        'doom' => 'DOOM Eternal',
        'forza' => 'Forza Horizon 5',
        'civilization' => "Sid Meier's Civilization VI",
        'sekiro' => 'Sekiro: Shadows Die Twice',
        'dark souls 3' => 'Dark Souls III',
        'tekken' => 'Tekken 8',
        'god of war' => 'God of War',
        'rainbow six' => "Tom Clancy's Rainbow Six Siege",
        'euro truck' => 'Euro Truck Simulator 2',
        'flight simulator' => 'Microsoft Flight Simulator 2024',
        'need for speed' => 'Need for Speed Unbound',
        'diablo iv' => 'Diablo IV',
        'cities skylines' => 'Cities: Skylines II',
        'it takes two' => 'It Takes Two',
        'no mans sky' => "No Man's Sky",
        'street fighter 6' => 'Street Fighter 6',
        'crusader kings' => 'Crusader Kings III',
        'warhammer' => 'Total War: Warhammer III',
        'xbox gift card' => 'Xbox Gift Card 25 EUR',
        'nintendo eshop' => 'Nintendo eShop Card 25 EUR',
        // Numbers written both ways, accents
        'gta 5' => 'Grand Theft Auto V',
        'GTA V' => 'Grand Theft Auto V',
        'gta 4' => 'Grand Theft Auto IV',
        'diablo 4' => 'Diablo IV',
        'age of empires 4' => 'Age of Empires IV',
        'pokemon' => 'Pokémon Scarlet',
        'Pokémon' => 'Pokémon Scarlet',
        'ragnarok' => 'God of War Ragnarök',
        // Short names and other names
        'bg3' => "Baldur's Gate 3",
        'cod' => 'Call of Duty: Black Ops 6',
        'fifa' => 'EA Sports FC 25',
        'harry potter' => 'Hogwarts Legacy',
        're4' => 'Resident Evil 4',
        'ds3' => 'Dark Souls III',
        'spiderman' => "Marvel's Spider-Man Remastered",
        'spider man' => "Marvel's Spider-Man Remastered",
        // Typos
        'eldn ring' => 'Elden Ring',
        'cyberpnk' => 'Cyberpunk 2077',
        'mincraft' => 'Minecraft',
        'witcher wild hnt' => 'The Witcher 3: Wild Hunt',
        'hollow knigth' => 'Hollow Knight',
        'assasins creed' => "Assassin's Creed Mirage",
        'mortal combat' => 'Mortal Kombat 11',
        'fasmophobia' => 'Phasmophobia',
        'terarria' => 'Terraria',
        'subnatica' => 'Subnautica',
        'valhiem' => 'Valheim',
    ];

    /** Typed text => fewest products found. */
    private const array AT_LEAST = [
        'rpg' => 50,
        'xbox' => 30,
        'fromsoftware' => 10,
        'gift card' => 6,
        'steem' => 3,
    ];

    public function test_typed_texts_find_the_right_game_first(): void
    {
        // The store only: the demo buyer's checkout refuses to run inside the test's transaction.
        $this->seed([CatalogueSeeder::class, OfferSeeder::class]);
        $search = app(ProductSearch::class);
        $failures = [];

        foreach (self::FIRST_FOUND as $text => $expected) {
            $first = $search->matches($search->normalize($text))[0]['product_id'] ?? null;
            $found = $first === null ? 'nothing' : DB::table('products')->join('games', 'games.id', 'products.game_id')
                ->where('products.id', $first)->value('games.title');
            if ($found !== $expected) {
                $failures[] = "\"{$text}\" found {$found}, expected {$expected}";
            }
        }

        foreach (self::AT_LEAST as $text => $fewest) {
            $count = count($search->matches($search->normalize($text)));
            if ($count < $fewest) {
                $failures[] = "\"{$text}\" found {$count} products, expected at least {$fewest}";
            }
        }

        // Every failure at once, so the weights can be tuned against the whole list.
        $this->assertSame([], $failures);
    }
}
