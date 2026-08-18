<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function show(string $id): Response
    {
        $order = $this->orderService->find($id);

        return ApiResponse::success(
            new OrderResource($order),
            'Order fetched successfully.',
        );
    }

    public function updateStatus(UpdateOrderStatusRequest $request, string $id): Response
    {
        $order = $this->orderService->updateStatus(
            $id,
            $request->validated('status'),
            $request->validated('note'),
        );

        return ApiResponse::success(
            new OrderResource($order),
            'Order status updated successfully.',
        );
    }
}
