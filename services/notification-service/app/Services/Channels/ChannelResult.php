<?php

declare(strict_types=1);

namespace App\Services\Channels;

use App\Models\Notification;

final class ChannelResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly bool $success,
        public readonly string $provider,
        public readonly ?string $providerMessageId = null,
        public readonly ?string $errorMessage = null,
        public readonly array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function success(string $provider, ?string $providerMessageId = null, array $raw = []): self
    {
        return new self(true, $provider, $providerMessageId, null, $raw);
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    public static function failure(string $provider, string $errorMessage, array $raw = []): self
    {
        return new self(false, $provider, null, $errorMessage, $raw);
    }
}
