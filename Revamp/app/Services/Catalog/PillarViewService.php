<?php

namespace App\Services\Catalog;

use App\Models\General\Language;
use App\Models\General\Pillar;
use App\Services\Catalog\Concerns\ParsesCatalogQuery;
use App\Support\Catalog\CatalogListBuilder;
use Illuminate\Support\Facades\Cache;

class PillarViewService
{
    use ParsesCatalogQuery;

    public function __construct(private readonly CatalogListBuilder $catalogListBuilder) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     */
    public function list(array $query): array
    {
        $params = $this->catalogQueryParams($query);
        $params['api_version'] = (int) ($query['api_version'] ?? 0);

        return Cache::remember('pillars_'.md5(json_encode($params)), 3600, function () use ($params, $query) {
            $rows = Pillar::fetchWithDetails($params)->map(fn ($row) => (array) $row)->all();

            return $this->catalogListBuilder->build(
                $rows,
                Language::codesById(),
                [
                    'string' => ['color' => 'color', 'sector' => 'sector', 'code' => 'code'],
                    'int' => ['id' => 'id'],
                    'array' => ['names' => 'name', 'descriptions' => 'description'],
                ],
                $this->needFields($query),
            );
        });
    }
}
