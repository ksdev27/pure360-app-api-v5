<?php

namespace App\Http\Controllers\V3;

use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\Auth\AuthException;
use App\Services\Auth\AuthService;
use App\Services\Auth\InitSettingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly InitSettingService $initSettingService,
    ) {}

    public function login(Request $request): JsonResponse
    {
        try {
            $data = $this->authService->login(
                $request->all(),
                (int) $request->attributes->get('region_id', 1),
            );

            return ApiResponse::success($data);
        } catch (AuthException $e) {
            return ApiResponse::error($e->errorCode, $e->getMessage());
        }
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var LegacyUser|null $user */
        $user = $request->attributes->get('legacy_user');
        if ($user) {
            $this->authService->logout($user);
        }

        return ApiResponse::success(null);
    }

    public function initSetting(Request $request): JsonResponse
    {
        /** @var LegacyUser|null $user */
        $user = $request->attributes->get('legacy_user');

        return ApiResponse::success(
            $this->initSettingService->initSetting($request->query(), $user),
        );
    }

    public function additionalSetting(Request $request): JsonResponse
    {
        /** @var LegacyUser|null $user */
        $user = $request->attributes->get('legacy_user');

        return ApiResponse::success(
            $this->initSettingService->additionalSetting($request->query(), $user),
        );
    }

    public function getAppInitMessage(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->initSettingService->getAppInitMessage(
                (int) $request->query('region_id', 1),
                (int) $request->query('language_id', 1),
            ),
        );
    }

    public function getAllowPurecastByUsername(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->initSettingService->getAllowPurecastByUsername(
                (string) $request->query('username', ''),
                (int) $request->query('region_id', 1),
            ),
        );
    }
}
