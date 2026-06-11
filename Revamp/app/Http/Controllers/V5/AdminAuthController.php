<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Http\Requests\V5\Auth\AdminLoginRequest;
use App\Services\Auth\AdminAuthService;
use App\Services\Auth\AuthException;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;

class AdminAuthController extends Controller
{
    public function __construct(private readonly AdminAuthService $adminAuth) {}

    public function login(AdminLoginRequest $request): JsonResponse
    {
        try {
            $result = $this->adminAuth->login(
                (int) $request->input('staff_id'),
                (int) $request->input('region_id'),
                (string) $request->input('device_name', 'admin-panel'),
            );

            return V5ApiResponse::success($result, 200, 'Success', ['api_version' => 'v5', 'role' => 'admin']);
        } catch (AuthException $e) {
            return V5ApiResponse::error($e->errorCode, $e->getMessage());
        }
    }
}
