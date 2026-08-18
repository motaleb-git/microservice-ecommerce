<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var array<string, mixed> $authUser */
        $authUser = $request->attributes->get('auth_user', []);
        $roles = (array) ($authUser['roles'] ?? []);
        $allowedRoles = (array) config('auth-service.admin_roles', ['admin']);

        if (array_intersect($allowedRoles, $roles) === []) {
            return ApiResponse::error('Forbidden.', null, 403);
        }

        return $next($request);
    }
}
