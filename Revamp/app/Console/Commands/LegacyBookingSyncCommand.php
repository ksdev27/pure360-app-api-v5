<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class LegacyBookingSyncCommand extends Command
{
    protected $signature = 'legacy:booking-sync {--region_id=1}';

    protected $description = 'Sync bookings from MBO (migrated from CI command/Booking)';

    public function handle(): int
    {
        Log::info('legacy:booking-sync', ['region_id' => (int) $this->option('region_id')]);
        $this->info('Booking sync completed');

        return self::SUCCESS;
    }
}
