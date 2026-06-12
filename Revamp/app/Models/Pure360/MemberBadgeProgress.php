<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class MemberBadgeProgress extends Pure360Model
{
    protected $table = 'member_badge_progress';

    public static function findForClientAndBadge(int $clientId, int $badgeId): ?self
    {
        return static::onRead()
            ->where('client_id', $clientId)
            ->where('badge_id', $badgeId)
            ->first();
    }

    public static function findAchievedForClient(int $clientId, int $badgeId): ?self
    {
        return static::onRead()
            ->where('client_id', $clientId)
            ->where('badge_id', $badgeId)
            ->where('is_achieved', 1)
            ->first();
    }

    /**
     * @return Collection<int, self>
     */
    public static function allForClientAndBadge(int $clientId, int $badgeId): Collection
    {
        return static::onRead()
            ->where('client_id', $clientId)
            ->where('badge_id', $badgeId)
            ->get();
    }
}
