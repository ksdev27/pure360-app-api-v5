<?php

namespace App\Models\Pure360;

use Carbon\Carbon;
use Illuminate\Support\Collection;

class ResetCredit extends Pure360Model
{
    protected $table = 'reset_credit';

    public const ACTION_ADD = 'add';

    public const ACTION_DEDUCT = 'deduct';

    public const ACTION_EXPIRE = 'expire';

    public const CREDIT_TYPE_SESSIONS = 'sessions';

    /**
     * @param  array<string, mixed>  $conditions
     * @return array<int, array<string, mixed>>
     */
    public static function historyForClient(int $clientId, array $conditions = [], string $clockFormat = 'H:i'): array
    {
        $clientsDb = config('database.connections.clients.database');

        $query = static::onRead()
            ->from('reset_credit as r')
            ->selectRaw('r.*, COALESCE(r.end_date, cs.service_endDate) as service_endDate, COALESCE(r.start_date, cs.service_startDate) as service_startDate, IFNULL(SUM(rcr.usage), 0) AS `usage`, r.credit - IFNULL(SUM(rcr.usage), 0) AS balance, cb.signed_in')
            ->leftJoin("{$clientsDb}.ClientServices as cs", function ($join) {
                $join->on('r.source_id', '=', 'cs.client_service_id')
                    ->where('r.source_from', '=', 'pure_clients.ClientServices');
            })
            ->leftJoin('reset_credit_relation as rcr', 'r.id', '=', 'rcr.credit_id')
            ->leftJoin('class_bookings as cb', function ($join) {
                $join->on('r.source_id', '=', 'cb.id')
                    ->where('r.source_from', '=', 'pure1_360.class_booking');
            })
            ->where('r.available', 1)
            ->where('r.client_id', $clientId);

        if (! empty($conditions['location_ids'])) {
            $query->whereIn('r.location_id', $conditions['location_ids']);
        }

        if (! empty($conditions['r.post_date'])) {
            $query->where('r.post_date', $conditions['r.post_date']);
        }

        if (! empty($conditions['r.action'])) {
            $query->whereIn('r.action', $conditions['r.action']);
        }

        $hidden = ['available', 'created_by', 'created', 'last_modified_by', 'last_modified'];

        return $query
            ->groupBy('r.id')
            ->orderByDesc('r.post_date')
            ->orderByDesc('r.created')
            ->get()
            ->map(function ($row) use ($hidden, $clockFormat) {
                $item = collect((array) $row)
                    ->except($hidden)
                    ->all();

                foreach (['check_in_time', 'check_out_time', 'clock_in_time', 'clock_out_time'] as $field) {
                    if (! empty($item[$field])) {
                        $item[$field] = Carbon::parse($item[$field])->format($clockFormat);
                    }
                }

                return $item;
            })
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function summaryForClient(int $clientId): array
    {
        $now = Carbon::now()->startOfDay();
        $records = static::onRead()
            ->where('available', 1)
            ->where('client_id', $clientId)
            ->where(function ($q) use ($now) {
                $q->where('start_date', '<=', $now)->orWhereNull('start_date');
            })
            ->get();

        $hasUnlimitedMinutes = false;
        $totalEarned = 0.0;
        $expired = 0.0;
        $used = 0.0;
        $deposit = 0.0;
        $hasUnlimitedSession = false;
        $totalSession = 0.0;
        $expiredSession = 0.0;
        $usedSession = 0.0;

        foreach ($records as $record) {
            $isSession = ($record->credit_type ?? 'minutes') === self::CREDIT_TYPE_SESSIONS;

            if ($isSession) {
                if ($record->action === self::ACTION_ADD) {
                    $totalSession += (float) $record->credit;
                    if ($record->start_date <= $now && $record->end_date >= $now && (float) $record->credit >= 99999) {
                        $hasUnlimitedSession = true;
                    }
                } elseif ($record->action === self::ACTION_EXPIRE) {
                    $expiredSession += (float) $record->credit;
                } elseif ($record->action === self::ACTION_DEDUCT) {
                    $usedSession += (float) $record->credit;
                }
            } else {
                if ($record->action === self::ACTION_ADD) {
                    $totalEarned += (float) $record->credit;
                    if ($record->start_date <= $now && $record->end_date >= $now && (float) $record->credit >= 99999) {
                        $hasUnlimitedMinutes = true;
                    }
                } elseif ($record->action === self::ACTION_EXPIRE) {
                    $expired += (float) $record->credit;
                } elseif ($record->action === self::ACTION_DEDUCT) {
                    $used += (float) $record->credit;
                    $deposit += (float) ($record->deposit ?? 0);
                }
            }
        }

        return [
            'total_earned_credits' => $totalEarned,
            'expired_credits' => $expired,
            'deposit_credits' => $deposit,
            'used_credits' => $used,
            'credits_balance' => $hasUnlimitedMinutes ? 'Unlimited' : $totalEarned - $expired - $used - $deposit,
            'expiring_credits' => [],
            'total_session' => $totalSession,
            'expired_session' => $expiredSession,
            'used_session' => $usedSession,
            'session_balance' => $hasUnlimitedSession ? 'Unlimited' : $totalSession - $expiredSession - $usedSession,
        ];
    }
}
