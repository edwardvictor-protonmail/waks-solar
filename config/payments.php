<?php

return [
    'provider' => env('PAYMENT_PROVIDER', 'sandbox'),
    'collection_enabled' => (bool) env('PAYMENT_COLLECTION_ENABLED', false),
    'sandbox' => [
        'enabled' => (bool) env('PAYMENT_SANDBOX_ENABLED', false),
        'webhook_secret' => env('PAYMENT_SANDBOX_WEBHOOK_SECRET'),
    ],
];
