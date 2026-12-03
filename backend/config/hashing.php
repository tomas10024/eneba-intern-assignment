<?php

return [

    'driver' => 'bcrypt',

    'bcrypt' => [
        // Cost 10 takes about half a second on the small free server, 12 almost two (decision 92).
        'rounds' => env('BCRYPT_ROUNDS', 10),
        'verify' => true,
        // Bcrypt ignores everything after 72 bytes, so longer passwords are refused.
        'limit' => 72,
    ],

    'rehash_on_login' => true,

];
