<?php

namespace App\Services\Admin;

use App\Models\LegacyUser;
use App\Services\Profile\ClientInfoService;
use App\Services\Profile\ClientPurchaseService;

class AdminClientService
{
    public function __construct(
        private readonly ClientInfoService $clientInfo,
        private readonly ClientPurchaseService $purchases,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function info(array $query): array
    {
        return $this->clientInfo->forRssid($query);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function services(LegacyUser $client, int $languageId = 1): array
    {
        return $this->purchases->list($client, $languageId);
    }
}
