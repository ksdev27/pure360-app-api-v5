<?php

namespace App\Integrations\Etl;

use App\Integrations\BaseBridge;

class EtlBridge extends BaseBridge
{
    public function __construct()
    {
        parent::__construct((string) config('integrations.etl.base_url'));
    }

    public function getContact(string $mboClientUid): array
    {
        return $this->request('GET', 'contacts/'.$mboClientUid);
    }
}
