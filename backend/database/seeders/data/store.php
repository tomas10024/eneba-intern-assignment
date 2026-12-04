<?php

/* Everything around the games. Sellers, prices and ratings are invented. */

$europe = ['AD', 'AL', 'AT', 'BA', 'BE', 'BG', 'CH', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GB', 'GR', 'HR',
    'HU', 'IE', 'IS', 'IT', 'LI', 'LT', 'LU', 'LV', 'MC', 'ME', 'MK', 'MT', 'NL', 'NO', 'PL', 'PT', 'RO', 'RS', 'SE',
    'SI', 'SK', 'SM', 'VA', 'XK'];
$middleEastAndAfrica = ['AE', 'BH', 'DZ', 'EG', 'GH', 'IL', 'JO', 'KE', 'KW', 'LB', 'MA', 'NG', 'OM', 'QA', 'SA', 'TN',
    'TR', 'TZ', 'UG', 'ZA'];
$latinAmerica = ['AR', 'BO', 'BR', 'CL', 'CO', 'CR', 'DO', 'EC', 'GT', 'HN', 'MX', 'NI', 'PA', 'PE', 'PY', 'SV', 'UY', 'VE'];

return [
    // Region => countries. "*" means every country gets a row (decision 50).
    'regions' => [
        'Global' => '*',
        'Europe' => $europe,
        'EMEA' => [...$europe, ...$middleEastAndAfrica],
        'United Kingdom' => ['GB'],
        'United States' => ['US'],
        'North America' => ['US', 'CA', 'MX'],
        'Latin America' => $latinAmerica,
        'Turkey' => ['TR'],
        'Asia' => ['HK', 'ID', 'IN', 'JP', 'KR', 'MY', 'PH', 'SG', 'TH', 'TW', 'VN'],
    ],

    // Price of a region compared with Global.
    'region_prices' => [
        'Global' => 1.0, 'Europe' => 0.96, 'EMEA' => 0.94, 'United Kingdom' => 0.95, 'United States' => 0.93,
        'North America' => 0.92, 'Latin America' => 0.71, 'Turkey' => 0.64, 'Asia' => 0.78,
    ],

    // slug => name, how titles describe a key, the usual regions (first one is always created)
    'platforms' => [
        'steam' => ['Steam', '(PC) Steam Key', ['Global', 'Europe', 'EMEA', 'North America', 'Latin America', 'Turkey', 'Asia']],
        'gog' => ['GOG', '(PC) GOG Key', ['Global']],
        'ea' => ['EA App', '(PC) EA App Key', ['Global', 'Europe', 'North America']],
        'ubisoft' => ['Ubisoft Connect', '(PC) Ubisoft Connect Key', ['Europe', 'EMEA', 'United States']],
        'rockstar' => ['Rockstar', '(PC) Rockstar Key', ['Global', 'Europe', 'Latin America']],
        'battlenet' => ['Battle.net', '(PC) Battle.net Key', ['Europe', 'North America']],
        'xbox' => ['Xbox Live', 'XBOX LIVE Key', ['Global', 'Europe', 'United Kingdom', 'Turkey', 'United States', 'Latin America']],
        'playstation' => ['PSN', '(PS5) PSN Key', ['Europe', 'United States', 'United Kingdom']],
        'nintendo' => ['Nintendo', '(Nintendo Switch) eShop Key', ['Europe', 'United States']],
    ],

    'editions' => ['Standard', 'Deluxe', 'Ultimate', 'Gold', 'Premium', 'Complete', 'Definitive', 'Royal', 'Game of the Year'],

    'edition_prices' => ['Standard' => 1.0, 'Deluxe' => 1.25, 'Ultimate' => 1.5, 'Gold' => 1.35, 'Premium' => 1.4,
        'Complete' => 1.4, 'Definitive' => 1.15, 'Royal' => 1.5, 'Game of the Year' => 1.3],

    'genres' => ['action' => 'Action', 'adventure' => 'Adventure', 'rpg' => 'RPG', 'shooter' => 'Shooter',
        'open-world' => 'Open world', 'survival' => 'Survival', 'strategy' => 'Strategy', 'simulation' => 'Simulation',
        'racing' => 'Racing', 'sports' => 'Sports', 'fighting' => 'Fighting', 'horror' => 'Horror', 'indie' => 'Indie',
        'co-op' => 'Co-op', 'puzzle' => 'Puzzle'],

    // name, rating from 0 to 10, reviews, verified by Ameba (decision 126). The last one is switched off,
    // so its offers must never be buyable.
    'sellers' => [
        ['Keyharbour', 9.87, 48210, true], ['PixelPantry', 9.64, 31544, false], ['NorthLoot', 9.91, 27890, true],
        ['Glitchmart', 9.02, 19872, false], ['Quest Cellar', 9.45, 16405, false], ['Byte Bazaar', 9.23, 15233, false],
        ['Lootlantern', 9.71, 12876, true], ['Second Save', 8.86, 11209, false], ['Amber Keys', 9.78, 9841, true],
        ['Respawn Depot', 9.18, 8732, false], ['Codeorchard', 9.52, 7415, false], ['Moonbit', 8.64, 6920, false],
        ['Checkpoint Trade', 9.60, 5544, true], ['Tiny Dragon', 9.05, 4312, false], ['Vault Nine', 9.33, 3980, false],
        ['Coinbird', 8.41, 2876, false], ['Joypad Junction', 9.48, 2145, false], ['Softkeys', 8.20, 1730, false],
        ['Arcade Attic', 8.79, 1288, false], ['Level Ledger', 7.95, 903, false], ['Grindstone', 7.61, 512, false],
        ['Polar Pixel', 9.84, 331, false], ['New Game Plus', 9.27, 87, false], ['Fresh Start', 9.95, 12, false],
        ['Closed Shop', 6.20, 640, true],
    ],

    'cover_colors' => ['#e4572e', '#17bebb', '#ffc914', '#76b041', '#a23b72', '#2e86ab', '#f18f01', '#c73e1d', '#5f0f40', '#0f4c5c'],
    'cover_patterns' => ['dots', 'lines', 'grid', 'rings', 'waves', 'triangles'],

    // Type, title, most items, "Show all" address. Eneba's order (decision 133).
    'home_blocks' => [
        ['banners', 'Featured', 6, null],
        ['shortcuts', 'Shop by type and platform', 12, null],
        ['recently_viewed', 'Recently viewed', 5, null],
        ['recommended', 'Recommended for you', 15, '/store'],
        ['bestsellers', 'Top games', 15, '/store?type=game'],
        ['deals', 'Best deals', 15, '/store?sort=discount'],
        ['gift_cards', 'Best selling gift cards', 15, '/store?type=gift_card'],
        ['categories', 'Categories', 15, null],
    ],

    'banners' => [
        ['Worlds worth getting lost in', 'Open world games on every platform', '/store?genre=open-world', '#0f4c5c', 'waves'],
        ['Better together', 'Games made for two or more', '/store?genre=co-op', '#a23b72', 'rings'],
        ['Lights on', 'Horror that stays with you', '/store?genre=horror', '#5f0f40', 'grid'],
        ['Small teams, big ideas', 'Indie favourites', '/store?genre=indie', '#2e86ab', 'dots'],
    ],
];
