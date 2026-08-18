<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\PasswordResetCompleted;
use App\Events\UserRegistered;
use App\Listeners\LogAuthDomainEvent;
use App\Listeners\ProvisionUserProfile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(UserRegistered::class, LogAuthDomainEvent::class);
        Event::listen(UserRegistered::class, ProvisionUserProfile::class);
        Event::listen(PasswordResetCompleted::class, LogAuthDomainEvent::class);
    }
}
