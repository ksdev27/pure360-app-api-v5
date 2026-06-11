<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class DashboardUrl extends Pure360Model
{
    protected $table = 'dashboard_urls';

    /**
     * @return Collection<int, self>
     */
    public static function availableForRegion(int $regionId): Collection
    {
        return static::onRead()
            ->where('available', 1)
            ->when($regionId > 0, fn ($q) => $q->where('region_id', $regionId))
            ->get();
    }
}
