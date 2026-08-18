<?php

declare(strict_types=1);

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProvisionUserRequest;
use App\Http\Resources\AddressResource;
use App\Http\Resources\ProfileResource;
use App\Models\Profile;
use App\Services\AddressService;
use App\Services\UserProvisioningService;
use App\Support\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

final class UserController extends Controller
{
    public function __construct(
        private readonly UserProvisioningService $provisioningService,
        private readonly AddressService $addressService,
    ) {}

    public function show(string $authUserId): Response
    {
        $profile = Profile::query()->where('auth_user_id', $authUserId)->firstOrFail();

        return ApiResponse::success(
            new ProfileResource($profile),
            'User profile fetched successfully.',
        );
    }

    public function defaultShippingAddress(string $authUserId): Response
    {
        $address = $this->addressService->defaultShippingAddress($authUserId);

        if ($address === null) {
            return ApiResponse::error('Default shipping address not found.', null, 404);
        }

        return ApiResponse::success(
            new AddressResource($address),
            'Default shipping address fetched successfully.',
        );
    }

    public function provision(ProvisionUserRequest $request): Response
    {
        $profile = $this->provisioningService->provisionFromRegistration($request->validated());

        return ApiResponse::success(
            new ProfileResource($profile),
            'User profile provisioned successfully.',
            null,
            201,
        );
    }
}
