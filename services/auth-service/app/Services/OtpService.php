<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class OtpService
{
    public function send(string $identifier, string $purpose, ?User $user = null): string
    {
        $code = $this->generateCode();

        OtpCode::query()
            ->where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->delete();

        OtpCode::query()->create([
            'user_id' => $user?->id,
            'identifier' => $identifier,
            'purpose' => $purpose,
            'code_hash' => hash('sha256', $code),
            'expires_at' => now()->addSeconds((int) config('auth-service.otp.ttl', 600)),
        ]);

        Log::info('OTP code generated', [
            'identifier' => $identifier,
            'purpose' => $purpose,
            'code' => $code,
        ]);

        return $code;
    }

    public function verify(string $identifier, string $purpose, string $code): void
    {
        $otp = OtpCode::query()
            ->where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if ($otp === null) {
            throw ValidationException::withMessages([
                'code' => ['Invalid or expired OTP code.'],
            ]);
        }

        if ($otp->attempts >= (int) config('auth-service.otp.max_attempts', 5)) {
            throw ValidationException::withMessages([
                'code' => ['Too many OTP verification attempts.'],
            ]);
        }

        if (! hash_equals($otp->code_hash, hash('sha256', $code))) {
            $otp->increment('attempts');

            throw ValidationException::withMessages([
                'code' => ['Invalid or expired OTP code.'],
            ]);
        }

        $otp->update([
            'verified_at' => now(),
        ]);
    }

    private function generateCode(): string
    {
        $length = (int) config('auth-service.otp.length', 6);
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }
}
