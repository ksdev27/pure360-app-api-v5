<?php

namespace App\Services\Catalog;

use App\Models\General\ClassCategory;
use App\Models\General\ClassCategoryDetail;
use App\Models\General\Language;
use App\Support\Business\Sectors;
use App\Support\Catalog\ParseIdsInput;
use Illuminate\Support\Facades\Cache;

class ClassCategoryViewService
{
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

        $params = [
            'region_id' => $regionId,
            'language_id' => (int) ($query['language_id'] ?? 0),
            'each' => (int) ($query['each'] ?? 0),
            'page' => (int) ($query['page'] ?? 0),
            'type' => Sectors::normalize($query['sector'] ?? null),
            'list' => ParseIdsInput::parse($query['list'] ?? null),
            'id' => (int) ($query['id'] ?? 0),
        ];

        return Cache::remember('class_category_'.md5(json_encode($params)), 3600, function () use ($params) {
            $languageCodes = Language::codesById();
            $categories = ClassCategory::fetchCategories($params);
            $ids = $categories->pluck('id')->map(fn ($id) => (int) $id)->all();
            $details = ClassCategoryDetail::forCategories($ids, $params['language_id'] ?: null);

            $detailsByCategory = [];
            foreach ($details as $detail) {
                $detailsByCategory[(int) $detail->class_category_id][] = $detail;
            }

            $list = [];
            foreach ($categories as $cat) {
                $item = [
                    'id' => (int) $cat->id,
                    'names' => [],
                    'sector' => $cat->sector,
                ];

                foreach ($detailsByCategory[(int) $cat->id] ?? [] as $detail) {
                    $langId = (int) $detail->language_id;
                    if (isset($languageCodes[$langId])) {
                        $item['names'][$languageCodes[$langId]] = $detail->name;
                    }
                }

                $list[] = $item;
            }

            return $list;
        });
    }
}
