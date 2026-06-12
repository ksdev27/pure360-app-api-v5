<?php

namespace App\Models\Pure360;

use Illuminate\Support\Collection;

class PureLocation extends Pure360Model
{
    protected $table = 'pure_locations';

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, object>
     */
    public static function fetchWithDetails(array $params): Collection
    {
        $query = static::onRead()
            ->from('pure_locations as i')
            ->join('pure_location_details as d', 'i.id', '=', 'd.location_id')
            ->where('i.available', 1)
            ->where('d.available', 1);

        if (! empty($params['isPublic'])) {
            $query->where('i.public', 1);
        }

        if (! empty($params['region_id'])) {
            $query->where('i.region_id', (int) $params['region_id']);
        }

        if (! empty($params['language_id'])) {
            $query->where('d.language_id', (int) $params['language_id']);
        }

        $id = (int) ($params['id'] ?? 0);
        $list = $params['list'] ?? [];

        if ($id || $list !== []) {
            if ($id) {
                $query->where('i.id', $id);
            } else {
                $query->whereIn('i.id', $list);
            }
        } else {
            $type = $params['type'] ?? null;
            if ($type === 'Y') {
                $query->where('i.is_yoga', 1);
            } elseif ($type === 'F') {
                $query->where('i.is_fitness', 1);
            } elseif ($type === 'R') {
                $query->where('i.is_reset', 1);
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

        return $query
            ->select([
                'i.id',
                'i.location_code',
                'i.region_id',
                'i.latitude',
                'i.longitude',
                'i.is_yoga',
                'i.is_fitness',
                'i.image_link',
                'i.contact_no',
                'i.public',
                'i.crm_location_id',
                'i.is_fuze',
                'i.is_pilates',
                'i.is_reset',
                'i.is_session_base',
                'd.language_id',
                'd.name',
                'd.short_name',
                'd.address',
                'd.opening_hour',
                'd.district',
                'i.is_online',
                'i.wechat_location_id',
                'i.virtual_tour_link',
            ])
            ->orderBy('d.name')
            ->get();
    }
}
