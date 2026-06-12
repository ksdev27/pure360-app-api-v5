<?php

namespace App\Services\Catalog;

use App\Models\General\ClassFilterView;
use App\Services\RegionContext;

class FilterListService
{
    public function __construct(private readonly RegionContext $regionContext) {}

    /**
     * @return array<string, mixed>
     */
    public function list(int $regionId): array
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

    private function dateForDaysLater(int $days, string $timezone): int
    {
        $date = now($timezone)->startOfDay()->addDays($days);

        return $date->getTimestamp() * 1000;
    }
}
