<?php

namespace App\Services\Catalog;

use App\Models\LegacyUser;
use App\Models\Pure360\ClassSchedule;

class CatalogService
{
    public function __construct(
        private readonly FilterListService $filterList,
        private readonly RegionViewService $regions,
        private readonly TeacherCatalogService $teachers,
        private readonly ClassTypeCatalogService $classTypes,
        private readonly LocationViewService $locations,
        private readonly LevelViewService $levels,
        private readonly PillarViewService $pillars,
        private readonly ClassMoodViewService $classMoods,
        private readonly ClassCategoryViewService $classCategories,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function filters(int $regionId): array
    {
        return $this->filterList->list($regionId);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function regions(array $query): array
    {
        return $this->regions->list($query);
    }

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
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function teachers(array $filters = [], ?LegacyUser $user = null): array
    {
        return $this->teachers->list($filters, $user);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function classTypes(array $filters = []): array
    {
        return $this->classTypes->list($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function locations(array $filters = []): array
    {
        return $this->locations->list($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function levels(array $filters = []): array
    {
        return $this->levels->list($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function pillars(array $filters = []): array
    {
        return $this->pillars->list($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function classMoods(array $filters = []): array
    {
        return $this->classMoods->list($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function categories(array $filters = []): array
    {
        return $this->classCategories->list($filters);
    }
}
