<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class BusinessSetting extends Pure360Model
{
    protected $table = 'business_setting';

    public static function valueByType(string $type, int $regionId): ?string
    {
        return static::onRead()
            ->where('type', $type)
            ->where('region_id', $regionId)
            ->value('value');
    }

    public static function findByType(string $type, int $regionId): ?self
    {
        return static::onRead()
            ->where('type', $type)
            ->where('region_id', $regionId)
            ->first();
    }

    /**
     * @return array<string, string>
     */
    public static function mapByRegion(int $regionId): array
    {
        return static::onRead()
            ->where('region_id', $regionId)
            ->get()
            ->mapWithKeys(fn ($row) => [$row->type => $row->value])
            ->all();
    }
}
