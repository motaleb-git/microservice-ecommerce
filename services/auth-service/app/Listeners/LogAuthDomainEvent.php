<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PasswordResetCompleted;
use App\Events\UserRegistered;
use App\Messaging\DomainEventPublisher;

final class LogAuthDomainEvent
{
    public function __construct(
        private readonly DomainEventPublisher $publisher,
    ) {}

    public function handle(UserRegistered|PasswordResetCompleted $event): void
    {
        if ($event instanceof UserRegistered) {
            $this->publisher->publish('UserRegistered', [
                'user_id' => $event->user->id,
                'email' => $event->user->email,
                'name' => $event->user->name,
            ]);

            return;
        }

        $this->publisher->publish('PasswordReset', [
            'user_id' => $event->user->id,
            'email' => $event->user->email,
        ]);
    }
}
