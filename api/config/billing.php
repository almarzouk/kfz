<?php

return [
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'fake' => env('STRIPE_FAKE', false),
    ],
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),
    'price_ids' => [
        'starter' => [
            'monthly' => env('STRIPE_PRICE_STARTER_MONTHLY'),
            'yearly' => env('STRIPE_PRICE_STARTER_YEARLY'),
        ],
        'professional' => [
            'monthly' => env('STRIPE_PRICE_PROFESSIONAL_MONTHLY'),
            'yearly' => env('STRIPE_PRICE_PROFESSIONAL_YEARLY'),
        ],
        'enterprise' => [
            'monthly' => env('STRIPE_PRICE_ENTERPRISE_MONTHLY'),
            'yearly' => env('STRIPE_PRICE_ENTERPRISE_YEARLY'),
        ],
    ],
];
