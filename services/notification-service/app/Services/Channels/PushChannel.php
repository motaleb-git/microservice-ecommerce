<?php

declare(strict_types=1);

namespace App\Services\Channels;

use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class PushChannel implements NotificationChannel
{
    public function send(Notification $notification): ChannelResult
    {
        $messageId = 'push_'.Str::uuid();

        Log::info('notification.push.sent', [
            'notification_id' => $notification->id,
            'user_id' => $notification->user_id,
            'message_id' => $messageId,
            'title' => $notification->subject,
            'body' => $notification->body,
        ]);

        return ChannelResult::success('push_stub', $messageId, [
            'simulated' => true,
            'user_id' => $notification->user_id,
        ]);
    }
}
