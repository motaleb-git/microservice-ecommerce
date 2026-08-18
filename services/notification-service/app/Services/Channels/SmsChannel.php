<?php

declare(strict_types=1);

namespace App\Services\Channels;

use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class SmsChannel implements NotificationChannel
{
    public function send(Notification $notification): ChannelResult
    {
        $recipient = (string) $notification->recipient;

        if ($recipient === '') {
            return ChannelResult::failure('sms_stub', 'SMS recipient is missing.');
        }

        $messageId = 'sms_'.Str::uuid();

        Log::info('notification.sms.sent', [
            'notification_id' => $notification->id,
            'recipient' => $recipient,
            'message_id' => $messageId,
            'body' => $notification->body,
        ]);

        return ChannelResult::success('sms_stub', $messageId, [
            'simulated' => true,
            'recipient' => $recipient,
        ]);
    }
}
