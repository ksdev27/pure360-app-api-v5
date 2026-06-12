<?php

namespace App\Models\Pure360;

use Illuminate\Support\Collection;

class ClassMood extends Pure360Model
{
    protected $table = 'class_mood';

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, object>
     */
    public static function fetchWithDetails(array $params): Collection
    {
        $query = static::onRead()
            ->from('class_mood as m')
            ->join('class_mood_details as d', 'm.id', '=', 'd.class_mood_id')
            ->where('m.available', 1)
            ->where('d.available', 1)
            ->select('m.id', 'm.color', 'd.language_id', 'd.name');

        if (! empty($params['language_id'])) {
            $query->where('d.language_id', (int) $params['language_id']);
        }

        $id = (int) ($params['id'] ?? 0);
        $list = $params['list'] ?? [];

        if ($id || $list !== []) {
            if ($id) {
                $query->where('m.id', $id);
            } else {
                $query->whereIn('m.id', $list);
            }
        } elseif (! empty($params['language_id']) && ! empty($params['term'])) {
            $query->where('d.name', 'like', '%'.$params['term'].'%');
        }

        if (! empty($params['each'])) {
            $each = (int) $params['each'];
            $page = (int) ($params['page'] ?? 0);
            $offset = $page ? $each * $page - $each : 0;
            $query->limit($each)->offset($offset);
        }

        return $query->orderBy('d.name')->get();
    }
}
