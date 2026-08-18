<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RefreshTokenRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\SendOtpRequest;
use App\Http\Requests\VerifyEmailRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Http\Resources\AuthTokenResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use App\Services\EmailVerificationService;
use App\Services\OtpService;
use App\Services\PasswordResetService;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly PasswordResetService $passwordResetService,
        private readonly EmailVerificationService $emailVerificationService,
        private readonly OtpService $otpService,
    ) {}

    public function register(RegisterRequest $request): Response
    {
        $result = $this->authService->register(
            $request->validated(),
            $request->ip(),
            $request->userAgent(),
        );

        return ApiResponse::success([
            'user' => new UserResource($result['user']),
            'tokens' => new AuthTokenResource($result['tokens']),
        ], 'Registration successful.', null, 201);
    }

    public function login(LoginRequest $request): Response
    {
        $result = $this->authService->login(
            $request->validated(),
            $request->ip(),
            $request->userAgent(),
        );

        return ApiResponse::success([
            'user' => new UserResource($result['user']),
            'tokens' => new AuthTokenResource($result['tokens']),
        ], 'Login successful.');
    }

    public function logout(Request $request): Response
    {
        $this->authService->logout(
            $request->bearerToken(),
            $request->input('refresh_token'),
        );

        return ApiResponse::success(null, 'Logout successful.');
    }

    public function refresh(RefreshTokenRequest $request): Response
    {
        try {
            $result = $this->authService->refresh(
                $request->validated('refresh_token'),
                $request->ip(),
                $request->userAgent(),
            );
        } catch (AuthenticationException $exception) {
            return ApiResponse::error($exception->getMessage(), null, 401);
        }

        return ApiResponse::success([
            'user' => new UserResource($result['user']),
            'tokens' => new AuthTokenResource($result['tokens']),
        ], 'Token refreshed successfully.');
    }

    public function verifyEmail(VerifyEmailRequest $request): Response
    {
        $user = $this->emailVerificationService->verify(
            $request->validated('email'),
            $request->validated('token'),
        );

        return ApiResponse::success([
            'user' => new UserResource($user),
        ], 'Email verified successfully.');
    }

    public function resendVerification(Request $request): Response
    {
        /** @var array<string, mixed> $authUser */
        $authUser = $request->attributes->get('auth_user', []);
        $user = User::query()->findOrFail((string) ($authUser['sub'] ?? ''));

        $this->emailVerificationService->resend($user);

        return ApiResponse::success(null, 'Verification email resent.');
    }

    public function forgotPassword(ForgotPasswordRequest $request): Response
    {
        $this->passwordResetService->sendResetLink($request->validated('email'));

        return ApiResponse::success(null, 'If the email exists, a reset link has been sent.');
    }

    public function resetPassword(ResetPasswordRequest $request): Response
    {
        $this->authService->resetPassword(
            $request->validated('email'),
            $request->validated('token'),
            $request->validated('password'),
        );

        return ApiResponse::success(null, 'Password reset successful.');
    }

    public function sendOtp(SendOtpRequest $request): Response
    {
        $this->otpService->send(
            $request->validated('identifier'),
            $request->validated('purpose'),
        );

        return ApiResponse::success(null, 'OTP sent successfully.');
    }

    public function verifyOtp(VerifyOtpRequest $request): Response
    {
        $this->otpService->verify(
            $request->validated('identifier'),
            $request->validated('purpose'),
            $request->validated('code'),
        );

        return ApiResponse::success(null, 'OTP verified successfully.');
    }
}
