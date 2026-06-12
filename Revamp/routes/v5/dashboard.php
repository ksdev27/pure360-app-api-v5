<?php

use App\Http\Controllers\V5\DashboardController;
use Illuminate\Support\Facades\Route;

// v3: GET /api/v3/view_urls, GET /api/v3/view_up_selling_bar
Route::prefix('dashboard')->group(function () {
    Route::get('urls', [DashboardController::class, 'urls']);
    Route::get('up-selling-bar', [DashboardController::class, 'upSellingBar']);
});
