<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\InternalCreatePaymentRequest;
use App\Http\Requests\RefundPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\RefundResource;
use App\Services\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {}

    public function create(InternalCreatePaymentRequest $request): Response
    {
        $payment = $this->paymentService->createInternal(
            $request->validated(),
            $request->headers->get('Idempotency-Key'),
        );

        return ApiResponse::success(
            new PaymentResource($payment),
            'Payment created successfully.',
            null,
            201,
        );
    }

    public function refund(RefundPaymentRequest $request): Response
    {
        $refund = $this->paymentService->refund(
            $request->validated(),
            $request->headers->get('Idempotency-Key'),
        );

        return ApiResponse::success(
            new RefundResource($refund),
            'Refund processed successfully.',
            null,
            201,
        );
    }

    public function show(string $id): Response
    {
        $payment = $this->paymentService->find($id);

        return ApiResponse::success(
            new PaymentResource($payment),
            'Payment fetched successfully.',
        );
    }
}
