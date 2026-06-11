<?php

use App\Http\Controllers\V5\CatalogController;
use Illuminate\Support\Facades\Route;

Route::get('schedules', [CatalogController::class, 'schedules']);
Route::get('teachers', [CatalogController::class, 'teachers']);
Route::get('locations', [CatalogController::class, 'locations']);
