<?php

namespace App\Integrations\Mbo;

use App\Integrations\BaseBridge;

class MboApiBridge extends BaseBridge
{
    public function __construct()
    {
        parent::__construct(
            (string) config('integrations.mbo.base_url'),
            ['Api-Key' => (string) config('integrations.mbo.api_key')],
        );
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function getClients(array $params = []): array
    {
        return $this->request('GET', 'client/clients', ['json' => $params]);
    }
}
