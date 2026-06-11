<?php

namespace App\Models\General;

class ClassFilterView extends GeneralModel
{
    protected $table = 'get_class_by_three_weeks';

    /**
     * @return array<int, int>
     */
    public static function distinctIdsForField(
        int $regionId,
        string $field,
        int $startMin,
        int $startMax,
    ): array {
        return static::onRead()
            ->select($field)
            ->distinct()
            ->where('region_id', $regionId)
            ->where('available', '1')
            ->where('start_datetime', '<=', $startMax)
            ->where('start_datetime', '>=', $startMin)
            ->orderBy($field)
            ->pluck($field)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id !== 0)
            ->values()
            ->all();
    }
}
