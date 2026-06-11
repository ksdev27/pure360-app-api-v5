<?php

namespace App\Models\General;

use Illuminate\Database\Eloquent\Collection;

class Region extends GeneralModel
{
    protected $table = 'regions';

    /**
     * @return Collection<int, self>
     */
    public static function available(): Collection
    {
        return static::onRead()->where('available', '1')->get();
    }
}
