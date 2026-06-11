<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class LegacyParseNotificationCommand extends Command
{
    protected $signature = 'legacy:parse-notification {--region_id=1}';

    protected $description = 'Parse notification queue (migrated from CI ParseNotification)';

    public function handle(): int
    {
        Log::info('legacy:parse-notification', ['region_id' => (int) $this->option('region_id')]);

        return self::SUCCESS;
    }
}
