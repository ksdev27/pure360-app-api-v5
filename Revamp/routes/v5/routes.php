<?php

use App\Services\Auth\TokenService;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::middleware(['auth:sanctum', 'abilities:'.TokenService::ABILITY_APP])->group(function () {
    require __DIR__.'/regions.php';
    require __DIR__.'/dashboard.php';
    require __DIR__.'/catalog.php';
    require __DIR__.'/badges.php';
    require __DIR__.'/bookings.php';
    require __DIR__.'/profile.php';
});

Route::middleware(['auth:sanctum', 'abilities:'.TokenService::ABILITY_ADMIN])
    ->prefix('admin')
    ->group(base_path('routes/v5/admin.php'));
