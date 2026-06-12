<?php

namespace App\Models\Clients;

use Illuminate\Support\Collection;

class ClientServiceRecord extends ClientsModel
{
    protected $table = 'ClientServices';

    /**
     * @return Collection<int, object>
     */
    public static function activeForClient(string $mboClientUid, string $regionCode, int $clientId): Collection
    {
        return static::onRead()
            ->from('ClientServices')
            ->select([
                'ClientServices.client_service_id',
                'ClientServices.service_id',
                'ClientServices.service_startDate',
                'ClientServices.service_endDate',
                'ClientServices.is_paid',
                'ClientServices.is_reset',
                'ClientServices.region_id',
                'ClientServices.is_active',
                'msc.service_type',
                'ClientServices.payment_amount',
                'ClientServices.payment_date',
                'ClientServices.remaining_session',
                'ClientServices.entitled_session as client_entitled_session',
                'ClientServices.is_autopay',
                'ClientServices.autopay_day',
                'Service.service_name',
                'Service.service_category_id',
                'Service.service_category_name',
                'Service.entitled_session',
                'Service.daily_restriction',
                'Service.monthly_restriction',
                'Service.monthly_restriction_type',
                'Service.unit_price',
                'clients.id as client_id',
            ])
            ->where('ClientServices.region_id', $regionCode)
            ->where('ClientServices.is_paid', 1)
            ->where('ClientServices.is_active', 1)
            ->where('Service.service_name', 'not like', 'Unpaid%')
            ->whereIn('ClientServices.client_id', [$mboClientUid])
            ->leftJoin('Service', function ($join) {
                $join->on('ClientServices.service_id', '=', 'Service.service_id')
                    ->on('ClientServices.region_id', '=', 'Service.region_id');
            })
            ->leftJoin(config('database.connections.pure360.database').'.clients AS clients', function ($join) {
                $join->on('ClientServices.client_id', '=', 'clients.mbo_client_uid')
                    ->on('ClientServices.RSSID', '=', 'clients.mbo_client_rssid');
            })
            ->leftJoin('mbo_service_category as msc', function ($join) {
                $join->on('msc.service_category_id', '=', 'Service.service_category_id')
                    ->on('msc.region_code', '=', 'Service.region_id');
            })
            ->orderByDesc('ClientServices.is_active')
            ->orderByDesc('ClientServices.service_endDate')
            ->limit(100000)
            ->get();
    }
}
