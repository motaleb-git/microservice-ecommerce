<?php

declare(strict_types=1);

namespace App\Services\Channels;

use App\Models\InAppNotification;
use App\Models\Notification;
use Illuminate\Support\Str;

final class InAppChannel implements NotificationChannel
{
    public function send(Notification $notification): ChannelResult
    {
        if ($notification->user_id === null || $notification->user_id === '') {
            return ChannelResult::failure('in_app', 'User ID is required for in-app notifications.');
        }

        $inApp = InAppNotification::query()->create([
            'id' => (string) Str::uuid(),
            'user_id' => $notification->user_id,
            'notification_id' => $notification->id,
            'title' => (string) ($notification->subject ?: 'Notification'),
            'body' => $notification->body,
            'data' => $notification->payload,
        ]);

        return ChannelResult::success('in_app', $inApp->id, [
            'in_app_notification_id' => $inApp->id,
        ]);
    }
}
