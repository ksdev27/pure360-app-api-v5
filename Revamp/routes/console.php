<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('legacy:crontab --region_id=1')->everyFiveMinutes();
Schedule::command('legacy:booking-sync --region_id=1')->hourly();
Schedule::command('legacy:parse-notification --region_id=1')->everyMinute();
Schedule::command('legacy:healthcheck')->everyFiveMinutes();
