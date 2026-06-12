<?php

namespace App\Models\General;

use Illuminate\Support\Collection;

class ClassCategoryDetail extends GeneralModel
{
    protected $table = 'class_category_detail';

    /**
     * @param  array<int, int>  $categoryIds
     * @return Collection<int, self>
     */
    public static function forCategories(array $categoryIds, ?int $languageId = null): Collection
    {
        if ($categoryIds === []) {
            return collect();
        }

        $query = static::onRead()
            ->where('available', 1)
            ->whereIn('class_category_id', $categoryIds);

        if ($languageId) {
            $query->where('language_id', $languageId);
        }

        return $query->get();
    }
}
