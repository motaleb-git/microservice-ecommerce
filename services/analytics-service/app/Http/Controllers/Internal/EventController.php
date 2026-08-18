<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Requests\ConsumeEventRequest;
use App\Services\AnalyticsService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class EventController
{
    public function __construct(
        private readonly AnalyticsService $analyticsService,
    ) {}

    public function consume(ConsumeEventRequest $request): Response
    {
        $result = $this->analyticsService->consumeEvent($request->validated());

        return ApiResponse::success($result, 'Event consumed successfully.', null, 202);
    }
}
