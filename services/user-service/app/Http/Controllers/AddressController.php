<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreAddressRequest;
use App\Http\Requests\UpdateAddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Services\AddressService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AddressController extends Controller
{
    public function __construct(
        private readonly AddressService $addressService,
    ) {}

    public function index(Request $request): Response
    {
        $addresses = $this->addressService->listForUser($this->authUserId($request));

        return ApiResponse::success(
            AddressResource::collection($addresses),
            'Addresses fetched successfully.',
        );
    }

    public function store(StoreAddressRequest $request): Response
    {
        $address = $this->addressService->create(
            $this->authUserId($request),
            $request->validated(),
        );

        return ApiResponse::success(
            new AddressResource($address),
            'Address created successfully.',
            null,
            201,
        );
    }

    public function update(UpdateAddressRequest $request, string $id): Response
    {
        $address = Address::query()->findOrFail($id);

        if ($response = $this->ensureOwnership($request, $address->auth_user_id)) {
            return $response;
        }

        $updated = $this->addressService->update($address, $request->validated());

        return ApiResponse::success(
            new AddressResource($updated),
            'Address updated successfully.',
        );
    }

    public function destroy(Request $request, string $id): Response
    {
        $address = Address::query()->findOrFail($id);

        if ($response = $this->ensureOwnership($request, $address->auth_user_id)) {
            return $response;
        }

        $this->addressService->delete($address);

        return ApiResponse::success(null, 'Address deleted successfully.');
    }
}
