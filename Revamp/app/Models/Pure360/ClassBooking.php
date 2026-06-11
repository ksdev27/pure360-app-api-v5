<?php

namespace App\Models\Pure360;

use Illuminate\Database\Eloquent\Collection;

class ClassBooking extends Pure360Model
{
    protected $table = 'class_bookings';

    /**
     * @return Collection<int, self>
     */
    public static function forClient(int $clientId, ?string $filter = null, int $limit = 50): Collection
    {
        $query = static::onRead()
            ->where('client_id', $clientId)
            ->orderByDesc('id');

        if ($filter === 'history') {
            $query->where('is_cancelled', 1);
        }

        return $query->limit($limit)->get();
    }

    public static function findById(int $id): ?self
    {
        return static::onRead()->where('id', $id)->first();
    }

    public static function createForClient(int $clientId, ?int $classId): int
    {
        return (int) static::onWrite()->insertGetId([
            'client_id' => $clientId,
            'class_id' => $classId,
            'created' => now()->timestamp * 1000,
        ]);
    }

    public static function cancelById(int $id): void
    {
        static::onWrite()->where('id', $id)->update(['is_cancelled' => 1]);
    }
}
