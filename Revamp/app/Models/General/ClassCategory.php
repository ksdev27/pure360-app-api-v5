<?php

namespace App\Models\General;

use App\Support\Business\Sectors;
use Illuminate\Support\Collection;

class ClassCategory extends GeneralModel
{
    protected $table = 'class_category';

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, self>
     */
    public static function fetchCategories(array $params): Collection
    {
        $query = static::onRead()->where('available', 1);

        $id = (int) ($params['id'] ?? 0);
        $list = $params['list'] ?? [];

        if ($id || $list !== []) {
            if ($id) {
                $query->where('id', $id);
            } else {
                $query->whereIn('id', $list);
            }
        } elseif (! empty($params['type'])) {
            $sector = Sectors::normalize($params['type']);
            if ($sector) {
                $query->where('sector', $sector);
            }
        }

        if (! empty($params['each'])) {
            $each = (int) $params['each'];
            $page = (int) ($params['page'] ?? 0);
            $offset = $page ? $each * $page - $each : 0;
            $query->limit($each)->offset($offset);
        }

        return $query->get();
    }
}
