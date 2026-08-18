<?php

declare(strict_types=1);

return [

    'login' => [
        'max_attempts' => (int) env('AUTH_LOGIN_MAX_ATTEMPTS', 5),
        'decay_seconds' => (int) env('AUTH_LOGIN_DECAY_SECONDS', 60),
    ],

    'otp' => [
        'length' => (int) env('AUTH_OTP_LENGTH', 6),
        'ttl' => (int) env('AUTH_OTP_TTL', 600),
        'max_attempts' => (int) env('AUTH_OTP_MAX_ATTEMPTS', 5),
    ],

    'password_reset' => [
        'ttl' => (int) env('AUTH_PASSWORD_RESET_TTL', 3600),
    ],

    'email_verification' => [
        'ttl' => (int) env('AUTH_EMAIL_VERIFICATION_TTL', 86400),
    ],

];
