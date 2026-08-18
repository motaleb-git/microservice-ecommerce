<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\PaymentCreated;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Events\RefundCreated;
use App\Listeners\LogPaymentEventPayload;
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
        Event::listen(PaymentCreated::class, [LogPaymentEventPayload::class, 'handlePaymentCreated']);
        Event::listen(PaymentSucceeded::class, [LogPaymentEventPayload::class, 'handlePaymentSucceeded']);
        Event::listen(PaymentFailed::class, [LogPaymentEventPayload::class, 'handlePaymentFailed']);
        Event::listen(RefundCreated::class, [LogPaymentEventPayload::class, 'handleRefundCreated']);
    }
}
