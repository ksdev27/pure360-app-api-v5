<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Http\Requests\V5\Profile\UpdateProfileRequest;
use App\Http\Resources\V5\UserResource;
use App\Models\LegacyUser;
use App\Services\Profile\ProfileService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profileService) {}

    public function show(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        return V5ApiResponse::success(new UserResource($user));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        $updated = $this->profileService->updateProfile($user, $request->validated());

        return V5ApiResponse::success(new UserResource($updated));
    }
}
