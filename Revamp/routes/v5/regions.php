<?php

use App\Http\Controllers\V5\RegionController;
use Illuminate\Support\Facades\Route;

// v3: GET /api/v3/view_region
Route::get('regions', [RegionController::class, 'index']);
