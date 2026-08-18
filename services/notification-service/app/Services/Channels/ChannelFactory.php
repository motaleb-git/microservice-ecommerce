<?php

declare(strict_types=1);

namespace App\Services\Channels;

use App\Models\Notification;
use InvalidArgumentException;

final class ChannelFactory
{
    public function make(string $channel): NotificationChannel
    {
        return match ($channel) {
            Notification::CHANNEL_EMAIL => new EmailChannel,
            Notification::CHANNEL_SMS => new SmsChannel,
            Notification::CHANNEL_PUSH => new PushChannel,
            Notification::CHANNEL_IN_APP => new InAppChannel,
            default => throw new InvalidArgumentException("Unsupported notification channel [{$channel}]."),
        };
    }
}
