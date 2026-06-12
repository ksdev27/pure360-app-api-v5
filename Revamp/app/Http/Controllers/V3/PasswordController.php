<?php

namespace App\Http\Controllers\V3;

use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    public function verifyUsername(Request $request): JsonResponse
    {
        $username = (string) $request->input('username', '');
        $regionId = (int) $request->input('region_id', 1);

        $exists = LegacyUser::query()
            ->where('username', $username)
            ->where('region', $regionId)
            ->exists();

        return ApiResponse::success(['valid' => $exists]);
    }

    public function changePasswordByUsername(Request $request): JsonResponse
    {
        $username = (string) $request->input('username', '');
        $password = (string) $request->input('password', '');
        $regionId = (int) $request->input('region_id', 1);

        $updated = LegacyUser::query()
            ->where('username', $username)
            ->where('region', $regionId)
            ->update(['password' => md5($password)]);

        if (! $updated) {
            return ApiResponse::keyedError(ErrorCode::NOT_FOUND, 'user_not_found');
        }

        return ApiResponse::success(['updated' => true]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');
        $current = (string) $request->input('current_password', '');
        $newPassword = (string) $request->input('new_password', '');

        if ($user->password !== md5($current)) {
            return ApiResponse::error(ErrorCode::CURRENT_PASSWORD_WRONG);
        }

        $user->password = md5($newPassword);
        $user->save();

        return ApiResponse::success(['updated' => true]);
    }
}
