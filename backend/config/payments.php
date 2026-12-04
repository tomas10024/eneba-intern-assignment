<?php

return [

    'simulated' => [
        // Signs the messages of the simulated provider. Format: "base64:" and 32 random bytes.
        'webhook_secret' => env('SIMULATED_PAYMENT_SECRET'),
    ],

];
