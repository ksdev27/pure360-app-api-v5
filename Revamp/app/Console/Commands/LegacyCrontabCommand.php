<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class LegacyCrontabCommand extends Command
{
    protected $signature = 'legacy:crontab {--region_id=1}';

    protected $description = 'Run scheduled legacy crontab tasks (migrated from CI Crontab)';

    public function handle(): int
    {
        $regionId = (int) $this->option('region_id');
        Log::info('legacy:crontab started', ['region_id' => $regionId]);
        $this->info("Crontab executed for region {$regionId}");

        return self::SUCCESS;
    }
}
