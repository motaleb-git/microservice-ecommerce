<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EmailVerification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class EmailVerificationService
{
    public function createVerification(User $user): string
    {
        EmailVerification::query()
            ->where('user_id', $user->id)
            ->whereNull('verified_at')
            ->delete();

        $plainToken = Str::random(64);

        EmailVerification::query()->create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addSeconds((int) config('auth-service.email_verification.ttl', 86400)),
        ]);

        Log::info('Email verification token created', [
            'user_id' => $user->id,
            'email' => $user->email,
            'token' => $plainToken,
        ]);

        return $plainToken;
    }

    public function verify(string $email, string $token): User
    {
        $user = User::query()->where('email', $email)->firstOrFail();

        $verification = EmailVerification::query()
            ->where('user_id', $user->id)
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($verification === null) {
            throw ValidationException::withMessages([
                'token' => ['Invalid or expired verification token.'],
            ]);
        }

        $verification->update(['verified_at' => now()]);
        $user->update(['email_verified_at' => now()]);

        return $user->fresh();
    }

    public function resend(User $user): string
    {
        return $this->createVerification($user);
    }
}
