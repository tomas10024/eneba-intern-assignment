<?php

/*
 * Details for the product page (decision 127). Invented on purpose: they look real but do not have to be correct.
 * Activation steps and notices are our own words.
 */

$pcSteps = fn (string $client, string $where) => [
    "Download and install {$client}, then sign in or create an account.",
    "Open {$where}.",
    'Type in the key from your order and confirm.',
    'The game appears in your library, ready to download.',
];

return [
    // slug => works on, activation steps, important notice
    'platforms' => [
        'steam' => [['Windows'], $pcSteps('the Steam client', '"Games" in the top menu and choose "Activate a Product on Steam"'),
            'This key is for Steam only. It does not work in other launchers.'],
        'gog' => [['Windows'], ['Sign in to your GOG account, or create one.', 'Go to gog.com/redeem.', 'Type in the key from your order and confirm.', 'Download the game with GOG Galaxy or straight from your library.'],
            'This key is for GOG.com only and will not work on Steam. GOG games have no copy protection.'],
        'ea' => [['Windows'], $pcSteps('the EA app', 'the menu in the top left corner and choose "Redeem code"'),
            'This key is for the EA app only.'],
        'ubisoft' => [['Windows'], $pcSteps('Ubisoft Connect', 'the menu in the top left corner and choose "Activate a key"'),
            'This key is for Ubisoft Connect only.'],
        'rockstar' => [['Windows'], $pcSteps('the Rockstar Games Launcher', '"Settings" and then "Redeem code"'),
            'This key is for the Rockstar Games Launcher only, not for Steam or Epic.'],
        'battlenet' => [['Windows'], $pcSteps('the Battle.net app', 'the menu next to your name and choose "Redeem a Code"'),
            'This key is for Battle.net only.'],
        'xbox' => [['Xbox One', 'Xbox Series X|S'], ['Sign in to your Microsoft account on the console or at microsoft.com/redeem.', 'On the console, open the Microsoft Store and choose "Redeem".', 'Type in the 25 character code from your order.', 'The game or credit is added to your account.'],
            'Check the region: a code works only with a Microsoft account from the same region.'],
        'playstation' => [['PlayStation 5'], ['Sign in to your PlayStation account.', 'Open PlayStation Store and choose "Redeem codes" in the menu.', 'Type in the 12 character code from your order.', 'The content downloads to your console.'],
            'The code works only with a PlayStation account from the same region.'],
        'nintendo' => [['Nintendo Switch'], ['Open Nintendo eShop on the console and choose your user.', 'Choose "Enter Code" on the left.', 'Type in the 16 character code from your order.', 'The game downloads to your console.'],
            'The code works only with a Nintendo account from the same region.'],
    ],

    'pc_platforms' => ['steam', 'gog', 'ea', 'ubisoft', 'rockstar', 'battlenet'],

    // developer => publisher. Others publish their own games.
    'publishers' => [
        'FromSoftware' => 'Bandai Namco Entertainment', 'Bandai Namco Studios' => 'Bandai Namco Entertainment',
        'Rockstar North' => 'Rockstar Games', 'Avalanche Software' => 'Warner Bros. Games', 'NetherRealm Studios' => 'Warner Bros. Games',
        'Mojang Studios' => 'Xbox Game Studios', 'Playground Games' => 'Xbox Game Studios', 'Rare' => 'Xbox Game Studios',
        'Relic Entertainment' => 'Xbox Game Studios', 'Asobo Studio' => 'Xbox Game Studios', 'id Software' => 'Bethesda Softworks',
        'EA Vancouver' => 'Electronic Arts', 'Criterion Games' => 'Electronic Arts', 'Codemasters' => 'Electronic Arts',
        'Motive' => 'Electronic Arts', 'DICE' => 'Electronic Arts', 'Maxis' => 'Electronic Arts', 'Hazelight Studios' => 'Electronic Arts',
        'Treyarch' => 'Activision', 'Sledgehammer Games' => 'Activision', 'Ubisoft Montreal' => 'Ubisoft', 'Ubisoft Toronto' => 'Ubisoft',
        'Ubisoft Bordeaux' => 'Ubisoft', 'Firaxis Games' => '2K', 'Gearbox Software' => '2K', 'Creative Assembly' => 'SEGA',
        'Paradox Development Studio' => 'Paradox Interactive', 'Colossal Order' => 'Paradox Interactive',
        'Remedy Entertainment' => 'Epic Games Publishing', 'Game Freak' => 'Nintendo', 'Studio Wildcard' => 'Snail Games',
        'Insomniac Games' => 'Sony Interactive Entertainment', 'Santa Monica Studio' => 'Sony Interactive Entertainment',
        'Polyphony Digital' => 'Sony Interactive Entertainment', 'Supergiant Games' => 'Supergiant Games',
        'Kinetic Games' => 'Kinetic Games', 'Red Barrels' => 'Red Barrels', 'Iron Gate' => 'Coffee Stain Publishing',
    ],

    // More popular games get more languages, in this order.
    'languages' => ['English', 'French', 'German', 'Spanish - Spain', 'Italian', 'Polish', 'Portuguese - Brazil', 'Russian',
        'Japanese', 'Korean', 'Simplified Chinese', 'Turkish'],

    // Released up to this year => operating system, then minimum and recommended processor, memory, graphics. Storage in GB.
    'requirements' => [
        2012 => ['64-bit Windows 7', 8,
            ['Intel Core 2 Duo E6600 / AMD Athlon 64 X2 5000+', '2 GB RAM', 'NVIDIA GeForce 8800 GT / AMD Radeon HD 3870'],
            ['Intel Core i5-750 / AMD Phenom II X4 940', '4 GB RAM', 'NVIDIA GeForce GTX 460 / AMD Radeon HD 5850']],
        2016 => ['64-bit Windows 7 / 64-bit Windows 10', 40,
            ['Intel Core i5-2500K / AMD FX-6300', '6 GB RAM', 'NVIDIA GeForce GTX 660 2 GB / AMD Radeon HD 7850 2 GB'],
            ['Intel Core i7-3770 / AMD FX-8350', '8 GB RAM', 'NVIDIA GeForce GTX 970 4 GB / AMD Radeon R9 290 4 GB']],
        2019 => ['64-bit Windows 10', 60,
            ['Intel Core i5-4460 / AMD Ryzen 3 1200', '8 GB RAM', 'NVIDIA GeForce GTX 960 4 GB / AMD Radeon R9 380 4 GB'],
            ['Intel Core i7-4790 / AMD Ryzen 5 1600', '12 GB RAM', 'NVIDIA GeForce GTX 1060 6 GB / AMD Radeon RX 580 8 GB']],
        2022 => ['64-bit Windows 10', 90,
            ['Intel Core i5-8400 / AMD Ryzen 3 3300X', '12 GB RAM', 'NVIDIA GeForce GTX 1060 6 GB / AMD Radeon RX 580 4 GB'],
            ['Intel Core i7-8700K / AMD Ryzen 5 3600X', '16 GB RAM', 'NVIDIA GeForce RTX 2070 / AMD Radeon RX 6700 XT']],
        9999 => ['64-bit Windows 10 / 64-bit Windows 11', 120,
            ['Intel Core i5-10600 / AMD Ryzen 5 3600', '16 GB RAM', 'NVIDIA GeForce RTX 2060 6 GB / AMD Radeon RX 5700'],
            ['Intel Core i7-12700 / AMD Ryzen 7 5800X', '16 GB RAM', 'NVIDIA GeForce RTX 3070 8 GB / AMD Radeon RX 6800 XT']],
    ],
];
