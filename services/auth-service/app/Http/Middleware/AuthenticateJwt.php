<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use App\Services\TokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateJwt
{
    public function __construct(
        private readonly TokenService $tokenService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            return ApiResponse::error('Unauthenticated.', null, 401);
        }

        $validation = $this->tokenService->validateAccessToken($token);

        if (! ($validation['valid'] ?? false)) {
            return ApiResponse::error('Unauthenticated.', null, 401);
        }

        $request->attributes->set('auth_user', $validation['payload'] ?? []);

        return $next($request);
    }
}
