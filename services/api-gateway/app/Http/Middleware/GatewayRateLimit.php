<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use App\Services\GatewayRouter;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class GatewayRateLimit
{
    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly GatewayRouter $router,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $maxAttempts = (int) config('gateway.rate_limit.max_attempts', 120);
        $decaySeconds = (int) config('gateway.rate_limit.decay_seconds', 60);

        $key = $this->resolveKey($request);

        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            $retryAfter = $this->limiter->availableIn($key);

            return ApiResponse::error('Too many requests.', null, 429)
                ->withHeaders([
                    'Retry-After' => (string) $retryAfter,
                    'X-RateLimit-Limit' => (string) $maxAttempts,
                    'X-RateLimit-Remaining' => '0',
                ]);
        }

        $this->limiter->hit($key, $decaySeconds);

        /** @var Response $response */
        $response = $next($request);

        $remaining = max(0, $maxAttempts - $this->limiter->attempts($key));

        $response->headers->set('X-RateLimit-Limit', (string) $maxAttempts);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);

        return $response;
    }

    private function resolveKey(Request $request): string
    {
        $userKey = $request->bearerToken() ?: $request->ip();

        $path = trim($request->path(), '/');
        $prefix = explode('/', str_replace('api/v1/', '', $path))[0] ?? 'gateway';

        return sprintf('gateway:%s:%s', $prefix, sha1((string) $userKey));
    }
}
