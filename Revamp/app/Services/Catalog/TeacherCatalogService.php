<?php

namespace App\Services\Catalog;

use App\Models\General\Language;
use App\Models\General\Teacher;
use App\Models\LegacyUser;
use App\Services\Catalog\Concerns\ParsesCatalogQuery;
use App\Support\Catalog\CatalogListBuilder;
use App\Support\Catalog\ParseIdsInput;
use App\Support\Media\ImageUrlBuilder;
use Illuminate\Support\Facades\Cache;

class TeacherCatalogService
{
    use ParsesCatalogQuery;

    private const TEACHER_TYPES = ['Y', 'F', 'R', 'PT', 'Nutrition', 'FUZE', 'Pilates'];

    public function __construct(private readonly CatalogListBuilder $catalogListBuilder) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     */
    public function list(array $query, ?LegacyUser $user = null): array
    {
        $regionId = (int) ($query['region_id'] ?? 0);
        $list = ParseIdsInput::parse($query['list'] ?? null);
        $id = (int) ($query['id'] ?? 0);

        if ($regionId < 1 && $list === [] && $id < 1) {
            return [];
        }

        $type = $query['type'] ?? null;
        if (! in_array($type, self::TEACHER_TYPES, true)) {
            $type = null;
        }

        $params = $this->catalogQueryParams($query);
        $params['type'] = $type;
        $params['list'] = $list;
        $params['id'] = $id;
        $params['region_list'] = ($list !== [] || $id > 0)
            ? false
            : Teacher::idsByRegion($regionId);

        $cacheKey = 'teachers_'.md5(json_encode($query).($user?->id ?? ''));

        return Cache::remember($cacheKey, 3600, function () use ($params, $query, $regionId, $user) {
            $rows = Teacher::fetchDetails($params, $regionId)->map(fn ($r) => (array) $r)->all();
            $ids = array_column($rows, 'id');
            $locMap = Teacher::locationIdsByTeacherIds($ids, $regionId);
            $langMap = Teacher::languageIdsByTeacherIds($ids);
            $languageCodes = Language::codesById();
            $need = $this->needFields($query);

            $built = $this->catalogListBuilder->build(
                $rows,
                $languageCodes,
                [
                    'string' => [
                        'gender' => 'gender',
                        'trainer_skill' => 'trainer_skill',
                    ],
                    'boolean' => [
                        'is_group_yoga' => 'is_group_yoga_teacher',
                        'is_group_fitness' => 'is_group_fitness_teacher',
                        'is_pt' => 'is_pt',
                        'is_py' => 'is_py',
                        'is_public' => 'public',
                        'is_nutritionist' => 'is_nutritionist',
                        'is_fuze' => 'is_fuze',
                        'is_pilates' => 'is_pilates',
                        'is_reset' => 'is_reset',
                    ],
                    'int' => [
                        'home_location_id' => 'home_location_id',
                        'proficiency' => 'proficiency',
                        'work_volume' => 'work_volume',
                        'coaching_portfolio' => 'coaching_portfolio',
                        'body_composition_analysis_score' => 'body_composition_analysis_score',
                        'muslce_growth_coaching' => 'muslce_growth_coaching',
                        'fat_loss_coaching' => 'fat_loss_coaching',
                    ],
                    'array' => [
                        'names' => 'display_name',
                        'short_names' => 'display_short_name',
                        'descriptions' => 'description',
                        'personalized_label' => 'personalized_label',
                        'quotes' => 'quotes',
                        'testimonial' => 'testimonial',
                        'qualification' => 'qualification',
                        'sport_achievements' => 'sport_achievements',
                    ],
                ],
                $need,
            );

            foreach ($built as &$teacher) {
                $tid = (int) $teacher['id'];
                if ($need === [] || in_array('location_ids', $need, true)) {
                    $teacher['location_ids'] = $locMap[$tid] ?? [];
                }
                if ($need === [] || in_array('language_ids', $need, true)) {
                    $teacher['language_ids'] = $langMap[$tid] ?? [];
                }
                if ($need === [] || in_array('sector', $need, true)) {
                    $teacher['sector'] = $this->resolveSector($rows, $tid);
                }
                foreach (['image_link' => 'image_url', 'top_profile_banner' => 'top_profile_banner', 'listing_photo' => 'listing_photo', 'hexagon_image' => 'hexagon_image'] as $out => $src) {
                    if ($need === [] || in_array($out, $need, true)) {
                        $row = collect($rows)->firstWhere('id', $tid);
                        $teacher[$out] = ImageUrlBuilder::build($row[$src] ?? '', $row['last_modified'] ?? null);
                    }
                }
            }

            return $built;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function resolveSector(array $rows, int $id): ?string
    {
        $row = collect($rows)->firstWhere('id', $id);
        if (! $row) {
            return null;
        }
        if (! empty($row['is_group_fitness_teacher']) || ! empty($row['is_fitness_assistant']) || ! empty($row['is_pt'])) {
            return 'F';
        }
        if (! empty($row['is_group_yoga_teacher']) || ! empty($row['is_yoga_assistant']) || ! empty($row['is_py'])) {
            return 'Y';
        }
        if (! empty($row['is_reset'])) {
            return 'R';
        }

        return null;
    }
}
