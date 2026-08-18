<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Notification;
use App\Models\NotificationLog;
use App\Services\Channels\ChannelFactory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

final class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $notificationId,
    ) {}

    public function handle(ChannelFactory $channelFactory): void
    {
        $notification = Notification::query()->find($this->notificationId);

        if ($notification === null) {
            return;
        }

        $notification->update(['status' => Notification::STATUS_SENDING]);

        $result = $channelFactory->make($notification->channel)->send($notification);

        NotificationLog::query()->create([
            'id' => (string) Str::uuid(),
            'notification_id' => $notification->id,
            'status' => $result->success ? Notification::STATUS_SENT : Notification::STATUS_FAILED,
            'provider' => $result->provider,
            'provider_message_id' => $result->providerMessageId,
            'error_message' => $result->errorMessage,
            'raw_response' => $result->raw,
            'attempted_at' => now(),
        ]);

        $notification->update([
            'status' => $result->success ? Notification::STATUS_SENT : Notification::STATUS_FAILED,
            'sent_at' => $result->success ? now() : null,
        ]);
    }
}
