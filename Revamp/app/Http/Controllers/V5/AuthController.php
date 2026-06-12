<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Http\Requests\V5\Auth\LoginRequest;
use App\Http\Resources\V5\UserResource;
use App\Models\LegacyUser;
use App\Services\Auth\AuthException;
use App\Services\Auth\AuthService;
use App\Services\Auth\TokenService;
use App\Support\ErrorCode;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly TokenService $tokenService,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $legacyData = $this->authService->login(
                $request->validated(),
                (int) $request->attributes->get('region_id', $request->input('region_id')),
            );

            $userId = $legacyData['user']['id'] ?? null;
            $user = $userId ? LegacyUser::findById((int) $userId) : null;

            if ($user === null) {
                return V5ApiResponse::keyedError(ErrorCode::FAIL_TO_INSERT_OR_UPDATE, 'login_failed', 500);
            }

            $token = $this->authService->issueSanctumToken(
                $user,
                (string) $request->input('device_name', 'mobile'),
            );

            return V5ApiResponse::success([
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => $legacyData['user'],
            ], 200, 'Success', ['api_version' => 'v5']);
        } catch (AuthException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();
        $this->authService->logout($user);

        return V5ApiResponse::success(null);
    }

    public function me(Request $request): JsonResponse
    {
        return V5ApiResponse::success(
            new UserResource($request->user()),
        );
    }

    public function tokens(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        return V5ApiResponse::success($this->tokenService->listTokens($user));
    }

    public function revokeToken(Request $request, int $tokenId): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        if (! $this->tokenService->revokeById($user, $tokenId)) {
            return V5ApiResponse::keyedError(ErrorCode::NOT_FOUND, 'token_not_found');
        }

        return V5ApiResponse::success(['revoked' => true]);
    }

    public function revokeAll(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();
        $this->tokenService->revokeAll($user);

        return V5ApiResponse::success(['revoked_all' => true]);
    }
}
