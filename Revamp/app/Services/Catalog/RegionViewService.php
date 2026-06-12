<?php

namespace App\Services\Catalog;

use App\Models\General\Language;
use App\Models\General\Region;
use Illuminate\Support\Facades\Cache;

class RegionViewService
{
    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function list(array $query): array
    {
        $languageId = (int) ($query['language_id'] ?? 0);
        $sector = (string) ($query['sector'] ?? '');
        $isWechat = (int) ($query['is_wechat'] ?? 0) === 1;

        $cacheKey = 'view_regions_'.md5(json_encode($query));
        $regions = Cache::remember($cacheKey, 3600, function () use ($languageId, $sector, $isWechat) {
            $languageCodes = Language::codesById();
            $map = [
                'en' => 'region_name',
                'zh-hk' => 'region_name_hk',
                'zh-cn' => 'region_name_cn',
                'zh-tw' => 'region_name_tw',
            ];

            $list = [];
            foreach (Region::available() as $region) {
                if ((int) $region->id === 3) {
                    continue;
                }
                if ($sector === 'F' && ! $region->is_fitness) {
                    continue;
                }
                if ($sector === 'Y' && ! $region->is_yoga) {
                    continue;
                }
                if ($isWechat && $region->region_code !== 'CN') {
                    continue;
                }

                $info = [
                    'id' => (int) $region->id,
                    'code' => (string) $region->region_code,
                    'timezone' => (string) $region->timezone,
                    'timezone_offset' => (string) $region->timezone_offset,
                    'is_fitness' => (bool) $region->is_fitness,
                    'is_yoga' => (bool) $region->is_yoga,
                    'short_name' => (string) $region->region_short_name,
                    'trial_join' => (string) $region->trial_route,
                ];

                if ($languageId && isset($languageCodes[$languageId])) {
                    $code = $languageCodes[$languageId];
                    $field = $map[$code] ?? 'region_name';
                    $info['names'] = [$code => (string) $region->$field];
                } else {
                    $info['names'] = [
                        'en' => (string) $region->region_name,
                        'zh-hk' => (string) $region->region_name_hk,
                        'zh-cn' => (string) $region->region_name_cn,
                        'zh-tw' => (string) $region->region_name_tw,
                    ];
                }

                $list[] = $info;
            }

            return $list;
        });

        return [
            'regions' => $regions,
            'datetime' => now()->format('Y-m-d H:i:s'),
        ];
    }
}
