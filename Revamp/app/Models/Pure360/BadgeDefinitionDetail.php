<?php

namespace App\Models\Pure360;

class BadgeDefinitionDetail extends Pure360Model
{
    protected $table = 'badge_definition_details';

    public static function findForBadgeAndLanguage(int $badgeId, int $languageId): ?self
    {
        return static::onRead()
            ->where('badge_id', $badgeId)
            ->where('language_id', $languageId)
            ->where('available', 1)
            ->first();
    }
}
