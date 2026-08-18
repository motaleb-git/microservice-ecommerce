<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CreateOrderRequest;
use App\Http\Requests\ReturnOrderRequest;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\OrderResource;
use App\Http\Resources\OrderStatusHistoryResource;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function store(CreateOrderRequest $request): Response
    {
        $order = $this->orderService->create(
            $this->authUserId($request),
            $request->validated(),
            (string) $request->attributes->get('idempotency_key'),
        );

        return ApiResponse::success(
            new OrderResource($order),
            'Order created successfully.',
            null,
            201,
        );
    }

    public function index(Request $request): Response
    {
        $paginator = $this->orderService->paginateForUser(
            $this->authUserId($request),
            (int) $request->query('limit', 20),
        );

        return ApiResponse::success(
            OrderResource::collection($paginator->items()),
            'Orders fetched successfully.',
            [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        );
    }

    public function show(Request $request, string $id): Response
    {
        $order = $this->orderService->findForUser($this->authUserId($request), $id);

        return ApiResponse::success(
            new OrderResource($order),
            'Order fetched successfully.',
        );
    }

    public function cancel(Request $request, string $id): Response
    {
        $order = $this->orderService->cancel($this->authUserId($request), $id);

        return ApiResponse::success(
            new OrderResource($order),
            'Order cancelled successfully.',
        );
    }

    public function requestReturn(ReturnOrderRequest $request, string $id): Response
    {
        $returnRequest = $this->orderService->requestReturn(
            $this->authUserId($request),
            $id,
            $request->validated('reason'),
        );

        return ApiResponse::success([
            'return_request_id' => $returnRequest->id,
            'status' => $returnRequest->status,
        ], 'Return request submitted successfully.', null, 201);
    }

    public function timeline(Request $request, string $id): Response
    {
        $order = $this->orderService->findForUser($this->authUserId($request), $id);

        return ApiResponse::success(
            OrderStatusHistoryResource::collection($order->statusHistory),
            'Order timeline fetched successfully.',
        );
    }

    public function invoice(Request $request, string $id): Response
    {
        $order = $this->orderService->findForUser($this->authUserId($request), $id);

        if ($order->invoice === null) {
            return ApiResponse::error('Invoice not found.', null, 404);
        }

        return ApiResponse::success(
            new InvoiceResource($order->invoice),
            'Invoice fetched successfully.',
        );
    }

    public function tracking(Request $request, string $id): Response
    {
        $order = $this->orderService->findForUser($this->authUserId($request), $id);

        return ApiResponse::success([
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'tracking_reference' => null,
        ], 'Tracking information fetched successfully.');
    }
}
