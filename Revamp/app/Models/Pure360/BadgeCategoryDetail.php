<?php

namespace App\Models\Pure360;

class BadgeCategoryDetail extends Pure360Model
{
    protected $table = 'badge_category_details';

    public static function findForCategoryAndLanguage(int $categoryId, int $languageId): ?self
    {
        return static::onRead()
            ->where('badge_category_id', $categoryId)
            ->where('language_id', $languageId)
            ->where('available', 1)
            ->first();
    }
}
