<?php

namespace App\Services\Dashboard;

use App\Models\General\Language;
use App\Models\Pure360\DashboardUpSellingBar;
use App\Models\Pure360\DashboardUrl;
use Illuminate\Support\Facades\Cache;

class DashboardViewService
{
    /**
     * @return array<string, mixed>
     */
    public function urls(int $regionId): array
    {
        $cacheKey = 'view_urls_'.$regionId;
        $urls = Cache::remember($cacheKey, 3600, function () use ($regionId) {
            return DashboardUrl::availableForRegion($regionId)
                ->map(fn ($row) => [
                    'id' => (int) $row->id,
                    'code' => (string) $row->code,
                    'url' => (string) $row->url,
                ])
                ->all();
        });

        return ['urls' => $urls];
    }

    /**
     * @return array<string, mixed>
     */
    public function upSellingBar(int $regionId): array
    {
        $languageCodes = Language::codesById();
        $rows = DashboardUpSellingBar::availableForRegion($regionId);

        $barMap = [];
        foreach ($rows as $item) {
            $groupId = (int) $item->group_id;
            if (! isset($barMap[$groupId])) {
                $barMap[$groupId] = [
                    'code' => (string) $item->code,
                    'group_id' => $groupId,
                    'color' => (string) $item->color,
                    'items' => [],
                ];
            }

            $urlId = (int) $item->url_id;
            if (! isset($barMap[$groupId]['items'][$urlId])) {
                $barMap[$groupId]['items'][$urlId] = [
                    'url_id' => $urlId,
                    'names' => [],
                ];
            }

            $langId = (int) $item->language_id;
            if (isset($languageCodes[$langId])) {
                $barMap[$groupId]['items'][$urlId]['names'][$languageCodes[$langId]] = (string) $item->name;
            }
        }

        $upSellings = array_values(array_map(function (array $group) {
            $group['items'] = array_values($group['items']);

            return $group;
        }, $barMap));

        return ['up_sellings' => $upSellings];
    }
}
