<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class DashboardFeature extends Pure360Model
{
    protected $table = 'dashboard_features';

    /**
     * @return Collection<int, self>
     */
    public static function forRegion(int $regionId): Collection
    {
        return static::onRead()
            ->where('region_id', $regionId)
            ->where('available', 1)
            ->orderBy('sort_order')
            ->get();
    }
}
