<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class HealthController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $checks = [
            'app' => 'ok',
            'redis' => $this->checkRedis(),
        ];

        $healthy = collect($checks)->every(
            static fn (string $status): bool => in_array($status, ['ok', 'skipped'], true)
        );

        return ApiResponse::success([
            'service' => 'api-gateway',
            'status' => $healthy ? 'healthy' : 'degraded',
            'checks' => $checks,
        ], $healthy ? 'API Gateway is healthy.' : 'API Gateway is degraded.', null, $healthy ? 200 : 503);
    }

    private function checkRedis(): string
    {
        if (config('cache.default') !== 'redis') {
            return 'skipped';
        }

        try {
            Redis::connection()->ping();

            return 'ok';
        } catch (Throwable) {
            return 'failed';
        }
    }
}
