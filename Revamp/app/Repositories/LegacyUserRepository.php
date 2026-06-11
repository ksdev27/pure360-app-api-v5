<?php

namespace App\Repositories;

use App\Models\LegacyUser;
use App\Models\Pure360\ClientDetail;
use Illuminate\Support\Collection;

class LegacyUserRepository
{
    public function login(string $username, string $md5Password, int $regionId): ?LegacyUser
    {
        return LegacyUser::onRead()
            ->where('username', $username)
            ->where('password', $md5Password)
            ->where('region', $regionId)
            ->where('inactive', 0)
            ->first();
    }

    public function loginByPhone(string $phone, int $regionId): ?LegacyUser
    {
        $byUsername = LegacyUser::onRead()
            ->where('username', $phone)
            ->where('region', $regionId)
            ->where('inactive', 0)
            ->first();

        if ($byUsername !== null) {
            return $byUsername;
        }

        $clientIds = ClientDetail::clientIdsByPhone($regionId, $phone);

        if ($clientIds === []) {
            return null;
        }

        return LegacyUser::onRead()
            ->whereIn('id', $clientIds)
            ->where('region', $regionId)
            ->where('inactive', 0)
            ->first();
    }

    public function loginByWechat(string $openId, int $regionId): ?LegacyUser
    {
        return LegacyUser::onRead()
            ->join('client_wechat', 'clients.id', '=', 'client_wechat.client_id')
            ->where('client_wechat.open_id', $openId)
            ->where('clients.region', $regionId)
            ->where('clients.inactive', 0)
            ->select('clients.*')
            ->first();
    }

    public function findByUsername(string $username): Collection
    {
        return LegacyUser::findAllByUsername($username);
    }

    public function findById(int $id): ?LegacyUser
    {
        return LegacyUser::findById($id);
    }

    public function updateAfterLogin(
        int $userId,
        ?string $notificationId,
        string $notificationType,
        int $languageId,
        string $sessionId,
    ): void {
        LegacyUser::onWrite()->where('id', $userId)->update([
            'notification_id' => $notificationId,
            'notification_type' => $notificationType,
            'preferred_language' => $languageId,
            'session_id' => $sessionId,
            'last_login' => (int) (microtime(true) * 1000),
        ]);
    }

    public function clearSession(int $userId): void
    {
        LegacyUser::onWrite()->where('id', $userId)->update([
            'session_id' => null,
            'web_session_id' => null,
        ]);
    }

    public function getDisplayRssid(?string $mboRssid, ?string $mainRssid): ?string
    {
        if (empty($mainRssid)) {
            return $mboRssid;
        }

        return $mainRssid;
    }
}
