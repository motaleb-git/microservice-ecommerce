<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function authUserId(Request $request): string
    {
        /** @var array<string, mixed> $authUser */
        $authUser = $request->attributes->get('auth_user', []);

        return (string) ($authUser['user_id'] ?? '');
    }

    protected function profileForRequest(Request $request): Profile
    {
        return Profile::query()->where('auth_user_id', $this->authUserId($request))->firstOrFail();
    }

    protected function ensureOwnership(Request $request, string $ownerAuthUserId): ?\Symfony\Component\HttpFoundation\Response
    {
        if ($this->authUserId($request) !== $ownerAuthUserId) {
            return ApiResponse::error('Forbidden.', null, 403);
        }

        return null;
    }
}
