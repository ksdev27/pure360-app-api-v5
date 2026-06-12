<?php

namespace App\Models\Pure360;

class BadgeCategory extends Pure360Model
{
    protected $table = 'badge_categories';

    public static function findAvailable(int $id): ?self
    {
        return static::onRead()
            ->where('id', $id)
            ->where('available', 1)
            ->first();
    }
}
