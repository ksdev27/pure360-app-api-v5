<?php

namespace App\Services\View;

use App\Integrations\AdminPanel\Pure360AdminPanelBridge;
use App\Models\General\ClassFilterView;
use App\Models\General\Language;
use App\Models\General\Region;
use App\Models\LegacyUser;
use App\Models\Pure360\BusinessSetting;
use App\Models\Pure360\ClientDetail;
use App\Models\Pure360\DashboardUpSellingBar;
use App\Models\Pure360\DashboardUrl;
use App\Services\Legacy\LegacyCiForwarder;
use App\Services\RegionContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ViewService
{
    public function __construct(
        private readonly LegacyCiForwarder $forwarder,
        private readonly RegionContext $regionContext,
    ) {}

    public function forward(Request $request): Response
    {
        return $this->forwarder->forward($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilterList(int $regionId): array
    {
        $timezone = $this->regionContext->getTimezone($regionId);
        $startMin = $this->dateForDaysLater(0, $timezone);
        $startMax = $this->dateForDaysLater(7, $timezone);

        return [
            'location_ids' => ClassFilterView::distinctIdsForField($regionId, 'location_id', $startMin, $startMax),
            'teacher_ids' => ClassFilterView::distinctIdsForField($regionId, 'teacher_id', $startMin, $startMax),
            'class_type_ids' => ClassFilterView::distinctIdsForField($regionId, 'class_type_id', $startMin, $startMax),
            'pillar_ids' => ClassFilterView::distinctIdsForField($regionId, 'pillar_id', $startMin, $startMax),
            'level_ids' => ClassFilterView::distinctIdsForField($regionId, 'level_id', $startMin, $startMax),
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function getRegions(array $query): array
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

    /**
     * @return array<string, mixed>
     */
    public function getUrls(int $regionId): array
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
    public function getUpSellingBar(int $regionId): array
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

    public function getMedicalClearance(LegacyUser $user, int $regionId, int $languageId): JsonResponse
    {
        $bridge = new Pure360AdminPanelBridge($regionId, $languageId);
        $response = $bridge->request('POST', 'api/pt-kickstarter/get-medical-clearance-view', [
            'json' => [
                'client_id' => $user->id,
                'session_id' => $user->session_id,
            ],
        ]);

        $body = is_array($response['body']) ? $response['body'] : [];
        unset($body['success']);
        $code = $body['error']['code'] ?? ($response['status'] ?: 200);

        return response()->json($body, is_int($code) && $code >= 100 && $code < 600 ? $code : 200);
    }

    /**
     * @return array<string, mixed>
     */
    public function getEformAutopay(LegacyUser $user, int $regionId): array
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

    private function dateForDaysLater(int $days, string $timezone): int
    {
        $date = now($timezone)->startOfDay()->addDays($days);

        return $date->getTimestamp() * 1000;
    }
}
