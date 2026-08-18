<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class UserAuthorizationController extends Controller
{
    public function roles(string $id): Response
    {
        $user = User::query()->with('roles')->findOrFail($id);

        return ApiResponse::success([
            'user_id' => $user->id,
            'roles' => $user->roleNames(),
        ], 'User roles fetched successfully.');
    }

    public function permissions(string $id): Response
    {
        $user = User::query()->with('roles.permissions')->findOrFail($id);

        return ApiResponse::success([
            'user_id' => $user->id,
            'permissions' => $user->permissionNames(),
        ], 'User permissions fetched successfully.');
    }
}
