<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePreferenceRequest;
use App\Http\Resources\PreferenceResource;
use App\Services\PreferenceService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PreferenceController extends Controller
{
    public function __construct(
        private readonly PreferenceService $preferenceService,
    ) {}

    public function show(Request $request): Response
    {
        $preference = $this->preferenceService->getOrCreate($this->authUserId($request));

        return ApiResponse::success(
            new PreferenceResource($preference),
            'Preferences fetched successfully.',
        );
    }

    public function update(UpdatePreferenceRequest $request): Response
    {
        $preference = $this->preferenceService->update(
            $this->authUserId($request),
            $request->validated(),
        );

        return ApiResponse::success(
            new PreferenceResource($preference),
            'Preferences updated successfully.',
        );
    }
}
