<?php

declare(strict_types=1);

return [

    'auto_approve' => (bool) env('REVIEWS_AUTO_APPROVE', false),

    'catalog' => [
        'product_url' => env('CATALOG_SERVICE_PRODUCT_URL', 'http://catalog-service:8000/internal/v1/products'),
    ],

    'order' => [
        'user_orders_url' => env('ORDER_SERVICE_USER_ORDERS_URL', 'http://order-service:8000/internal/v1/users'),
    ],

];
