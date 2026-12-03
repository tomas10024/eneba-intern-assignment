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

    'genres' => ['action' => 'Action', 'adventure' => 'Adventure', 'rpg' => 'Role-playing', 'shooter' => 'Shooter',
        'open-world' => 'Open world', 'survival' => 'Survival', 'strategy' => 'Strategy', 'simulation' => 'Simulation',
        'racing' => 'Racing', 'sports' => 'Sports', 'fighting' => 'Fighting', 'horror' => 'Horror', 'indie' => 'Indie',
        'co-op' => 'Co-op', 'puzzle' => 'Puzzle'],

    // name, rating, reviews. The last one is switched off, so its offers must never be buyable.
    'sellers' => [
        ['Keyharbour', 4.9, 48210], ['PixelPantry', 4.8, 31544], ['NorthLoot', 4.9, 27890], ['Glitchmart', 4.5, 19872],
        ['Quest Cellar', 4.7, 16405], ['Byte Bazaar', 4.6, 15233], ['Lootlantern', 4.8, 12876], ['Second Save', 4.4, 11209],
        ['Amber Keys', 4.9, 9841], ['Respawn Depot', 4.6, 8732], ['Codeorchard', 4.7, 7415], ['Moonbit', 4.3, 6920],
        ['Checkpoint Trade', 4.8, 5544], ['Tiny Dragon', 4.5, 4312], ['Vault Nine', 4.6, 3980], ['Coinbird', 4.2, 2876],
        ['Joypad Junction', 4.7, 2145], ['Softkeys', 4.1, 1730], ['Arcade Attic', 4.4, 1288], ['Level Ledger', 4.0, 903],
        ['Grindstone', 3.8, 512], ['Polar Pixel', 4.9, 331], ['New Game Plus', 4.6, 87], ['Fresh Start', 5.0, 12],
        ['Closed Shop', 3.1, 640],
    ],

    'cover_colors' => ['#e4572e', '#17bebb', '#ffc914', '#76b041', '#a23b72', '#2e86ab', '#f18f01', '#c73e1d', '#5f0f40', '#0f4c5c'],
    'cover_patterns' => ['dots', 'lines', 'grid', 'rings', 'waves', 'triangles'],

    'home_blocks' => [
        ['banners', 'Featured', 4], ['categories', 'Categories', 8], ['bestsellers', 'Bestsellers', 10],
        ['deals', 'Best deals', 10], ['recently_viewed', 'Recently viewed', 10], ['recommended', 'Recommended for you', 10],
    ],

    'banners' => [
        ['Worlds worth getting lost in', 'Open world games on every platform', '/store?genre=open-world', '#0f4c5c', 'waves'],
        ['Better together', 'Games made for two or more', '/store?genre=co-op', '#a23b72', 'rings'],
        ['Lights on', 'Horror that stays with you', '/store?genre=horror', '#5f0f40', 'grid'],
        ['Small teams, big ideas', 'Indie favourites', '/store?genre=indie', '#2e86ab', 'dots'],
    ],
];
