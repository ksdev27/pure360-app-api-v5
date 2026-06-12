<?php

namespace App\Services\Admin;

use App\Exceptions\ApiException;
use App\Models\LegacyUser;
use App\Support\ErrorCode;

class AdminPasswordService
{
    public function updateByRssid(string $rssid, string $password, ?string $regionCode = null): void
    {
        $query = LegacyUser::onRead()->where('mbo_client_rssid', $rssid);

        if ($regionCode !== null && $regionCode !== '') {
            $query->where('region_code', strtoupper($regionCode));
        }

        $client = $query->first();

        if ($client === null) {
            throw new ApiException(ErrorCode::NO_CLIENT_FOUND);
        }

        $this->updatePassword($client, $password);
    }

    public function resetByClientId(int $clientId, string $password): void
    {
        $client = LegacyUser::findById($clientId);

        if ($client === null) {
            throw new ApiException(ErrorCode::NO_CLIENT_FOUND);
        }

        $this->updatePassword($client, $password);
    }

    private function updatePassword(LegacyUser $client, string $password): void
    {
        $client->password = md5($password);
        $client->save();
    }
}
