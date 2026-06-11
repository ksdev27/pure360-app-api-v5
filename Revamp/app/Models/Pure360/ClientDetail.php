<?php

namespace App\Models\Pure360;

class ClientDetail extends Pure360Model
{
    protected $table = 'client_details';

    public static function findByClientId(int $clientId): ?self
    {
        return static::onRead()->where('client_id', $clientId)->first();
    }

    /**
     * @return array<int, int>
     */
    public static function clientIdsByPhone(int $regionId, string $phone): array
    {
        return static::onRead()
            ->where('region_id', $regionId)
            ->where(function ($q) use ($phone) {
                $q->where('contact_no', $phone)->orWhere('mobile_phone', $phone);
            })
            ->pluck('client_id')
            ->unique()
            ->values()
            ->all();
    }
}
