<?php

return [

    // Decision 48: every buyer is in Lithuania. A region is usable when it contains this country.
    'buyer_country' => 'LT',

    // Decision 150: the shared demo buyer. The password is public on purpose: the account holds only fake keys.
    'demo' => ['email' => 'demo@example.com', 'password' => 'ameba-demo-2026'],

    'reservation_minutes' => 10,

    // The provider ends the payment by itself after this time, as a backup.
    'payment_session_minutes' => 30,

    // Decision 39.
    'max_per_offer' => 5,
    'max_per_order' => 10,

    // Decision 132: search results are kept in files on the server, not in Postgres.
    'search_cache_store' => env('SEARCH_CACHE_STORE', 'file'),

];
