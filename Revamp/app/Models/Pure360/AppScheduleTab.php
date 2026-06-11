<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class AppScheduleTab extends Pure360Model
{
    protected $table = 'app_schedule_tab';

    /**
     * @return Collection<int, self>
     */
    public static function forRegionAndLanguage(int $regionId, int $languageId): Collection
    {
        return static::onRead()
            ->where('region_id', $regionId)
            ->where('language_id', $languageId)
            ->orderBy('sort_order')
            ->get();
    }
}
