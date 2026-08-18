<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\ReviewCreated;
use App\Listeners\LogReviewEventPayload;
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
        Event::listen(ReviewCreated::class, [LogReviewEventPayload::class, 'handleReviewCreated']);
    }
}
