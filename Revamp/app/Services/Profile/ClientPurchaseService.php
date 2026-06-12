<?php

namespace App\Services\Profile;

use App\Models\Clients\ClientServiceRecord;
use App\Models\LegacyUser;
use App\Models\Pure360\BusinessSetting;
use App\Services\RegionContext;

class ClientPurchaseService
{
    public function __construct(private readonly RegionContext $regionContext) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(LegacyUser $user, int $languageId = 1): array
    {
        $regionId = (int) $user->region;
        $region = $this->regionContext->findByCode(
            config("region.regions.{$regionId}.code", 'HK'),
        );
        $regionCode = $region['code'] ?? 'HK';

        $rows = ClientServiceRecord::activeForClient(
            (string) $user->mbo_client_uid,
            $regionCode,
            (int) $user->id,
        );

        $endDateDisplay = BusinessSetting::valueByType('service_end_date_display', $regionId);
        $displayConfig = $endDateDisplay ? json_decode($endDateDisplay, true) : null;

        $services = [];
        foreach ($rows as $row) {
            $item = (array) $row;
            $remaining = (float) ($item['remaining_session'] ?? 0);
            $item['real_remaining'] = round($remaining, 2);
            $item['service_endDate_display'] = null;
            $item['monthly_remaining'] = null;
            $item['monthly_total'] = null;

            if (is_array($displayConfig)
                && isset($item['service_endDate'])
                && strtotime($item['service_endDate']) >= strtotime($displayConfig['service_min_end_datetime'] ?? '')
                && ! empty($displayConfig['is_calculation'])
            ) {
                $temp = strtotime(($item['service_startDate'] ?? '').' '.($displayConfig['display'] ?? ''));
                if ($temp) {
                    $item['service_endDate'] = date('Y-m-d H:i:s', $temp);
                }
            }

            $item['client_service_id'] = (string) ($item['client_service_id'] ?? '');
            $item['service_id'] = (string) ($item['service_id'] ?? '');
            $item['is_paid'] = (int) ($item['is_paid'] ?? 0);
            $item['is_active'] = (int) ($item['is_active'] ?? 0);
            $item['is_reset'] = (int) ($item['is_reset'] ?? 0);
            $item['remaining_session'] = (float) ($item['remaining_session'] ?? 0);
            $item['client_entitled_session'] = (float) ($item['client_entitled_session'] ?? 0);
            $item['entitled_session'] = (float) ($item['entitled_session'] ?? 0);
            $item['daily_restriction'] = (int) ($item['daily_restriction'] ?? 0);
            $item['monthly_restriction_type'] = (int) ($item['monthly_restriction_type'] ?? 0);

            $services[] = $item;
        }

        return $services;
    }
}
