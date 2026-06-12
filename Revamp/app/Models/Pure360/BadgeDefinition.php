<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class BadgeDefinition extends Pure360Model
{
    protected $table = 'badge_definitions';

    /**
     * @return array<int, int>
     */
    public static function parsePrerequisiteIds(mixed $raw): array
    {
        if (empty($raw)) {
            return [];
        }
        if (is_array($raw)) {
            return array_map('intval', $raw);
        }
        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? array_map('intval', $decoded) : [];
    }

    public static function findAvailable(int $id): ?self
    {
        return static::onRead()
            ->where('id', $id)
            ->where('available', 1)
            ->first();
    }

    /**
     * @return Collection<int, self>
     */
    public static function allAvailable(): Collection
    {
        return static::onRead()->where('available', 1)->get();
    }

    /**
     * Member-facing list query with the v2 earning-window filter contract.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, self>
     */
    public static function findForList(array $filters): Collection
    {
        $opMap = [
            'eq' => '=', 'ne' => '!=',
            'lt' => '<', 'lte' => '<=',
            'gt' => '>', 'gte' => '>=',
        ];

        $query = static::onRead()
            ->where('available', 1)
            ->where('is_active', 1)
            ->where('is_hidden', 0);

        if (! empty($filters['badge_category_id'])) {
            $query->where('badge_category_id', (int) $filters['badge_category_id']);
        }

        if (isset($filters['start_date_ms']) && $filters['start_date_ms'] !== null) {
            $op = $opMap[$filters['start_date_op'] ?? 'eq'] ?? '=';
            $ms = (int) $filters['start_date_ms'];
            $isNullSafe = $op !== '=' && $op !== '!=';
            if ($isNullSafe) {
                $query->where(function ($sub) use ($op, $ms) {
                    $sub->whereNull('start_date')->orWhere('start_date', $op, $ms);
                });
            } else {
                $query->where('start_date', $op, $ms);
            }
        }

        if (isset($filters['end_date_ms']) && $filters['end_date_ms'] !== null) {
            $op = $opMap[$filters['end_date_op'] ?? 'eq'] ?? '=';
            $ms = (int) $filters['end_date_ms'];
            $isNullSafe = $op !== '=' && $op !== '!=';
            if ($isNullSafe) {
                $query->where(function ($sub) use ($op, $ms) {
                    $sub->whereNull('end_date')->orWhere('end_date', $op, $ms);
                });
            } else {
                $query->where('end_date', $op, $ms);
            }
        }

        $nowMs = isset($filters['nowMs']) ? (int) $filters['nowMs'] : null;

        if ($nowMs !== null && isset($filters['include_future']) && $filters['include_future'] === false) {
            $query->where(function ($sub) use ($nowMs) {
                $sub->whereNull('start_date')->orWhere('start_date', '<=', $nowMs);
            });
        }

        if ($nowMs !== null && isset($filters['include_past']) && $filters['include_past'] === false) {
            $query->where(function ($sub) use ($nowMs) {
                $sub->whereNull('end_date')->orWhere('end_date', '>=', $nowMs);
            });
        }

        return $query->get();
    }
}
