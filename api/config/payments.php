<?php

return [
    /*
     * Which gateway takes online payments:
     *  - fake:     a pretend checkout page served by this API, for local
     *              development and tests. Never use it in production.
     *  - paymongo: PayMongo's hosted checkout (GCash, Maya, QR Ph, cards).
     */
    'gateway' => env('PAYMENT_GATEWAY', 'fake'),

    'paymongo' => [
        'secret_key' => env('PAYMONGO_SECRET_KEY'),
        // From the webhook you register (php artisan payments:paymongo-webhook <url>).
        'webhook_secret' => env('PAYMONGO_WEBHOOK_SECRET'),
        'url' => env('PAYMONGO_URL', 'https://api.paymongo.com'),
        // QR Ph refunds go through their own host.
        'qrph_refunds_url' => env('PAYMONGO_QRPH_REFUNDS_URL', 'https://refunds-api.paymongo.com'),
        // Shown on the checkout page; check your PayMongo dashboard for the methods enabled on your account.
        'payment_methods' => array_values(array_filter(explode(',', env('PAYMONGO_PAYMENT_METHODS', 'gcash,paymaya,qrph,card')))),
    ],

    /*
     * Where the checkout page may send the customer back to (the app). Custom
     * app schemes are always allowed; web addresses only on these hosts.
     */
    'return_schemes' => ['celestialcourts', 'exp', 'exps'],
    'return_hosts' => array_values(array_filter(explode(',', env('PAYMENT_RETURN_HOSTS', 'localhost,127.0.0.1')))),
];
