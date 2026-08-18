<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function authUserId(Request $request): string
    {
        /** @var array<string, mixed> $authUser */
        $authUser = $request->attributes->get('auth_user', []);

        return (string) ($authUser['user_id'] ?? '');
    }
}
