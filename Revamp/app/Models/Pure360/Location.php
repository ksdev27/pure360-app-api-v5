<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class Location extends Pure360Model
{
    protected $table = 'locations';

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, self>
     */
    public static function available(array $filters = []): Collection
    {
        $query = static::onRead()->where('available', 1);

        if (! empty($filters['region_id'])) {
            $query->where('region_id', $filters['region_id']);
        }

        return $query->get();
    }
}
