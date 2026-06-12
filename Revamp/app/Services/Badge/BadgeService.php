<?php

namespace App\Services\Badge;

use App\Models\LegacyStaff;
use App\Models\Pure360\BadgeCategory;
use App\Models\Pure360\BadgeCategoryDetail;
use App\Models\Pure360\BadgeDefinition;
use App\Models\Pure360\BadgeDefinitionDetail;
use App\Models\Pure360\BadgeGroup;
use App\Models\Pure360\BadgeGroupDetail;
use App\Models\Pure360\BadgeTargetType;
use App\Models\Pure360\BusinessSetting;
use App\Models\Pure360\MemberBadgeProgress;
use App\Models\Pure360\MemberBadgeReward;
use App\Services\RegionContext;
use DateTime;
use DateTimeZone;

class BadgeService
{
    /** @var array<int, BadgeTargetType|null> */
    private array $targetTypeCache = [];

    public function __construct(
        private readonly RegionContext $regionContext,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     */
    public function list(array $query, int $clientId): array
    {
        $regionId = (int) ($query['region_id'] ?? 0);
        $languageId = (int) ($query['language_id'] ?? 0);

        if (! $this->isBadgeFeatureEnabled($regionId)) {
            return [];
        }

        $defaultOp = BusinessSetting::valueByType('badge_filter_default_op', $regionId) ?? 'eq';

        $startDateMs = $this->coerceFilterDateToMs($query['start_date'] ?? null, true);
        $endDateMs = $this->coerceFilterDateToMs($query['end_date'] ?? null, false);
        $startDateOp = $query['start_date_op'] ?? $defaultOp;
        $endDateOp = $query['end_date_op'] ?? $defaultOp;
        $includeFuture = $this->parseBool($query['include_future'] ?? null, true);
        $includePast = $this->parseBool($query['include_past'] ?? null, true);
        $availabilityCsv = $query['availability_status'] ?? null;
        $isGroup = $query['is_group'] ?? null;
        $isAchieved = $query['is_achieved'] ?? null;
        $isSeen = $query['is_seen'] ?? null;
        $badgeCategoryId = $query['badge_category_id'] ?? null;
        $sortDirection = strtolower((string) ($query['sort_order'] ?? '')) === 'asc' ? 'asc' : 'desc';

        $nowMs = (int) (microtime(true) * 1000);

        $badges = BadgeDefinition::findForList([
            'badge_category_id' => $badgeCategoryId ? (int) $badgeCategoryId : null,
            'start_date_ms' => $startDateMs,
            'start_date_op' => $startDateOp,
            'end_date_ms' => $endDateMs,
            'end_date_op' => $endDateOp,
            'include_future' => $includeFuture,
            'include_past' => $includePast,
            'nowMs' => $nowMs,
        ]);

        $data = [];
        foreach ($badges as $badge) {
            $formatted = $this->formatBadge($badge, $languageId, $clientId, $regionId, $nowMs);
            if ((int) ($badge->reveal_on_award ?? 1) === 0 && (int) $formatted['is_achieved'] !== 1) {
                continue;
            }
            $data[] = $formatted;
        }

        $groupCounts = $this->computeGroupCounts($data);
        foreach ($data as &$badgeRow) {
            $gid = $badgeRow['badge_group_id'];
            if ($gid !== null && is_array($badgeRow['badge_group']) && isset($groupCounts[$gid])) {
                $badgeRow['badge_group']['total_badge_group_count'] = $groupCounts[$gid]['total'];
                $badgeRow['badge_group']['achieved_badge_group_count'] = $groupCounts[$gid]['achieved'];
            }
        }
        unset($badgeRow);

        if (! empty($availabilityCsv)) {
            $allowed = array_filter(array_map('trim', explode(',', (string) $availabilityCsv)));
            if ($allowed !== []) {
                $data = array_values(array_filter($data, fn ($b) => in_array($b['availability_status'], $allowed, true)));
            }
        }

        if ($isAchieved === '1' || $isAchieved === '0') {
            $target = (int) $isAchieved;
            $data = array_values(array_filter($data, fn ($b) => $b['is_achieved'] === $target));
        }

        if ($isSeen === '1' || $isSeen === '0') {
            $wantSeen = $isSeen === '1';
            $data = array_values(array_filter($data, function ($b) use ($wantSeen) {
                $seen = $b['last_seen_at'] !== null;

                return $wantSeen ? $seen : ! $seen;
            }));
        }

        $data = $this->sortBySortOrder($data, $sortDirection);

        if ($isGroup === '1') {
            $data = $this->groupByBadgeGroup($data, $languageId, $sortDirection, $groupCounts);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function detail(array $query, int $clientId): array
    {
        $badgeId = (int) ($query['badge_id'] ?? 0);
        $languageId = (int) ($query['language_id'] ?? 0);
        $regionId = (int) ($query['region_id'] ?? 0);

        if (! $this->isBadgeFeatureEnabled($regionId)) {
            throw new \RuntimeException('Badge not found', 404);
        }

        $badge = BadgeDefinition::findAvailable($badgeId);

        if ($badge === null || $this->isSecretUnearned($badge, $clientId)) {
            throw new \RuntimeException('Badge not found', 404);
        }

        return $this->formatBadge($badge, $languageId, $clientId, $regionId);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{nodes: array<int, array<string, mixed>>, edges: array<int, array<string, int>>}
     */
    public function tree(array $query): array
    {
        $badgeId = (int) ($query['badge_id'] ?? 0);
        $languageId = (int) ($query['language_id'] ?? 0);
        $regionId = (int) ($query['region_id'] ?? 0);

        $empty = ['nodes' => [], 'edges' => []];

        if (! $this->isBadgeFeatureEnabled($regionId)) {
            return $empty;
        }

        $allBadges = BadgeDefinition::allAvailable();

        $badgeMap = [];
        $parentMap = [];
        $childMap = [];
        foreach ($allBadges as $b) {
            $badgeMap[$b->id] = $b;
            $prereqs = BadgeDefinition::parsePrerequisiteIds($b->prerequisite_badge_ids);
            $parentMap[$b->id] = $prereqs;
            foreach ($prereqs as $pid) {
                $childMap[$pid][] = (int) $b->id;
            }
        }

        if (! isset($badgeMap[$badgeId])) {
            return $empty;
        }

        $connected = [];
        $queue = [$badgeId];
        while ($queue !== []) {
            $current = array_shift($queue);
            if (in_array($current, $connected, true)) {
                continue;
            }
            $connected[] = $current;
            foreach (($parentMap[$current] ?? []) as $pid) {
                if (isset($badgeMap[$pid]) && ! in_array($pid, $connected, true)) {
                    $queue[] = $pid;
                }
            }
            foreach (($childMap[$current] ?? []) as $cid) {
                if (! in_array($cid, $connected, true)) {
                    $queue[] = $cid;
                }
            }
        }

        $nodes = [];
        $edges = [];
        foreach ($connected as $cid) {
            $b = $badgeMap[$cid];
            $detail = $this->loadBadgeDetail((int) $b->id, $languageId);
            $nodes[] = [
                'id' => (int) $b->id,
                'title' => $detail['title'] ?? null,
                'image_url' => $detail['image_url'] ?? null,
                'target_type' => $this->loadTargetTypeName($b->badge_target_type_id ?? null),
                'badge_target_type_id' => isset($b->badge_target_type_id) ? (int) $b->badge_target_type_id : null,
                'badge_target_type_code' => $this->loadTargetTypeCode($b->badge_target_type_id ?? null),
                'target_threshold' => (int) $b->target_threshold,
                'is_current' => (int) $b->id === $badgeId,
            ];
            foreach (($parentMap[$cid] ?? []) as $pid) {
                if (in_array($pid, $connected, true)) {
                    $edges[] = ['from' => (int) $pid, 'to' => (int) $b->id];
                }
            }
        }

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function eligibility(array $query, int $clientId): array
    {
        $badgeId = (int) ($query['badge_id'] ?? 0);
        $languageId = (int) ($query['language_id'] ?? 0);
        $staffId = (int) ($query['staff_id'] ?? 0);
        $regionId = (int) ($query['region_id'] ?? 0);

        if ($badgeId <= 0) {
            throw new \RuntimeException('badge_id is required', 400);
        }

        if (! $this->isBadgeFeatureEnabled($regionId)) {
            throw new \RuntimeException('Badge not found', 404);
        }

        $badge = BadgeDefinition::findAvailable($badgeId);
        $isAdminCall = $staffId > 0 && $this->isValidStaff($staffId);

        if (
            $badge === null
            || (! $isAdminCall && (int) $badge->is_hidden === 1)
            || (! $isAdminCall && $this->isSecretUnearned($badge, $clientId))
        ) {
            throw new \RuntimeException('Badge not found', 404);
        }

        $detail = $this->loadBadgeDetail($badgeId, $languageId);

        $progress = MemberBadgeProgress::findForClientAndBadge($clientId, $badgeId);

        $currentValue = $progress ? (float) $progress->current_value : 0.0;
        $threshold = (float) $badge->target_threshold;
        $isAchieved = $progress ? (int) $progress->is_achieved : 0;
        $achievedCount = $progress ? (int) $progress->achieved_count : 0;
        $maxAwards = $badge->max_achieve_count !== null ? (int) $badge->max_achieve_count : null;
        $now = (int) round(microtime(true) * 1000);

        $unmetReasons = [];

        if (! $isAchieved && $currentValue < $threshold) {
            $unmetReasons[] = [
                'code' => 'below_threshold',
                'current_value' => $currentValue,
                'target_threshold' => $threshold,
                'message' => sprintf(
                    'Reach %s (current: %s)',
                    rtrim(rtrim(number_format($threshold, 4, '.', ''), '0'), '.'),
                    rtrim(rtrim(number_format($currentValue, 4, '.', ''), '0'), '.')
                ),
            ];
        }

        $prereqIds = BadgeDefinition::parsePrerequisiteIds($badge->prerequisite_badge_ids);
        $prereqStatus = [];
        foreach ($prereqIds as $pid) {
            $pBadge = BadgeDefinition::findAvailable($pid);
            if ($pBadge === null) {
                continue;
            }

            $pDetail = $this->loadBadgeDetail($pid, $languageId);
            $pProgress = MemberBadgeProgress::findForClientAndBadge($clientId, $pid);
            $pAchieved = $pProgress ? (int) $pProgress->is_achieved : 0;
            $pName = $pDetail ? $pDetail['title'] : '';

            $prereqStatus[] = [
                'id' => (int) $pid,
                'name' => $pName,
                'is_achieved' => $pAchieved,
            ];

            if (! $pAchieved) {
                $unmetReasons[] = [
                    'code' => 'missing_prerequisite',
                    'prerequisite_badge_id' => (int) $pid,
                    'message' => $pName !== '' ? sprintf("Earn '%s' first", $pName) : 'Earn the prerequisite badge first',
                ];
            }
        }

        if (! empty($badge->start_date) && (int) $badge->start_date > $now) {
            $unmetReasons[] = [
                'code' => 'period_not_started',
                'period_start_date' => (int) $badge->start_date,
                'message' => 'Badge period has not started yet',
            ];
        }

        if (! empty($badge->end_date) && (int) $badge->end_date < $now) {
            $unmetReasons[] = [
                'code' => 'period_ended',
                'period_end_date' => (int) $badge->end_date,
                'message' => 'Badge period has ended',
            ];
        }

        if ($maxAwards !== null && $maxAwards > 0 && $achievedCount >= $maxAwards) {
            $unmetReasons[] = [
                'code' => 'max_awards_reached',
                'achieved_count' => $achievedCount,
                'max_achieve_count' => $maxAwards,
                'message' => 'You have reached the maximum number of awards for this badge',
            ];
        }

        return [
            'badge_id' => (int) $badge->id,
            'is_achieved' => $isAchieved,
            'achieved_count' => $achievedCount,
            'is_eligible' => $unmetReasons === [],
            'current_value' => $currentValue,
            'target_threshold' => $threshold,
            'progress_percentage' => $threshold > 0
                ? min(100, (int) round(($currentValue / $threshold) * 100))
                : 0,
            'unmet_reasons' => $unmetReasons,
            'how_to_earn' => [
                'target_type' => $this->loadTargetTypeName($badge->badge_target_type_id ?? null),
                'badge_target_type_id' => isset($badge->badge_target_type_id) ? (int) $badge->badge_target_type_id : null,
                'badge_target_type_code' => $this->loadTargetTypeCode($badge->badge_target_type_id ?? null),
                'target_threshold' => $threshold,
                'refresh_period' => $badge->refresh_period,
                'period_start_day' => isset($badge->period_start_day) ? (int) $badge->period_start_day : null,
                'period_start_date' => ! empty($badge->start_date) ? (int) $badge->start_date : null,
                'period_end_date' => ! empty($badge->end_date) ? (int) $badge->end_date : null,
                'max_achieve_count' => $maxAwards,
                'prerequisite_badges' => $prereqStatus,
                'description' => $detail['description'] ?? null,
            ],
        ];
    }

    private function isValidStaff(int $staffId): bool
    {
        return LegacyStaff::findActive($staffId) !== null;
    }

    private function isSecretUnearned(BadgeDefinition $badge, int $clientId): bool
    {
        if ((int) ($badge->reveal_on_award ?? 1) === 1) {
            return false;
        }

        return MemberBadgeProgress::findAchievedForClient($clientId, (int) $badge->id) === null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBadge(
        BadgeDefinition $badge,
        int $languageId,
        int $clientId,
        int $regionId,
        ?int $nowMs = null,
    ): array {
        if ($nowMs === null) {
            $nowMs = (int) (microtime(true) * 1000);
        }

        $detail = $this->loadBadgeDetail((int) $badge->id, $languageId);
        $category = $badge->badge_category_id
            ? $this->loadCategory((int) $badge->badge_category_id, $languageId)
            : null;
        $group = $badge->badge_group_id
            ? $this->formatGroup(
                BadgeGroup::findAvailable((int) $badge->badge_group_id),
                $languageId,
            )
            : null;

        $progressRows = MemberBadgeProgress::allForClientAndBadge($clientId, (int) $badge->id);
        $progress = $progressRows->map(fn ($p) => [
            'period_start_datetime' => $this->msToIso($p->period_start),
            'period_end_datetime' => $this->msToIso($p->period_end),
            'current_value' => (int) $p->current_value,
            'is_achieved' => (int) $p->is_achieved,
            'achieved_datetime' => $p->achieved_at ? $this->msToIso($p->achieved_at) : null,
            'last_seen_datetime' => ! empty($p->last_seen_at) ? $this->msToIso($p->last_seen_at) : null,
        ])->all();

        $lastSeenAt = null;
        foreach ($progressRows as $p) {
            if (! empty($p->last_seen_at)) {
                $lastSeenAt = $p->last_seen_at;
                break;
            }
        }

        $rewardRows = MemberBadgeReward::allForClientAndBadge($clientId, (int) $badge->id);
        $rewards = $rewardRows->map(fn ($r) => [
            'expiry_datetime' => $r->expiry_date ? $this->msToIso($r->expiry_date) : null,
            'rewarded_datetime' => $this->msToIso($r->awarded_at),
            'is_redeemed' => (int) $r->is_redeemed,
            'redeemed_datetime' => $r->redeemed_at ? $this->msToIso($r->redeemed_at) : null,
            'reward_type' => $r->reward_type,
            'reward_ref_id' => $r->reward_ref_id,
        ])->all();

        $isAchieved = 0;
        $achieveCount = 0;
        foreach ($progressRows as $p) {
            if ((int) $p->is_achieved === 1) {
                $isAchieved = 1;
                $achieveCount++;
            }
        }

        $startDate = $badge->start_date !== null ? (int) $badge->start_date : null;
        $endDate = $badge->end_date !== null ? (int) $badge->end_date : null;

        return [
            'id' => (int) $badge->id,
            'badge_category_id' => $badge->badge_category_id ? (int) $badge->badge_category_id : null,
            'badge_group_id' => $badge->badge_group_id ? (int) $badge->badge_group_id : null,
            'sort_order' => (int) ($badge->sort_order ?? 0),
            'is_achieved' => $isAchieved,
            'last_seen_at' => $lastSeenAt,
            'last_seen_datetime' => $lastSeenAt ? $this->msToIso($lastSeenAt) : null,
            'total_achieve_count' => $achieveCount,
            'max_achieve_count' => $badge->max_achieve_count !== null ? (int) $badge->max_achieve_count : null,
            'target_type' => $this->loadTargetTypeName($badge->badge_target_type_id ?? null),
            'badge_target_type_id' => isset($badge->badge_target_type_id) ? (int) $badge->badge_target_type_id : null,
            'badge_target_type_code' => $this->loadTargetTypeCode($badge->badge_target_type_id ?? null),
            'target_threshold' => (int) $badge->target_threshold,
            'tier' => $badge->tier ?? null,
            'cycle_type' => $badge->cycle_type ?? null,
            'consecutive_count' => isset($badge->consecutive_count) && $badge->consecutive_count !== null
                ? (int) $badge->consecutive_count
                : null,
            'period_start_date' => $startDate,
            'period_start_date_datetime' => $this->msToBadgeDateTime($startDate, $regionId),
            'period_end_date' => $endDate,
            'period_end_date_datetime' => $this->msToBadgeDateTime($endDate, $regionId),
            'availability_status' => $this->resolveAvailabilityStatus($startDate, $endDate, $nowMs),
            'prerequisite_badge_ids' => BadgeDefinition::parsePrerequisiteIds($badge->prerequisite_badge_ids),
            'refresh_period' => $badge->refresh_period,
            'period_start_day' => $badge->period_start_day !== null ? (int) $badge->period_start_day : null,
            'member_badge_progress' => $progress,
            'member_badge_reward' => $rewards,
            'badge_category' => $category,
            'badge_group' => $group,
            'badge_detail' => $detail,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatGroup(?BadgeGroup $group, int $languageId): ?array
    {
        if ($group === null) {
            return null;
        }

        $detail = BadgeGroupDetail::findForGroupAndLanguage((int) $group->id, $languageId);

        $category = ! empty($group->badge_category_id)
            ? $this->loadCategory((int) $group->badge_category_id, $languageId)
            : null;

        return [
            'id' => (int) $group->id,
            'name' => $detail?->name ?? '',
            'description' => $detail?->description ?? '-',
            'sort_order' => (int) ($group->sort_order ?? 0),
            'start_datetime' => $group->start_datetime ? $this->msToIso($group->start_datetime) : null,
            'end_datetime' => $group->end_datetime ? $this->msToIso($group->end_datetime) : null,
            'badge_category' => $category,
            'achieved_badge_group_count' => 0,
            'total_badge_group_count' => 0,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadBadgeDetail(int $badgeId, int $languageId): ?array
    {
        $detail = BadgeDefinitionDetail::findForBadgeAndLanguage($badgeId, $languageId);
        if ($detail === null) {
            return null;
        }

        return [
            'id' => (int) $detail->id,
            'title' => $detail->title,
            'description' => $detail->description,
            'image_url' => $detail->image_url,
            'share_image_url' => $detail->share_image_url ?? null,
            'redirect_url' => $detail->redirect_url ?? null,
            'completed_message' => $detail->completed_message,
            'hidden_notification_copy' => $detail->hidden_notification_copy ?? null,
        ];
    }

    private function loadTargetType(?int $targetTypeId): ?BadgeTargetType
    {
        if (empty($targetTypeId)) {
            return null;
        }
        $id = (int) $targetTypeId;
        if (! array_key_exists($id, $this->targetTypeCache)) {
            $this->targetTypeCache[$id] = BadgeTargetType::findById($id);
        }

        return $this->targetTypeCache[$id];
    }

    private function loadTargetTypeName(?int $targetTypeId): ?string
    {
        $row = $this->loadTargetType($targetTypeId);

        return $row ? $row->name : null;
    }

    private function loadTargetTypeCode(?int $targetTypeId): ?string
    {
        $row = $this->loadTargetType($targetTypeId);

        return $row ? $row->code : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadCategory(int $categoryId, int $languageId): ?array
    {
        $category = BadgeCategory::findAvailable($categoryId);
        if ($category === null) {
            return null;
        }

        $detail = BadgeCategoryDetail::findForCategoryAndLanguage($categoryId, $languageId);

        return [
            'id' => (int) $category->id,
            'name' => $detail?->name ?? '',
            'description' => $detail?->description ?? '-',
            'sort_order' => (int) ($category->sort_order ?? 0),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $badges
     * @return array<int, array{total: int, achieved: int}>
     */
    private function computeGroupCounts(array $badges): array
    {
        $counts = [];
        foreach ($badges as $b) {
            $gid = $b['badge_group_id'] ?? 0;
            if (! isset($counts[$gid])) {
                $counts[$gid] = ['total' => 0, 'achieved' => 0];
            }
            $counts[$gid]['total']++;
            if ((int) $b['is_achieved'] === 1) {
                $counts[$gid]['achieved']++;
            }
        }

        return $counts;
    }

    /**
     * @param  array<int, array<string, mixed>>  $badges
     * @param  array<int, array{total: int, achieved: int}>  $groupCounts
     * @return array<int, array<string, mixed>>
     */
    private function groupByBadgeGroup(array $badges, int $languageId, string $sortDirection = 'desc', array $groupCounts = []): array
    {
        $groupMap = [];
        foreach ($badges as $badge) {
            $groupId = $badge['badge_group_id'] ?? 0;
            if (! isset($groupMap[$groupId])) {
                $bucket = $badge['badge_group'] ?: $this->makeUngroupedBucket($badge, $languageId);
                $groupMap[$groupId] = [
                    'group' => $bucket,
                    'badges' => [],
                ];
            }
            $groupMap[$groupId]['badges'][] = $badge;
        }

        $result = [];
        foreach ($groupMap as $groupId => $entry) {
            $group = $entry['group'];

            $group['total_badge_group_count'] = isset($groupCounts[$groupId])
                ? $groupCounts[$groupId]['total']
                : count($entry['badges']);
            $group['achieved_badge_group_count'] = isset($groupCounts[$groupId])
                ? $groupCounts[$groupId]['achieved']
                : 0;
            $group['badges'] = $this->sortBySortOrder($entry['badges'], $sortDirection);
            $result[] = $group;
        }

        return $this->sortGroupedBuckets($result, $sortDirection);
    }

    /**
     * @param  array<string, mixed>|null  $badge
     * @return array<string, mixed>
     */
    private function makeUngroupedBucket(?array $badge = null, ?int $languageId = null): array
    {
        $category = null;
        if ($badge && ! empty($badge['badge_category'])) {
            $category = $badge['badge_category'];
        }

        return [
            'id' => null,
            'name' => '',
            'description' => '-',
            'sort_order' => 0,
            'start_datetime' => null,
            'end_datetime' => null,
            'badge_category' => $category,
            'achieved_badge_group_count' => 0,
            'total_badge_group_count' => 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $buckets
     * @return array<int, array<string, mixed>>
     */
    private function sortGroupedBuckets(array $buckets, string $direction = 'desc'): array
    {
        usort($buckets, function ($a, $b) use ($direction) {
            $aCat = (int) (($a['badge_category']['sort_order'] ?? null) !== null ? $a['badge_category']['sort_order'] : 0);
            $bCat = (int) (($b['badge_category']['sort_order'] ?? null) !== null ? $b['badge_category']['sort_order'] : 0);
            if ($aCat !== $bCat) {
                return $direction === 'asc' ? $aCat <=> $bCat : $bCat <=> $aCat;
            }
            $aGrp = (int) ($a['sort_order'] ?? 0);
            $bGrp = (int) ($b['sort_order'] ?? 0);
            if ($aGrp !== $bGrp) {
                return $direction === 'asc' ? $aGrp <=> $bGrp : $bGrp <=> $aGrp;
            }
            $aId = $a['id'] ?? PHP_INT_MAX;
            $bId = $b['id'] ?? PHP_INT_MAX;

            return ((int) $aId) <=> ((int) $bId);
        });

        return $buckets;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function sortBySortOrder(array $items, string $direction = 'desc'): array
    {
        usort($items, function ($a, $b) use ($direction) {
            $aOrder = (int) ($a['sort_order'] ?? 0);
            $bOrder = (int) ($b['sort_order'] ?? 0);
            if ($aOrder === $bOrder) {
                return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
            }

            return $direction === 'asc' ? $aOrder <=> $bOrder : $bOrder <=> $aOrder;
        });

        return $items;
    }

    private function msToIso(mixed $ms): ?string
    {
        if (empty($ms)) {
            return null;
        }
        $seconds = (int) ($ms / 1000);

        return date('c', $seconds);
    }

    private function isBadgeFeatureEnabled(int $regionId): bool
    {
        $val = BusinessSetting::valueByType('badge_feature_enabled', $regionId) ?? '1';

        return ! in_array(strtolower((string) $val), ['0', 'false', 'no', 'off', ''], true);
    }

    private function msToBadgeDateTime(?int $ms, int $regionId): ?string
    {
        if (empty($ms)) {
            return null;
        }
        $seconds = (int) ($ms / 1000);
        $dt = new DateTime('@'.$seconds);
        $dt->setTimezone(new DateTimeZone($this->regionContext->getTimezone($regionId)));

        return $dt->format('Y-m-d H:i:s');
    }

    private function coerceFilterDateToMs(mixed $value, bool $isStartOfDay): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            $n = (int) $value;

            return $n < 1_000_000_000_000 ? $n * 1000 : $n;
        }
        $ts = strtotime((string) $value);
        if (! $ts) {
            return null;
        }
        $boundary = $isStartOfDay
            ? strtotime(date('Y-m-d 00:00:00', $ts))
            : strtotime(date('Y-m-d 23:59:59', $ts));

        return $boundary * 1000 + ($isStartOfDay ? 0 : 999);
    }

    private function parseBool(mixed $value, bool $default): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }
        if (is_bool($value)) {
            return $value;
        }
        $s = strtolower((string) $value);
        if (in_array($s, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($s, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }

        return $default;
    }

    private function resolveAvailabilityStatus(?int $startMs, ?int $endMs, int $nowMs): string
    {
        if ($startMs !== null && $nowMs < $startMs) {
            return 'upcoming';
        }
        if ($endMs !== null && $nowMs > $endMs) {
            return 'past';
        }

        return 'active';
    }
}
