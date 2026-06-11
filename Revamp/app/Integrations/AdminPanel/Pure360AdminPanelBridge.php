<?php

namespace App\Integrations\AdminPanel;

use App\Integrations\BaseBridge;

class Pure360AdminPanelBridge extends BaseBridge
{
    public function __construct(int $regionId, int $languageId = 1)
    {
        parent::__construct(
            (string) config('integrations.admin_panel.base_url'),
            [
                'X-Region-Id' => (string) $regionId,
                'X-Language-Id' => (string) $languageId,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyOtp(array $payload): array
    {
        return $this->request('POST', 'api/otp/verify', ['json' => $payload]);
    }
}
