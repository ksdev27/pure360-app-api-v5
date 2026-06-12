<?php

namespace App\Models\General;

use App\Support\Business\Sectors;
use Illuminate\Support\Collection;

class Pillar extends GeneralModel
{
    protected $table = 'pillars';

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, object>
     */
    public static function fetchWithDetails(array $params): Collection
    {
        $query = static::onRead()
            ->from('pillars as p')
            ->join('pillar_details as d', 'p.id', '=', 'd.pillar_id')
            ->where('p.available', 1)
            ->where('d.available', 1);

        if (empty($params['api_version'])) {
            $query->where('p.code', '!=', 'fuze');
        }

        if (! empty($params['language_id'])) {
            $query->where('d.language_id', (int) $params['language_id']);
        }

        $id = (int) ($params['id'] ?? 0);
        $list = $params['list'] ?? [];

        if ($id || $list !== []) {
            if ($id) {
                $query->where('p.id', $id);
            } else {
                $query->whereIn('p.id', $list);
            }
        } else {
            $sector = Sectors::normalize($params['type'] ?? null);
            if ($sector) {
                $query->where('p.sector', $sector);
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

        return $query->select('p.id', 'p.sector', 'p.color', 'p.code', 'd.language_id', 'd.name', 'd.description')->get();
    }
}
