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

    /**
     * @return array<string, mixed>|null
     */
    public static function latestRule(
        string $type,
        int $regionId,
        string $launchKey = 'launch',
        ?int $time = null,
    ): ?array {
        $raw = static::valueByType($type, $regionId);
        if ($raw === null || $raw === '') {
            return null;
        }

        $rules = json_decode($raw, true);
        if (! is_array($rules)) {
            return null;
        }

        $time ??= time();
        $selected = null;

        foreach ($rules as $rule) {
            if (! is_array($rule) || ! isset($rule[$launchKey])) {
                continue;
            }

            if ($time >= (int) $rule[$launchKey]) {
                if ($selected === null || (int) $rule[$launchKey] > (int) $selected[$launchKey]) {
                    $selected = $rule;
                }
            }
        }

        return $selected;
    }
}
