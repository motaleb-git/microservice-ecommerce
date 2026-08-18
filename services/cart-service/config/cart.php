<?php

declare(strict_types=1);

return [

    'guest_ttl_seconds' => (int) env('CART_GUEST_TTL', 604800),
    'guest_token_header' => 'X-Guest-Cart-Token',
    'currency' => env('CART_CURRENCY', 'USD'),
    'tax_rate' => (float) env('CART_TAX_RATE', 0),

    'catalog' => [
        'product_url' => env('CATALOG_SERVICE_PRODUCT_URL', 'http://catalog-service:8000/internal/v1/products'),
    ],

    'inventory' => [
        'check_url' => env('INVENTORY_SERVICE_CHECK_URL', 'http://inventory-service:8000/internal/v1/stock/check'),
    ],

    'coupon' => [
        'validate_url' => env('COUPON_SERVICE_VALIDATE_URL', 'http://coupon-service:8000/internal/v1/coupons/validate'),
    ],

];
