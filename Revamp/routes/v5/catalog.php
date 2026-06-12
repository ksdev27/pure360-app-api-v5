<?php

use App\Http\Controllers\V5\CatalogController;
use Illuminate\Support\Facades\Route;

// v3 view_* catalog endpoints → v5 RESTful resources
Route::get('filters', [CatalogController::class, 'filters']);           // get_filter_list
Route::get('schedules', [CatalogController::class, 'schedules']);       // view_schedule (future)
Route::match(['get', 'post'], 'teachers', [CatalogController::class, 'teachers']); // view_teacher
Route::get('class-types', [CatalogController::class, 'classTypes']);    // view_classtype
Route::get('locations', [CatalogController::class, 'locations']);       // view_location
Route::get('levels', [CatalogController::class, 'levels']);             // view_level
Route::get('pillars', [CatalogController::class, 'pillars']);           // view_pillar
Route::get('class-moods', [CatalogController::class, 'classMoods']);    // view_class_mood
Route::get('categories', [CatalogController::class, 'categories']);     // view_class_category
