<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireIdempotencyKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->headers->get('Idempotency-Key');

        if ($key === null || trim($key) === '') {
            return ApiResponse::error('Idempotency-Key header is required.', null, 422);
        }

        $request->attributes->set('idempotency_key', trim($key));

        return $next($request);
    }
}
