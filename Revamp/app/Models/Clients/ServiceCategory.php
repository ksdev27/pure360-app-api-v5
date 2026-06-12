<?php

namespace App\Models\Clients;

use Illuminate\Support\Collection;

class ServiceCategory extends ClientsModel
{
    protected $table = 'mbo_service_category';

    /**
     * @return Collection<int, self>
     */
    public static function forRegion(int $regionId, ?int $onlineOnly = null): Collection
    {
        $query = static::onRead()->where('region_id', $regionId);

        if ($onlineOnly !== null) {
            $query->where('online_only', $onlineOnly);
        }

        return $query->get();
    }
}
