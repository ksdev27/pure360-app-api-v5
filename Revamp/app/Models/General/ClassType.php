<?php

namespace App\Models\General;

use Illuminate\Support\Collection;

class ClassType extends GeneralModel
{
    protected $table = 'class_types';

    /**
     * @return array<int, int>
     */
    public static function idsByRegion(int $regionId, bool $onlyScheduled = true): array
    {
        if ($regionId < 1) {
            return [];
        }

        if ($onlyScheduled) {
            $pure360 = config('database.connections.pure360.database');
            $today = now(config("region.regions.{$regionId}.timezone", 'Asia/Hong_Kong'))
                ->startOfDay()
                ->getTimestamp() * 1000;

            return static::onRead()
                ->from('class_type_location as ctl')
                ->join("{$pure360}.classes as c", 'c.class_type_id', '=', 'ctl.class_type_id')
                ->where('ctl.region_id', $regionId)
                ->where('ctl.available', 1)
                ->where('c.available', 1)
                ->where('c.is_cancelled', 0)
                ->where('c.start_datetime', '>=', $today)
                ->distinct()
                ->pluck('ctl.class_type_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return static::onRead()
            ->from('class_type_location')
            ->where('region_id', $regionId)
            ->where('available', 1)
            ->distinct()
            ->orderBy('class_type_id')
            ->pluck('class_type_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, object>
     */
    public static function fetchDetails(array $params, bool $checkActive = true): Collection
    {
        $query = static::onRead()
            ->from('class_types as t')
            ->join('class_type_details as d', 't.id', '=', 'd.class_type_id')
            ->where('t.available', 1)
            ->where('d.available', 1);

        if ($checkActive) {
            $query->where('t.active', 1);
        }

        if (! empty($params['language_id'])) {
            $query->where('d.language_id', (int) $params['language_id']);
        }

        if (! empty($params['region_list'])) {
            $query->whereIn('t.id', $params['region_list']);
        }

        $id = (int) ($params['id'] ?? 0);
        $list = $params['list'] ?? [];

        if ($id || $list !== []) {
            $id ? $query->where('t.id', $id) : $query->whereIn('t.id', $list);
        } else {
            if (! empty($params['type'])) {
                $query->where('t.sector', $params['type']);
            }
            if (! empty($params['language_id']) && ! empty($params['term'])) {
                $query->where('d.name', 'like', '%'.$params['term'].'%');
            }
            $query->whereNotNull('t.pillar_id');
        }

        if (! empty($params['category_ids'])) {
            $query->whereIn('t.class_category_id', $params['category_ids']);
        }

        if (! empty($params['each'])) {
            $each = (int) $params['each'];
            $page = (int) ($params['page'] ?? 0);
            $offset = $page ? $each * $page - $each : 0;
            $query->limit($each)->offset($offset);
        }

        return $query
            ->select([
                't.id', 't.pillar_id', 't.level_id', 't.class_category_id', 't.url', 't.image',
                't.sector', 't.public', 't.session_deduction', 'd.language_id', 'd.name',
                'd.description', 'd.consent',
            ])
            ->orderBy('d.name')
            ->get();
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, array<int, int>>
     */
    public static function locationIdsByClassTypeIds(array $ids, int $regionId): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = static::onRead()
            ->from('class_type_location')
            ->whereIn('class_type_id', $ids)
            ->when($regionId > 0, fn ($q) => $q->where('region_id', $regionId))
            ->where('available', 1)
            ->orderBy('class_type_id')
            ->orderBy('location_id')
            ->get(['class_type_id', 'location_id']);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->class_type_id][] = (int) $row->location_id;
        }

        return $map;
    }
}
