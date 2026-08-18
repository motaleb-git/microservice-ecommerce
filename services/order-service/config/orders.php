<?php

declare(strict_types=1);

return [

    'cart' => [
        'show_url' => env('CART_SERVICE_SHOW_URL', 'http://cart-service:8000/internal/v1/carts'),
        'checkout_url' => env('CART_SERVICE_CHECKOUT_URL', 'http://cart-service:8000/internal/v1/carts'),
    ],

    'catalog' => [
        'price_url' => env('CATALOG_SERVICE_PRICE_URL', 'http://catalog-service:8000/internal/v1/products'),
    ],

    'inventory' => [
        'reserve_url' => env('INVENTORY_SERVICE_RESERVE_URL', 'http://inventory-service:8000/internal/v1/stock/reserve'),
        'release_url' => env('INVENTORY_SERVICE_RELEASE_URL', 'http://inventory-service:8000/internal/v1/stock/release'),
    ],

    'user' => [
        'default_address_url' => env('USER_SERVICE_DEFAULT_ADDRESS_URL', 'http://user-service:8000/internal/v1/users'),
    ],

];
