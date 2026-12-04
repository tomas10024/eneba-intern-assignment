<?php

return [

    // Decision 146: "simulated" or "stripe". Only new orders follow a change.
    'provider' => env('PAYMENT_PROVIDER', 'simulated'),

    'simulated' => [
        // Signs the messages of the simulated provider. Format: "base64:" and 32 random bytes.
        'webhook_secret' => env('SIMULATED_PAYMENT_SECRET'),
    ],

    'stripe' => [
        // Test mode only: "sk_test_…" or "rk_test_…". A live key is refused.
        'secret_key' => env('STRIPE_SECRET_KEY'),
        // From the webhook endpoint in Stripe's dashboard: "whsec_…".
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

];
