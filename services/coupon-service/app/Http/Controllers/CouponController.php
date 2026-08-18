<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCouponRequest;
use App\Http\Requests\UpdateCouponRequest;
use App\Http\Requests\ValidateCouponRequest;
use App\Http\Resources\CouponResource;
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

    public function index(): Response
    {
        $coupons = $this->couponService->list();

        return ApiResponse::success(
            CouponResource::collection($coupons),
            'Coupons fetched successfully.',
        );
    }

    public function show(string $code): Response
    {
        $coupon = $this->couponService->findByCode($code);

        return ApiResponse::success(new CouponResource($coupon), 'Coupon fetched successfully.');
    }

    public function store(StoreCouponRequest $request): Response
    {
        $coupon = $this->couponService->create($request->validated());

        return ApiResponse::success(new CouponResource($coupon), 'Coupon created successfully.', null, 201);
    }

    public function update(UpdateCouponRequest $request, string $id): Response
    {
        $coupon = $this->couponService->update($id, $request->validated());

        return ApiResponse::success(new CouponResource($coupon), 'Coupon updated successfully.');
    }

    public function destroy(string $id): Response
    {
        $this->couponService->delete($id);

        return ApiResponse::success(null, 'Coupon deleted successfully.');
    }
}
