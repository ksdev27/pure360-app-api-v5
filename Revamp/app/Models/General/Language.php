<?php

namespace App\Models\General;

use Illuminate\Support\Facades\Cache;

class Language extends GeneralModel
{
    protected $table = 'languages';

    /**
     * @return array<int, string>
     */
    public static function codesById(): array
    {
        return Cache::remember('language_codes', 3600, function () {
            return static::onRead()
                ->where('available', '1')
                ->pluck('code', 'id')
                ->all();
        });
    }
}
