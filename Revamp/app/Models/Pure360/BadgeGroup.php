<?php

namespace App\Models\Pure360;

class BadgeGroup extends Pure360Model
{
    protected $table = 'badge_groups';

    public static function findAvailable(int $id): ?self
    {
        return static::onRead()
            ->where('id', $id)
            ->where('available', 1)
            ->first();
    }
}
