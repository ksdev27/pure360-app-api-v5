<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LegacyHealthcheckCommand extends Command
{
    protected $signature = 'legacy:healthcheck';

    protected $description = 'Health check for Revamp API and database connections';

    public function handle(): int
    {
        try {
            DB::connection('pure360')->getPdo();
            $this->info('pure360: OK');
        } catch (\Throwable $e) {
            $this->error('pure360: FAIL - '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
