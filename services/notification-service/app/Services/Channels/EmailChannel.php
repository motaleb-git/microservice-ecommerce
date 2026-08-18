<?php

declare(strict_types=1);

namespace App\Services\Channels;

use App\Models\InAppNotification;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class EmailChannel implements NotificationChannel
{
    public function send(Notification $notification): ChannelResult
    {
        $recipient = (string) $notification->recipient;

        if ($recipient === '') {
            return ChannelResult::failure('smtp', 'Email recipient is missing.');
        }

        try {
            Mail::raw((string) $notification->body, function ($message) use ($notification, $recipient): void {
                $message->to($recipient)
                    ->subject((string) ($notification->subject ?: 'Notification'));
            });

            $messageId = 'email_'.Str::uuid();

            Log::info('notification.email.sent', [
                'notification_id' => $notification->id,
                'recipient' => $recipient,
                'message_id' => $messageId,
            ]);

            return ChannelResult::success('smtp', $messageId, [
                'recipient' => $recipient,
                'subject' => $notification->subject,
            ]);
        } catch (\Throwable $exception) {
            return ChannelResult::failure('smtp', $exception->getMessage());
        }
    }
}
