<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApplyCouponRequest;
use App\Http\Requests\ReleaseCouponRequest;
use App\Http\Requests\ValidateCouponRequest;
use App\Services\CouponService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class CouponController extends Controller
{
    public function __construct(
        private readonly CouponService $couponService,
    ) {}

    public function validateCoupon(ValidateCouponRequest $request): Response
    {
        $result = $this->couponService->validate($request->validated());

        return ApiResponse::success($result, $result['message']);
    }

    public function apply(ApplyCouponRequest $request, string $id): Response
    {
        $usage = $this->couponService->apply($id, $request->validated());

        return ApiResponse::success([
            'usage_id' => $usage->id,
            'coupon_id' => $usage->coupon_id,
            'order_id' => $usage->order_id,
            'discount_amount' => (float) $usage->discount_amount,
            'status' => $usage->status,
        ], 'Coupon applied successfully.', null, 201);
    }

    public function release(ReleaseCouponRequest $request, string $id): Response
    {
        $this->couponService->release($id, $request->validated('order_id'));

        return ApiResponse::success(null, 'Coupon usage released successfully.');
    }
}
