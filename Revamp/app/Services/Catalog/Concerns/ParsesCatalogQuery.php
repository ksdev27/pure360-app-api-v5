<?php

namespace App\Services\Catalog\Concerns;

use App\Support\Business\Sectors;
use App\Support\Catalog\ParseIdsInput;

trait ParsesCatalogQuery
{
    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function catalogQueryParams(array $query): array
    {
        return [
            'language_id' => (int) ($query['language_id'] ?? 0),
            'region_id' => (int) ($query['region_id'] ?? 0),
            'each' => (int) ($query['each'] ?? 0),
            'page' => (int) ($query['page'] ?? 0),
            'type' => Sectors::normalize($query['type'] ?? null),
            'term' => (string) ($query['term'] ?? ''),
            'list' => ParseIdsInput::parse($query['list'] ?? null),
            'id' => (int) ($query['id'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, string>
     */
    protected function needFields(array $query): array
    {
        $need = $query['need'] ?? [];
        if (! is_array($need)) {
            return $need !== '' && $need !== null ? [(string) $need] : [];
        }

        return array_values(array_filter(array_map('strval', $need)));
    }
}
