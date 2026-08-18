<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\InAppNotificationResource;
use App\Services\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    public function index(Request $request): Response
    {
        $paginator = $this->notificationService->paginateForUser(
            $this->authUserId($request),
            (int) $request->query('limit', 20),
        );

        return ApiResponse::success(
            InAppNotificationResource::collection($paginator->items()),
            'Notifications fetched successfully.',
            [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        );
    }

    public function markRead(Request $request, string $id): Response
    {
        $notification = $this->notificationService->markRead($this->authUserId($request), $id);

        return ApiResponse::success(
            new InAppNotificationResource($notification),
            'Notification marked as read.',
        );
    }

    public function destroy(Request $request, string $id): Response
    {
        $this->notificationService->deleteForUser($this->authUserId($request), $id);

        return ApiResponse::success(null, 'Notification deleted successfully.');
    }
}
