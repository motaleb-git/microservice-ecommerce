<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TokenService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class TokenValidationController extends Controller
{
    public function __construct(
        private readonly TokenService $tokenService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            return ApiResponse::error('Unauthenticated.', null, 401);
        }

        $validation = $this->tokenService->validateAccessToken($token);

        if (! ($validation['valid'] ?? false)) {
            return ApiResponse::error('Unauthenticated.', null, 401);
        }

        $payload = $validation['payload'] ?? [];
        $user = User::query()->with('roles.permissions')->find((string) ($payload['sub'] ?? ''));

        if ($user === null || ! $user->is_active) {
            return ApiResponse::error('Unauthenticated.', null, 401);
        }

        return ApiResponse::success([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'roles' => $user->roleNames(),
            'permissions' => $user->permissionNames(),
        ], 'Token is valid.');
    }
}
