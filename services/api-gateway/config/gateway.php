<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Downstream Microservice URLs
    |--------------------------------------------------------------------------
    |
    | Base URLs for each microservice on the Docker network.
    | Override via environment variables for local/host development.
    |
    */

    'services' => [
        'auth-service' => env('AUTH_SERVICE_URL', 'http://auth-service:8000'),
        'user-service' => env('USER_SERVICE_URL', 'http://user-service:8000'),
        'catalog-service' => env('CATALOG_SERVICE_URL', 'http://catalog-service:8000'),
        'inventory-service' => env('INVENTORY_SERVICE_URL', 'http://inventory-service:8000'),
        'cart-service' => env('CART_SERVICE_URL', 'http://cart-service:8000'),
        'order-service' => env('ORDER_SERVICE_URL', 'http://order-service:8000'),
        'payment-service' => env('PAYMENT_SERVICE_URL', 'http://payment-service:8000'),
        'shipping-service' => env('SHIPPING_SERVICE_URL', 'http://shipping-service:8000'),
        'coupon-service' => env('COUPON_SERVICE_URL', 'http://coupon-service:8000'),
        'review-service' => env('REVIEW_SERVICE_URL', 'http://review-service:8000'),
        'search-service' => env('SEARCH_SERVICE_URL', 'http://search-service:8000'),
        'media-service' => env('MEDIA_SERVICE_URL', 'http://media-service:8000'),
        'analytics-service' => env('ANALYTICS_SERVICE_URL', 'http://analytics-service:8000'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Route Prefix to Service Mapping
    |--------------------------------------------------------------------------
    |
    | First URL segment after /api/v1/ determines the target service.
    |
    */

    'routes' => [
        'auth' => 'auth-service',
        'users' => 'user-service',
        'products' => 'catalog-service',
        'categories' => 'catalog-service',
        'brands' => 'catalog-service',
        'inventory' => 'inventory-service',
        'cart' => 'cart-service',
        'orders' => 'order-service',
        'payments' => 'payment-service',
        'shipping' => 'shipping-service',
        'coupons' => 'coupon-service',
        'reviews' => 'review-service',
        'search' => 'search-service',
        'media' => 'media-service',
        'analytics' => 'analytics-service',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Policy
    |--------------------------------------------------------------------------
    |
    | public  - no token required
    | optional - token forwarded if present
    | required - Bearer token required (validated in Phase 4)
    | admin   - Bearer token + admin role (validated in Phase 4)
    |
    */

    'auth' => [
        'public' => [
            'auth/register',
            'auth/login',
            'auth/refresh',
            'auth/password/forgot',
            'auth/password/reset',
            'auth/email/verify',
            'auth/otp/send',
            'auth/otp/verify',
            'products',
            'products/*',
            'categories',
            'categories/*',
            'brands',
            'brands/*',
            'search',
            'search/*',
            'cart',
            'cart/*',
            'coupons/validate',
            'reviews',
            'reviews/products/*',
        ],
        'admin' => [
            'analytics',
            'analytics/*',
            'inventory',
            'inventory/*',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    */

    'rate_limit' => [
        'max_attempts' => (int) env('GATEWAY_RATE_LIMIT', 120),
        'decay_seconds' => (int) env('GATEWAY_RATE_LIMIT_DECAY', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Auth Service (JWT validation - Phase 4)
    |--------------------------------------------------------------------------
    */

    'auth_service' => [
        'validate_url' => env('AUTH_SERVICE_VALIDATE_URL', 'http://auth-service:8000/internal/v1/tokens/validate'),
        'enabled' => (bool) env('GATEWAY_JWT_VALIDATION', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Proxy Settings
    |--------------------------------------------------------------------------
    */

    'proxy' => [
        'timeout' => (int) env('GATEWAY_PROXY_TIMEOUT', 30),
        'connect_timeout' => (int) env('GATEWAY_PROXY_CONNECT_TIMEOUT', 5),
    ],

];
