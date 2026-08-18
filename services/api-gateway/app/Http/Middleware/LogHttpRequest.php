<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class LogHttpRequest
{
    /**
     * @var list<string>
     */
    private const SKIP = ['health', 'metrics', 'up'];

    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);

        /** @var Response $response */
        $response = $next($request);

        if (in_array($request->path(), self::SKIP, true)) {
            return $response;
        }

        Log::info('http.request', [
            'service' => 'api-gateway',
            'method' => $request->method(),
            'path' => '/'.$request->path(),
            'status' => $response->getStatusCode(),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'correlation_id' => $request->attributes->get('correlation_id'),
            'request_id' => $request->attributes->get('request_id'),
        ]);

        return $response;
    }
}
