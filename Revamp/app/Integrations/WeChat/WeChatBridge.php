<?php

namespace App\Integrations\WeChat;

use App\Integrations\BaseBridge;

class WeChatBridge extends BaseBridge
{
    public function __construct()
    {
        parent::__construct((string) config('integrations.wechat.base_url'));
    }

    public function getOpenId(string $code): array
    {
        return $this->request('GET', 'sns/jscode2session', [
            'json' => [
                'appid' => config('integrations.wechat.app_id'),
                'secret' => config('integrations.wechat.secret'),
                'js_code' => $code,
            ],
        ]);
    }
}
