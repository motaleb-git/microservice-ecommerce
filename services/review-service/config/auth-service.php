<?php

declare(strict_types=1);

return [

    'validate_url' => env('AUTH_SERVICE_VALIDATE_URL', 'http://auth-service:8000/internal/v1/tokens/validate'),

    'admin_roles' => array_filter(array_map('trim', explode(',', (string) env('AUTH_ADMIN_ROLES', 'admin')))),

];
