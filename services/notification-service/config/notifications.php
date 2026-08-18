<?php

declare(strict_types=1);

return [

    'admin_user_id' => env('NOTIFICATION_ADMIN_USER_ID'),
    'admin_email' => env('NOTIFICATION_ADMIN_EMAIL', 'admin@example.com'),

    'user' => [
        'profile_url' => env('USER_SERVICE_PROFILE_URL', 'http://user-service:8000/internal/v1/users'),
    ],

];
