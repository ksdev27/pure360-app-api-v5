<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class DashboardUpSellingBar extends Pure360Model
{
    protected $table = 'dashboard_up_selling_bar';

    /**
     * @return Collection<int, self>
     */
    public static function availableForRegion(int $regionId): Collection
    {
        return static::onRead()
            ->where('available', 1)
            ->when($regionId > 0, fn ($q) => $q->where('region_id', $regionId))
            ->orderBy('group_id')
            ->orderBy('orders')
            ->orderBy('language_id')
            ->get();
    }
}
