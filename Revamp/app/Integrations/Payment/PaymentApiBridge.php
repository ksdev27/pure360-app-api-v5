<?php

namespace App\Integrations\Payment;

use App\Integrations\BaseBridge;

class PaymentApiBridge extends BaseBridge
{
    public function __construct()
    {
        parent::__construct(
            (string) config('integrations.payment.base_url'),
            ['Authorization' => 'Bearer '.config('integrations.payment.token')],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function charge(array $payload): array
    {
        return $this->request('POST', 'charges', ['json' => $payload]);
    }
}
