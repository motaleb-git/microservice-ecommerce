<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class HealthController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $checks = [
            'app' => 'ok',
            'database' => $this->checkDatabase(),
        ];

        $healthy = ! in_array('failed', $checks, true);

        return ApiResponse::success([
            'service' => 'user-service',
            'status' => $healthy ? 'healthy' : 'degraded',
            'checks' => $checks,
        ], $healthy ? 'User service is healthy.' : 'User service is degraded.', null, $healthy ? 200 : 503);
    }

    private function checkDatabase(): string
    {
        try {
            DB::connection()->getPdo();

            return 'ok';
        } catch (\Throwable) {
            return 'failed';
        }
    }
}
