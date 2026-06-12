<?php

namespace App\Services\User;

use App\Models\LegacyUser;
use App\Models\Pure360\BusinessSetting;
use App\Models\Pure360\ClientDetail;

class EformAutopayService
{
    /**
     * @return array<string, mixed>
     */
    public function view(LegacyUser $user, int $regionId): array
    {
        $client = LegacyUser::findById($user->id);
        if ($client === null) {
            throw new \RuntimeException('Client not found', 404);
        }

        $details = ClientDetail::findByClientId($user->id);
        $baseUrl = BusinessSetting::valueByType('pure360_eform_autopay_domain', $regionId);

        $params = array_filter([
            'is_mobile' => 1,
            'email' => $details->email_address ?? '',
            'mobile' => $details->mobile_phone ?? '',
            'name' => trim(($client->first_name ?? '').' '.($client->last_name ?? '')),
            'rssid' => $client->mbo_client_rssid ?? '',
        ], fn ($v) => $v !== null && $v !== '');

        $url = rtrim((string) $baseUrl, '?').'?'.http_build_query($params);

        return ['url' => $url];
    }
}
