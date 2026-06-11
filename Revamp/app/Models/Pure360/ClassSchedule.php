<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class ClassSchedule extends Pure360Model
{
    protected $table = 'classes';

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, self>
     */
    public static function search(array $filters = [], int $limit = 100): Collection
    {
        $query = static::onRead()->orderBy('start_time');

        if (! empty($filters['region_id'])) {
            $query->where('region_id', $filters['region_id']);
        }

        if (! empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        return $query->limit($limit)->get();
    }
}
