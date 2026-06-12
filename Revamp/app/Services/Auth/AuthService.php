<?php

namespace App\Services\Auth;

use App\Integrations\AdminPanel\Pure360AdminPanelBridge;
use App\Models\LegacyUser;
use App\Models\Pure360\OtpRecord;
use App\Repositories\LegacyUserRepository;
use App\Support\ErrorCode;
use App\Support\LegacyAuth\LegacyJwtService;

class AuthService
{
    public function __construct(
        private readonly LegacyUserRepository $users,
        private readonly LegacyJwtService $jwtService,
        private readonly TokenService $tokens,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function login(array $payload, int $regionId): array
    {
        $username = (string) ($payload['username'] ?? '');
        $password = (string) ($payload['password'] ?? '');
        $wechatOpenId = (string) ($payload['wechat_open_id'] ?? '');
        $uuid = (string) ($payload['uuid'] ?? '');
        $otp = (string) ($payload['otp'] ?? '');
        $languageId = (int) ($payload['language_id'] ?? 1);
        $notificationId = $payload['notification_id'] ?? null;
        $notificationType = (string) ($payload['notification_type'] ?? 'fcm');
        $issueJwt = (bool) ($payload['jwt'] ?? false);

        $user = null;

        if ($wechatOpenId !== '') {
            $user = $this->users->loginByWechat($wechatOpenId, $regionId);
            if ($user === null) {
                throw new AuthException(447);
            }
        } elseif ($uuid !== '') {
            $user = $this->loginByOtp($uuid, $otp, $regionId, $languageId, $payload);
        } elseif ($username !== '' && $password !== '') {
            $user = $this->users->login($username, md5($password), $regionId);
            if ($user === null) {
                throw new AuthException(ErrorCode::USERNAME_PASSWORD_LOGIN_FAIL);
            }
        } else {
            throw new AuthException(ErrorCode::USERNAME_PASSWORD_LOGIN_FAIL);
        }

        $sessionId = base64_encode($user->username.time());
        $this->users->updateAfterLogin(
            $user->id,
            $notificationId,
            $notificationType,
            $languageId,
            $sessionId,
        );

        return $this->formatUserResponse($user, $sessionId, $issueJwt);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function loginByOtp(string $uuid, string $otp, int $regionId, int $languageId, array $payload): LegacyUser
    {
        if ($otp === '') {
            throw new AuthException(ErrorCode::BAD_REQUEST, 'OTP is required');
        }

        $record = OtpRecord::findByUuid($uuid);
        if ($record === null) {
            throw new AuthException(ErrorCode::BAD_REQUEST, 'Invalid OTP');
        }

        $bridge = new Pure360AdminPanelBridge($regionId, $languageId);
        $response = $bridge->verifyOtp([
            'uuid' => $uuid,
            'otp' => $otp,
            'form_data' => $payload['form_data'] ?? null,
        ]);

        if (! ($response['success'] ?? false)) {
            throw new AuthException(
                ErrorCode::BAD_REQUEST,
                $response['body']['error']['message'] ?? 'OTP verification failed',
            );
        }

        $user = $this->users->loginByPhone((string) $record->recipient, $regionId);
        if ($user === null) {
            throw new AuthException(ErrorCode::OTP_LOGIN_FAIL_NO_PROFILE);
        }

        return $user;
    }

    public function logout(LegacyUser $user): void
    {
        $this->users->clearSession($user->id);
        $this->tokens->revokeCurrent($user);
    }

    public function issueSanctumToken(LegacyUser $user, string $deviceName = 'api', bool $isAdmin = false): string
    {
        return $this->tokens->issue(
            $user,
            $deviceName,
            $isAdmin ? [TokenService::ABILITY_ADMIN] : [TokenService::ABILITY_APP],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUserResponse(LegacyUser $user, string $sessionId, bool $issueJwt): array
    {
        $data = [
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'token' => $sessionId,
                'mbo_rssid' => $this->users->getDisplayRssid($user->mbo_client_rssid, $user->main_rssid),
                'main_rssid' => $user->main_rssid,
                'mbo_uid' => $user->mbo_client_uid,
                'gender' => $user->gender,
                'bind_chat' => false,
                'contact_id' => null,
                'ext_ref_contact_id' => null,
                'ext_ref_reset_id' => null,
            ],
        ];

        if ($issueJwt) {
            $data['user']['jwt'] = $this->jwtService->encode($user, $sessionId);
        }

        return $data;
    }
}
