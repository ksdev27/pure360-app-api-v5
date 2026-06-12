<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class MemberBadgeReward extends Pure360Model
{
    protected $table = 'member_badge_rewards';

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
