<?php

namespace App\Services\Catalog;

use App\Models\General\Language;
use App\Models\Pure360\PureLocation;
use App\Services\Catalog\Concerns\ParsesCatalogQuery;
use App\Support\Catalog\CatalogListBuilder;
use Illuminate\Support\Facades\Cache;

class LocationViewService
{
    use ParsesCatalogQuery;

    public function __construct(private readonly CatalogListBuilder $catalogListBuilder) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     */
    public function list(array $query): array
    {
        $regionId = (int) ($query['region_id'] ?? 0);
        if ($regionId < 1) {
            throw new \InvalidArgumentException('Missing Parameters', 405);
        }

        $params = $this->catalogQueryParams($query);
        $params['region_id'] = $regionId;
        $params['isPublic'] = 1;

        $need = $this->needFields($query);
        if ($need !== []) {
            $need[] = 'contact_no';
        }

        return Cache::remember('locations_v3_'.md5(json_encode($params + ['need' => $need])), 3600, function () use ($params, $need) {
            $rows = PureLocation::fetchWithDetails($params)->map(fn ($row) => (array) $row)->all();

            return $this->catalogListBuilder->build(
                $rows,
                Language::codesById(),
                [
                    'string' => [
                        'code' => 'location_code',
                        'image_link' => 'image_link',
                        'contact_no' => 'contact_no',
                        'latitude' => 'latitude',
                        'longitude' => 'longitude',
                        'virtual_tour_link' => 'virtual_tour_link',
                    ],
                    'int' => [
                        'region_id' => 'region_id',
                        'crm_location_id' => 'crm_location_id',
                        'wechat_location_id' => 'wechat_location_id',
                    ],
                    'boolean' => [
                        'is_yoga' => 'is_yoga',
                        'is_fitness' => 'is_fitness',
                        'is_public' => 'public',
                        'is_fuze' => 'is_fuze',
                        'is_pilates' => 'is_pilates',
                        'is_online' => 'is_online',
                        'is_reset' => 'is_reset',
                        'is_session_base' => 'is_session_base',
                    ],
                    'array' => [
                        'names' => 'name',
                        'short_name' => 'short_name',
                        'address' => 'address',
                        'additional_info' => 'opening_hour',
                        'district' => 'district',
                    ],
                ],
                $need,
            );
        });
    }
}
