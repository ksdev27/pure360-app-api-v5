<?php

namespace App\Models\General;

use Illuminate\Support\Collection;

class Teacher extends GeneralModel
{
    protected $table = 'teacher';

    /**
     * @return array<int, int>
     */
    public static function idsByRegion(int $regionId): array
    {
        if ($regionId < 1) {
            return [];
        }

        return static::onRead()
            ->from('teacher_location')
            ->where('available', 1)
            ->where('region_id', $regionId)
            ->distinct()
            ->orderBy('teacher_id')
            ->pluck('teacher_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $params
     * @return Collection<int, object>
     */
    public static function fetchDetails(array $params, int $regionId = 0): Collection
    {
        $query = static::onRead()
            ->from('teacher as t')
            ->join('teacher_bios as b', 't.id', '=', 'b.teacher_id')
            ->where('t.available', 1)
            ->where('b.available', 1)
            ->where('t.active', 1);

        if (! empty($params['language_id'])) {
            $query->where('b.language_id', (int) $params['language_id']);
        }

        if (! empty($params['region_list'])) {
            $query->whereIn('t.id', $params['region_list']);
        }

        $id = (int) ($params['id'] ?? 0);
        $list = $params['list'] ?? [];

        if ($id || $list !== []) {
            $id ? $query->where('t.id', $id) : $query->whereIn('t.id', $list);
        } else {
            static::applyTypeFilter($query, $params['type'] ?? null);
            static::applyOptionalFilters($query, $params, $regionId);
        }

        if (! empty($params['each'])) {
            $each = (int) $params['each'];
            $page = (int) ($params['page'] ?? 0);
            $offset = $page ? $each * $page - $each : 0;
            $query->limit($each)->offset($offset);
        }

        return $query
            ->select([
                't.id', 't.public', 't.image_url', 't.top_profile_banner', 't.listing_photo',
                't.hexagon_image', 't.is_group_fitness_teacher', 't.is_group_yoga_teacher',
                't.is_pt', 't.is_py', 't.is_fitness_assistant', 't.is_yoga_assistant',
                't.is_nutritionist', 't.is_fuze', 't.is_pilates', 't.is_reset', 't.type',
                't.home_location_id', 'b.language_id', 'b.display_name', 'b.description',
                'b.display_short_name', 'b.quotes', 'b.testimonial', 'b.qualification',
                'b.sport_achievements', 't.last_modified', 't.gender', 'b.personalized_label',
                't.proficiency', 't.work_volume', 't.coaching_portfolio',
                't.body_composition_analysis_score', 't.muslce_growth_coaching',
                't.fat_loss_coaching', 't.image_gallery', 't.trainer_skill',
            ])
            ->orderBy('b.display_name')
            ->get();
    }

    /**
     * @param  array<int, int>  $idList
     * @return array<int, array<int, int>>
     */
    public static function locationIdsByTeacherIds(array $idList, int $regionId): array
    {
        if ($idList === []) {
            return [];
        }

        $rows = static::onRead()
            ->from('teacher_location as t1')
            ->join('pure_locations as t2', 't1.location_id', '=', 't2.id')
            ->whereIn('t1.teacher_id', $idList)
            ->when($regionId > 0, fn ($q) => $q->where('t1.region_id', $regionId))
            ->where('t1.available', 1)
            ->where('t2.public', 1)
            ->orderBy('t1.teacher_id')
            ->orderBy('t1.location_id')
            ->get(['t1.teacher_id', 't1.location_id']);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->teacher_id][] = (int) $row->location_id;
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $idList
     * @return array<int, array<int, int>>
     */
    public static function languageIdsByTeacherIds(array $idList): array
    {
        if ($idList === []) {
            return [];
        }

        $rows = static::onRead()
            ->from('teacher_language')
            ->where('available', 1)
            ->whereIn('teacher_id', $idList)
            ->where('teaching_languages_id', '>', 0)
            ->orderBy('teacher_id')
            ->orderBy('teaching_languages_id')
            ->get(['teacher_id', 'teaching_languages_id']);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->teacher_id][] = (int) $row->teaching_languages_id;
        }

        return $map;
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    private static function applyTypeFilter($query, ?string $type): void
    {
        match ($type) {
            'Y' => $query->where(function ($q) {
                $q->where('t.is_group_yoga_teacher', 1)
                    ->orWhere('t.is_py', 1)
                    ->orWhere('t.is_yoga_assistant', 1);
            }),
            'F' => $query->where(function ($q) {
                $q->where('t.is_group_fitness_teacher', 1)
                    ->orWhere('t.is_fitness_assistant', 1);
            }),
            'R' => $query->where('t.is_reset', 1),
            'PT' => $query->where('t.is_pt', 1),
            'Nutrition' => $query->where('t.is_nutritionist', 1),
            'FUZE' => $query->where('t.is_fuze', 1),
            'Pilates' => $query->where('t.is_pilates', 1),
            default => $query->where(function ($q) {
                $q->where('t.is_group_yoga_teacher', 1)
                    ->orWhere('t.is_py', 1)
                    ->orWhere('t.is_yoga_assistant', 1)
                    ->orWhere('t.is_group_fitness_teacher', 1)
                    ->orWhere('t.is_pt', 1)
                    ->orWhere('t.is_fitness_assistant', 1)
                    ->orWhere('t.is_nutritionist', 1)
                    ->orWhere('t.is_reset', 1)
                    ->orWhere('t.is_pilates', 1);
            }),
        };
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     * @param  array<string, mixed>  $params
     */
    private static function applyOptionalFilters($query, array $params, int $regionId): void
    {
        if (! empty($params['language_id']) && ! empty($params['term'])) {
            $query->where('b.display_name', 'like', '%'.$params['term'].'%');
        }
    }
}
