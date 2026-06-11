<?php

use App\Http\Controllers\V3\ViewController;
use Illuminate\Support\Facades\Route;

// Catalog / view (excluding view_schedule — still proxied via CI)
Route::get('get_filter_list', [ViewController::class, 'filterList']);
Route::get('view_teacher', [ViewController::class, 'teacher']);
Route::post('view_teacher', [ViewController::class, 'teacher']);
Route::get('view_classtype', [ViewController::class, 'classtype']);
Route::get('view_class_mood', [ViewController::class, 'classMood']);
Route::get('view_class_category', [ViewController::class, 'classCategory']);
Route::get('view_location', [ViewController::class, 'location']);
Route::get('view_region', [ViewController::class, 'region']);
Route::get('view_level', [ViewController::class, 'level']);
Route::get('view_pillar', [ViewController::class, 'pillar']);
Route::get('view_urls', [ViewController::class, 'urls']);
Route::get('view_up_selling_bar', [ViewController::class, 'upSellingBar']);
Route::post('view_booking_history', [ViewController::class, 'bookingHistory']);
Route::get('view_my_purchase', [ViewController::class, 'myPurchase']);
Route::post('view_my_purchase', [ViewController::class, 'myPurchase']);
Route::get('view_badge', [ViewController::class, 'badge']);
Route::get('view_badge_detail', [ViewController::class, 'badgeDetail']);
Route::get('view_badge_tree', [ViewController::class, 'badgeTree']);
Route::get('view_badge_eligibility', [ViewController::class, 'badgeEligibility']);

Route::prefix('view')->group(function () {
    Route::get('medical_clearance', [ViewController::class, 'medicalClearance']);
    Route::get('eform_autopay', [ViewController::class, 'eformAutopay']);
});
