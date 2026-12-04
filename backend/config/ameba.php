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

];
