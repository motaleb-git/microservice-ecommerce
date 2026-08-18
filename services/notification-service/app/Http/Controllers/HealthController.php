<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class HealthController
{
    public function __invoke(): Response
    {
        return ApiResponse::success([
            'service' => 'notification-service',
            'status' => 'ok',
        ], 'Notification service is healthy.');
    }
}
