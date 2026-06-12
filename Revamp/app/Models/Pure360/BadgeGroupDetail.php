<?php

namespace App\Models\Pure360;

class BadgeGroupDetail extends Pure360Model
{
    protected $table = 'badge_group_details';

    public static function findForGroupAndLanguage(int $groupId, int $languageId): ?self
    {
        return static::onRead()
            ->where('badge_group_id', $groupId)
            ->where('language_id', $languageId)
            ->where('available', 1)
            ->first();
    }
}
