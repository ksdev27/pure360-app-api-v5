<?php

namespace App\Services\Catalog;

use App\Models\General\Language;
use App\Models\Pure360\ClassMood;
use App\Services\Catalog\Concerns\ParsesCatalogQuery;
use App\Support\Catalog\CatalogListBuilder;

class ClassMoodViewService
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
        $rows = ClassMood::fetchWithDetails($params)->map(fn ($row) => (array) $row)->all();

        return $this->catalogListBuilder->build(
            $rows,
            Language::codesById(),
            [
                'string' => ['color' => 'color'],
                'int' => ['id' => 'id'],
                'array' => ['names' => 'name'],
            ],
            $this->needFields($query),
        );
    }
}
