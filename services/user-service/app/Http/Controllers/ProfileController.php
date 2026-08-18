<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAvatarRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
    ) {}

    public function show(Request $request): Response
    {
        $profile = $this->profileForRequest($request);

        return ApiResponse::success(
            new ProfileResource($profile),
            'Profile fetched successfully.',
        );
    }

    public function update(UpdateProfileRequest $request): Response
    {
        $profile = $this->profileForRequest($request);
        $updated = $this->profileService->update($profile, $request->validated());

        return ApiResponse::success(
            new ProfileResource($updated),
            'Profile updated successfully.',
        );
    }

    public function updateAvatar(UpdateAvatarRequest $request): Response
    {
        $profile = $this->profileForRequest($request);
        $updated = $this->profileService->updateAvatar(
            $profile,
            $request->validated('avatar_url'),
        );

        return ApiResponse::success(
            new ProfileResource($updated),
            'Avatar updated successfully.',
        );
    }
}
