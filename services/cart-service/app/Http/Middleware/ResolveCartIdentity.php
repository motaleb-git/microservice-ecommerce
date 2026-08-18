<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use App\Support\CartContext;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

final class ResolveCartIdentity
{
    public function handle(Request $request, Closure $next): Response
    {
        $authUserId = null;
        $token = $request->bearerToken();

        if ($token !== null) {
            try {
                $response = Http::timeout(5)
                    ->withToken($token)
                    ->post((string) config('auth-service.validate_url'));

                if ($response->successful()) {
                    $authUser = (array) ($response->json('data') ?? []);
                    $authUserId = (string) ($authUser['user_id'] ?? '');
                    $request->attributes->set('auth_user', $authUser);
                }
            } catch (ConnectionException) {
                return ApiResponse::error('Authentication service unavailable.', null, 503);
            }
        }

        $guestToken = $request->headers->get((string) config('cart.guest_token_header', 'X-Guest-Cart-Token'));

        $request->attributes->set('cart_context', new CartContext(
            $authUserId !== '' ? $authUserId : null,
            $guestToken !== null && $guestToken !== '' ? $guestToken : null,
        ));

        return $next($request);
    }
}
