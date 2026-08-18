<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateViaAuthService
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            return ApiResponse::error('Unauthenticated.', null, 401);
        }

        try {
            $response = Http::timeout(5)
                ->withToken($token)
                ->post((string) config('auth-service.validate_url'));

            if (! $response->successful()) {
                return ApiResponse::error('Unauthenticated.', null, 401);
            }

            $request->attributes->set('auth_user', (array) ($response->json('data') ?? []));

            return $next($request);
        } catch (ConnectionException) {
            return ApiResponse::error('Authentication service unavailable.', null, 503);
        }
    }
}
