<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RefreshToken;
use App\Models\User;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use stdClass;
use UnexpectedValueException;

final class TokenService
{
    /**
     * @return array{access_token: string, refresh_token: string, token_type: string, expires_in: int}
     */
    public function issueTokenPair(User $user, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $accessToken = $this->generateAccessToken($user);
        $refreshToken = $this->createRefreshToken($user, $ipAddress, $userAgent);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('jwt.access_ttl', 3600),
        ];
    }

    public function generateAccessToken(User $user): string
    {
        $user->loadMissing('roles.permissions');

        $now = time();

        $payload = [
            'iss' => (string) config('jwt.issuer'),
            'sub' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'roles' => $user->roleNames(),
            'permissions' => $user->permissionNames(),
            'iat' => $now,
            'exp' => $now + (int) config('jwt.access_ttl', 3600),
        ];

        return JWT::encode($payload, (string) config('jwt.secret'), (string) config('jwt.algorithm', 'HS256'));
    }

    public function createRefreshToken(User $user, ?string $ipAddress = null, ?string $userAgent = null): string
    {
        $plainToken = Str::random(64);

        RefreshToken::query()->create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addSeconds((int) config('jwt.refresh_ttl', 604800)),
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);

        return $plainToken;
    }

    /**
     * @return array{valid: bool, payload?: array<string, mixed>, error?: string}
     */
    public function validateAccessToken(string $token): array
    {
        if ($this->isBlacklisted($token)) {
            return ['valid' => false, 'error' => 'Token has been revoked.'];
        }

        try {
            $decoded = JWT::decode(
                $token,
                new Key((string) config('jwt.secret'), (string) config('jwt.algorithm', 'HS256')),
            );

            return [
                'valid' => true,
                'payload' => $this->normalizePayload($decoded),
            ];
        } catch (ExpiredException) {
            return ['valid' => false, 'error' => 'Token has expired.'];
        } catch (SignatureInvalidException|UnexpectedValueException $exception) {
            return ['valid' => false, 'error' => $exception->getMessage()];
        }
    }

    public function revokeAccessToken(string $token): void
    {
        $validation = $this->validateAccessToken($token);

        if (! ($validation['valid'] ?? false)) {
            return;
        }

        $payload = $validation['payload'] ?? [];
        $expiresAt = (int) ($payload['exp'] ?? time());
        $ttl = max(1, $expiresAt - time());

        Cache::put($this->blacklistKey($token), true, $ttl);
    }

    public function revokeRefreshToken(string $plainToken): void
    {
        RefreshToken::query()
            ->where('token_hash', hash('sha256', $plainToken))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function findValidRefreshToken(string $plainToken): ?RefreshToken
    {
        $token = RefreshToken::query()
            ->where('token_hash', hash('sha256', $plainToken))
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        return $token instanceof RefreshToken && $token->isValid() ? $token : null;
    }

    private function isBlacklisted(string $token): bool
    {
        return Cache::has($this->blacklistKey($token));
    }

    private function blacklistKey(string $token): string
    {
        return (string) config('jwt.blacklist_prefix').hash('sha256', $token);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizePayload(stdClass $decoded): array
    {
        return json_decode(json_encode($decoded, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
