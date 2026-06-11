<?php

namespace App\Integrations\Zoom;

use App\Integrations\BaseBridge;

class ZoomBridge extends BaseBridge
{
    public function __construct()
    {
        parent::__construct(
            (string) config('integrations.zoom.base_url'),
            ['Authorization' => 'Bearer '.config('integrations.zoom.token')],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createMeeting(array $payload): array
    {
        return $this->request('POST', 'users/me/meetings', ['json' => $payload]);
    }
}
