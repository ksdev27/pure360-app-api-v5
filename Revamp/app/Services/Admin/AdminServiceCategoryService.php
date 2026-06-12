<?php

namespace App\Services\Admin;

use App\Models\Clients\ServiceCategory;

class AdminServiceCategoryService
{
    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     */
    public function list(array $query): array
    {
        $regionId = (int) ($query['region_id'] ?? 1);
        $onlineOnly = isset($query['online_only']) ? (int) $query['online_only'] : null;

        return ServiceCategory::forRegion($regionId, $onlineOnly)
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'region_id' => (int) $row->region_id,
                'service_category_id' => (int) $row->service_category_id,
                'late_cancel' => (int) $row->late_cancel,
                'online_only' => (bool) $row->online_only,
                'name' => (string) ($row->name ?? ''),
                'region_code' => (string) ($row->region_code ?? ''),
            ])
            ->values()
            ->all();
    }
}
