<?php

namespace App\Services\Catalog;

use App\Models\Pure360\ClassSchedule;
use App\Models\Pure360\Location;
use App\Models\Pure360\Teacher;

class CatalogService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function schedules(array $filters = []): array
    {
        return ClassSchedule::search($filters)
            ->map(fn ($row) => $row->toArray())
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function teachers(array $filters = []): array
    {
        return Teacher::available($filters)
            ->map(fn ($row) => $row->toArray())
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function locations(array $filters = []): array
    {
        return Location::available($filters)
            ->map(fn ($row) => $row->toArray())
            ->all();
    }
}
