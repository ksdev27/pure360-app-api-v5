<?php

namespace App\Services\Auth;

use App\Models\LegacyUser;
use App\Models\Pure360\AppScheduleTab;
use App\Models\Pure360\BusinessSetting;
use App\Models\Pure360\DashboardFeature;

class InitSettingService
{
    /**
     * @return array<string, mixed>
     */
    public function initSetting(array $query, ?LegacyUser $user = null): array
    {
        $regionId = (int) ($query['region_id'] ?? 1);
        $languageId = (int) ($query['language_id'] ?? 1);

        return [
            'region_id' => $regionId,
            'language_id' => $languageId,
            'server_time' => now()->timestamp * 1000,
            'user' => $user ? $this->userPayload($user) : null,
            'features' => $this->loadDashboardFeatures($regionId),
            'schedule_tabs' => $this->loadScheduleTabs($regionId, $languageId),
            'business_settings' => BusinessSetting::mapByRegion($regionId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function additionalSetting(array $query, ?LegacyUser $user = null): array
    {
        $regionId = (int) ($query['region_id'] ?? 1);

        return [
            'region_id' => $regionId,
            'user' => $user ? $this->userPayload($user) : null,
            'additional' => BusinessSetting::mapByRegion($regionId),
        ];
    }

    public function getAppInitMessage(int $regionId, int $languageId): array
    {
        $row = BusinessSetting::findByType('app_init_message', $regionId);

        return [
            'message' => $row->value ?? '',
            'region_id' => $regionId,
            'language_id' => $languageId,
        ];
    }

    public function getAllowPurecastByUsername(string $username, int $regionId): array
    {
        $user = LegacyUser::onRead()
            ->where('username', $username)
            ->where('region', $regionId)
            ->first();

        return [
            'username' => $username,
            'allow_purecast' => (bool) ($user->allow_purecast ?? false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(LegacyUser $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadDashboardFeatures(int $regionId): array
    {
        return DashboardFeature::forRegion($regionId)
            ->map(fn ($row) => $row->toArray())
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadScheduleTabs(int $regionId, int $languageId): array
    {
        return AppScheduleTab::forRegionAndLanguage($regionId, $languageId)
            ->map(fn ($row) => $row->toArray())
            ->all();
    }
}
