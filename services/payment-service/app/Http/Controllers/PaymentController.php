<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CreatePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Services\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function store(CreatePaymentRequest $request): Response
    {
        $payment = $this->paymentService->create(
            $this->authUserId($request),
            $request->validated(),
            (string) $request->attributes->get('idempotency_key'),
        );

        return ApiResponse::success(
            new PaymentResource($payment),
            'Payment created successfully.',
            null,
            201,
        );
    }

    public function show(Request $request, string $id): Response
    {
        $payment = $this->paymentService->findForUser($this->authUserId($request), $id);

        return ApiResponse::success(
            new PaymentResource($payment),
            'Payment fetched successfully.',
        );
    }

    public function history(Request $request): Response
    {
        $paginator = $this->paymentService->paginateForUser(
            $this->authUserId($request),
            (int) $request->query('limit', 20),
        );

        return ApiResponse::success(
            PaymentResource::collection($paginator->items()),
            'Payment history fetched successfully.',
            [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        );
    }

    public function verify(Request $request, string $id): Response
    {
        $payment = $this->paymentService->verify($this->authUserId($request), $id);

        return ApiResponse::success(
            new PaymentResource($payment),
            'Payment verified successfully.',
        );
    }
}
