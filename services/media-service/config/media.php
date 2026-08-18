<?php

declare(strict_types=1);

return [
    'disk' => env('MEDIA_DISK', env('FILESYSTEM_DISK', 'public')),
    'public_url' => rtrim((string) env('MEDIA_PUBLIC_URL', env('AWS_URL', '')), '/'),
    'max_kilobytes' => (int) env('MEDIA_MAX_KB', 5120),
    'allowed_mimes' => [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'image/svg+xml',
    ],
    'types' => ['product', 'gallery', 'avatar', 'review', 'other'],
    'variants' => [
        'thumbnail' => 150,
        'medium' => 600,
        'large' => 1200,
    ],
];
