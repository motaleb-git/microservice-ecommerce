<?php

declare(strict_types=1);

return [

    'driver' => env('SEARCH_DRIVER', 'opensearch'),

    'opensearch' => [
        'url' => env('OPENSEARCH_URL', 'http://opensearch:9200'),
        'index' => env('OPENSEARCH_INDEX', 'products'),
    ],

];
