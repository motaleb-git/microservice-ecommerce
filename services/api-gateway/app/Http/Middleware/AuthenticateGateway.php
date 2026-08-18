<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\GatewayRouter;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateGateway
{
    public function __construct(
        private readonly GatewayRouter $router,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $gatewayPath = (string) ($request->route('path') ?? $this->resolveGatewayPath($request));

        if ($this->router->resolve($gatewayPath) === null) {
            return $next($request);
        }

        $policy = $this->router->authPolicy($gatewayPath);

        if ($policy === 'public') {
            return $next($request);
        }

        $token = $request->bearerToken();

        if ($token === null) {
            return ApiResponse::error('Unauthenticated.', null, 401);
        }

        if (config('gateway.auth_service.enabled', false)) {
            $authUser = $this->validateToken($token);

            if ($authUser instanceof Response) {
                return $authUser;
            }

            $request->attributes->set('auth_user', $authUser);

            if ($policy === 'admin' && ! $this->hasAdminAccess($authUser)) {
                return ApiResponse::error('Forbidden.', null, 403);
            }
        }

        return $next($request);
    }

    private function resolveGatewayPath(Request $request): string
    {
        $path = trim($request->path(), '/');

        return str_starts_with($path, 'api/v1/')
            ? substr($path, strlen('api/v1/'))
            : $path;
    }

    /**
     * @return array<string, mixed>|Response
     */
    private function validateToken(string $token): array|Response
    {
        try {
            $response = Http::timeout(5)
                ->withToken($token)
                ->post((string) config('gateway.auth_service.validate_url'));

            if ($response->successful()) {
                return (array) ($response->json('data') ?? []);
            }

            return ApiResponse::error('Unauthenticated.', null, 401);
        } catch (ConnectionException) {
            return ApiResponse::error('Authentication service unavailable.', null, 503);
        }
    }

    /**
     * @param  array<string, mixed>  $authUser
     */
    private function hasAdminAccess(array $authUser): bool
    {
        $roles = $authUser['roles'] ?? [];

        if (! is_array($roles)) {
            return false;
        }

        return count(array_intersect($roles, ['admin', 'manager'])) > 0;
    }
}
