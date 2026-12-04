<?php

return [

    // Decision 48: every buyer is in Lithuania. A region is usable when it contains this country.
    'buyer_country' => 'LT',

    'reservation_minutes' => 10,

    // The provider ends the payment by itself after this time, as a backup.
    'payment_session_minutes' => 30,

    // Decision 39.
    'max_per_offer' => 5,
    'max_per_order' => 10,

    // Decision 132: search results are kept in files on the server, not in Postgres.
    'search_cache_store' => env('SEARCH_CACHE_STORE', 'file'),

];
