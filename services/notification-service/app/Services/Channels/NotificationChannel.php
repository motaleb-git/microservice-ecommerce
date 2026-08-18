<?php

declare(strict_types=1);

namespace App\Services\Channels;

use App\Models\Notification;

interface NotificationChannel
{
    public function send(Notification $notification): ChannelResult;
}
