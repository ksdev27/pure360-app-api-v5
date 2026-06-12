<?php

namespace App\Services\Auth;

use App\Models\LegacyStaff;
use App\Models\LegacyUser;
use App\Support\ErrorCode;

class AdminAuthService
{
    public function __construct(private readonly TokenService $tokens) {}

    /**
     * Admin tokens are issued against a synthetic user record tied to staff context.
     * Staff acts on behalf of clients via separate admin v3/v5 endpoints.
     *
     * @return array{token: string, staff: array<string, mixed>}
     */
    public function login(int $staffId, int $regionId, string $deviceName): array
    {
        $staff = LegacyStaff::findActive($staffId);
        if ($staff === null) {
            throw new AuthException(ErrorCode::UNAUTHORIZED, 'Invalid staff');
        }

        $systemUserId = (int) config('auth.admin_token_user_id', 1);
        $user = LegacyUser::findById($systemUserId);
        if ($user === null) {
            throw new AuthException(ErrorCode::FAIL_TO_INSERT_OR_UPDATE, 'Admin token user not configured');
        }

        $token = $this->tokens->issue(
            $user,
            'admin:staff:'.$staffId.':'.$deviceName,
            [TokenService::ABILITY_ADMIN],
        );

        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'staff' => [
                'id' => $staff->id,
                'region_id' => $regionId,
            ],
        ];
    }
}
