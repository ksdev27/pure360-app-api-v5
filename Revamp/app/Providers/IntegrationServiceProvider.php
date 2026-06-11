<?php

namespace App\Providers;

use App\Integrations\AdminPanel\Pure360AdminPanelBridge;
use App\Integrations\Etl\EtlBridge;
use App\Integrations\Mbo\MboApiBridge;
use App\Integrations\Payment\PaymentApiBridge;
use App\Integrations\WeChat\WeChatBridge;
use App\Integrations\Zoom\ZoomBridge;
use Illuminate\Support\ServiceProvider;

class IntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MboApiBridge::class);
        $this->app->singleton(PaymentApiBridge::class);
        $this->app->singleton(EtlBridge::class);
        $this->app->singleton(ZoomBridge::class);
        $this->app->singleton(WeChatBridge::class);
        $this->app->bind(Pure360AdminPanelBridge::class, fn ($app, $params) => new Pure360AdminPanelBridge(
            $params['regionId'] ?? 1,
            $params['languageId'] ?? 1,
        ));
    }
}
