<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\PrometheusMetrics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RecordHttpMetrics
{
    public function __construct(
        private readonly PrometheusMetrics $metrics,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);

        /** @var Response $response */
        $response = $next($request);

        $this->metrics->observeHttp(
            $request->getMethod(),
            $this->pathGroup($request),
            $response->getStatusCode(),
            microtime(true) - $started,
        );

        return $response;
    }

    private function pathGroup(Request $request): string
    {
        $path = trim($request->path(), '/');
        if ($path === '' || $path === 'api/v1') {
            return 'root';
        }

        $parts = explode('/', $path);
        if (($parts[0] ?? '') === 'api' && ($parts[1] ?? '') === 'v1') {
            $group = $parts[2] ?? 'root';

            return preg_replace('/[^a-z0-9_-]/i', '', $group) ?: 'other';
        }

        $group = $parts[0] ?? 'other';

        return preg_replace('/[^a-z0-9_-]/i', '', $group) ?: 'other';
    }
}
