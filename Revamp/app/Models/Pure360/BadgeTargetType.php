<?php

namespace App\Models\Pure360;

class BadgeTargetType extends Pure360Model
{
    protected $table = 'badge_target_type';

    public static function findById(int $id): ?self
    {
        return static::onRead()->where('id', $id)->first();
    }
}
