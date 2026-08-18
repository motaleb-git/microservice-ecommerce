<?php

declare(strict_types=1);

return [

    'order' => [
        'show_url' => env('ORDER_SERVICE_SHOW_URL', 'http://order-service:8000/internal/v1/orders'),
        'status_url' => env('ORDER_SERVICE_STATUS_URL', 'http://order-service:8000/internal/v1/orders'),
    ],

];
