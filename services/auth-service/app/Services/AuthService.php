<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\PasswordResetCompleted;
use App\Events\UserRegistered;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class AuthService
{
    public function __construct(
        private readonly TokenService $tokenService,
        private readonly EmailVerificationService $emailVerificationService,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string}  $data
     * @return array{user: User, tokens: array<string, mixed>}
     */
    public function register(array $data, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $customerRole = Role::query()->where('name', 'customer')->firstOrFail();
            $user->roles()->attach($customerRole->id);

            return $user->load('roles');
        });

        $this->emailVerificationService->createVerification($user);

        event(new UserRegistered($user));

        return [
            'user' => $user,
            'tokens' => $this->tokenService->issueTokenPair($user, $ipAddress, $userAgent),
        ];
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{user: User, tokens: array<string, mixed>}
     */
    public function login(array $credentials, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $key = 'auth-login:'.$credentials['email'].'|'.($ipAddress ?? 'unknown');

        if (RateLimiter::tooManyAttempts($key, (int) config('auth-service.login.max_attempts', 5))) {
            throw ValidationException::withMessages([
                'email' => ['Too many login attempts. Please try again later.'],
            ]);
        }

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password) || ! $user->is_active) {
            RateLimiter::hit($key, (int) config('auth-service.login.decay_seconds', 60));

            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        RateLimiter::clear($key);

        $user->load('roles');

        return [
            'user' => $user,
            'tokens' => $this->tokenService->issueTokenPair($user, $ipAddress, $userAgent),
        ];
    }

    public function logout(?string $accessToken, ?string $refreshToken): void
    {
        if ($accessToken !== null) {
            $this->tokenService->revokeAccessToken($accessToken);
        }

        if ($refreshToken !== null) {
            $this->tokenService->revokeRefreshToken($refreshToken);
        }
    }

    /**
     * @return array{user: User, tokens: array<string, mixed>}
     */
    public function refresh(string $refreshToken, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $storedToken = $this->tokenService->findValidRefreshToken($refreshToken);

        if ($storedToken === null) {
            throw new AuthenticationException('Invalid refresh token.');
        }

        $this->tokenService->revokeRefreshToken($refreshToken);

        $user = $storedToken->user()->with('roles')->firstOrFail();

        return [
            'user' => $user,
            'tokens' => $this->tokenService->issueTokenPair($user, $ipAddress, $userAgent),
        ];
    }

    public function resetPassword(string $email, string $token, string $password): void
    {
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if ($record === null || ! hash_equals($record->token, hash('sha256', $token))) {
            throw ValidationException::withMessages([
                'token' => ['Invalid or expired password reset token.'],
            ]);
        }

        $createdAt = $record->created_at ? strtotime((string) $record->created_at) : 0;
        $ttl = (int) config('auth-service.password_reset.ttl', 3600);

        if ($createdAt + $ttl < time()) {
            throw ValidationException::withMessages([
                'token' => ['Invalid or expired password reset token.'],
            ]);
        }

        $user = User::query()->where('email', $email)->firstOrFail();
        $user->update(['password' => $password]);

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        event(new PasswordResetCompleted($user));
    }
}
