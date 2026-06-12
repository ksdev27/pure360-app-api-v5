<?php

namespace App\Services\Catalog;

use App\Models\General\ClassType;
use App\Models\General\Language;
use App\Services\Catalog\Concerns\ParsesCatalogQuery;
use App\Support\Business\Sectors;
use App\Support\Catalog\CatalogListBuilder;
use App\Support\Catalog\ParseIdsInput;
use Illuminate\Support\Facades\Cache;

class ClassTypeCatalogService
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
        $list = ParseIdsInput::parse($query['list'] ?? null);
        $id = (int) ($query['id'] ?? 0);

        if ($regionId < 1 && $list === [] && $id < 1) {
            return [];
        }

        $all = $query['all'] ?? false;
        $all = $all && $all !== 'false' && $all !== '0';
        $checkActive = ($list === [] && $id < 1) ? 1 : 0;

        $params = $this->catalogQueryParams($query);
        $params['type'] = Sectors::normalize($query['type'] ?? null);
        $params['list'] = $list;
        $params['id'] = $id;
        $params['category_ids'] = ParseIdsInput::parse($query['category_id'] ?? null);
        $params['region_list'] = ($list !== [] || $id > 0)
            ? false
            : ClassType::idsByRegion($regionId, ! $all);

        $cacheKey = 'classtypes_'.md5(json_encode($query));

        return Cache::remember($cacheKey, 3600, function () use ($params, $query, $regionId, $checkActive) {
            $rows = ClassType::fetchDetails($params, (bool) $checkActive)->map(fn ($r) => (array) $r)->all();
            $ids = array_column($rows, 'id');
            $locMap = ClassType::locationIdsByClassTypeIds($ids, $regionId);
            $need = $this->needFields($query);

            $built = $this->catalogListBuilder->build(
                $rows,
                Language::codesById(),
                [
                    'string' => ['sector' => 'sector', 'url' => 'url', 'image_link' => 'image'],
                    'int' => ['id' => 'id', 'pillar_id' => 'pillar_id', 'level_id' => 'level_id'],
                    'boolean' => ['is_public' => 'public'],
                    'array' => ['names' => 'name', 'descriptions' => 'description'],
                ],
                $need,
            );

            foreach ($built as &$item) {
                $cid = (int) $item['id'];
                if ($need === [] || in_array('location_ids', $need, true)) {
                    $item['location_ids'] = $locMap[$cid] ?? [];
                }
            }

            return $built;
        });
    }
}
