<?php

declare(strict_types=1);

return [

    'checkout_base_url' => env('PAYMENT_CHECKOUT_BASE_URL', 'https://checkout.local/pay'),

    'simulate_failures' => (bool) env('PAYMENT_SIMULATE_FAILURES', false),

    'order' => [
        'show_url' => env('ORDER_SERVICE_SHOW_URL', 'http://order-service:8000/internal/v1/orders'),
        'status_url' => env('ORDER_SERVICE_STATUS_URL', 'http://order-service:8000/internal/v1/orders'),
    ],

    'webhooks' => [
        'stripe_secret' => env('STRIPE_WEBHOOK_SECRET', 'local-webhook-secret'),
        'paypal_secret' => env('PAYPAL_WEBHOOK_SECRET', 'local-webhook-secret'),
        'sslcommerz_secret' => env('SSLCOMMERZ_WEBHOOK_SECRET', 'local-webhook-secret'),
    ],

];
