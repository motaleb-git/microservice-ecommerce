<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConsumeEventRequest;
use App\Http\Requests\SendNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function send(SendNotificationRequest $request): Response
    {
        $notification = $this->notificationService->queueSend($request->validated());

        return ApiResponse::success(
            new NotificationResource($notification->fresh()),
            'Notification queued successfully.',
            null,
            202,
        );
    }

    public function consumeEvent(ConsumeEventRequest $request): Response
    {
        $notifications = $this->notificationService->consumeEvent($request->validated());

        return ApiResponse::success(
            NotificationResource::collection($notifications),
            'Event consumed successfully.',
            ['queued_count' => count($notifications)],
            202,
        );
    }
}
