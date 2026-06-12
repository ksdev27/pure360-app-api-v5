<?php

use App\Http\Controllers\V5\BadgeController;
use Illuminate\Support\Facades\Route;

// v3: view_badge, view_badge_detail, view_badge_tree, view_badge_eligibility
Route::get('badges', [BadgeController::class, 'index']);
Route::get('badges/{badgeId}', [BadgeController::class, 'show']);
Route::get('badges/{badgeId}/tree', [BadgeController::class, 'tree']);
Route::get('badges/{badgeId}/eligibility', [BadgeController::class, 'eligibility']);
