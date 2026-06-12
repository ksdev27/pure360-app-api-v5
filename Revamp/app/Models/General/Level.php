<?php

namespace App\Models\General;

use App\Support\Business\Sectors;
use Illuminate\Support\Collection;

class Level extends GeneralModel
{
    protected $table = 'levels';

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, object>
     */
    public static function fetchWithDetails(array $params): Collection
    {
        $query = static::onRead()
            ->from('levels as l')
            ->join('level_details as d', 'l.id', '=', 'd.level_id')
            ->where('l.available', 1)
            ->where('d.available', 1)
            ->select('l.id', 'l.sector', 'd.language_id', 'd.name', 'd.description');

        if (! empty($params['language_id'])) {
            $query->where('d.language_id', (int) $params['language_id']);
        }

        $id = (int) ($params['id'] ?? 0);
        $list = $params['list'] ?? [];

        if ($id || $list !== []) {
            if ($id) {
                $query->where('l.id', $id);
            } else {
                $query->whereIn('l.id', $list);
            }
        } else {
            $sector = Sectors::normalize($params['type'] ?? null);
            if ($sector) {
                $query->where('l.sector', $sector);
            }

            if (! empty($params['language_id']) && ! empty($params['term'])) {
                $query->where('d.name', 'like', '%'.$params['term'].'%');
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
