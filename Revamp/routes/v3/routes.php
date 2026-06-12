<?php

use App\Http\Controllers\V3\AuthController;
use App\Http\Controllers\V3\PasswordController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login']);
Route::get('logout', [AuthController::class, 'logout']);
Route::get('init_setting', [AuthController::class, 'initSetting']);
Route::get('additional_setting', [AuthController::class, 'additionalSetting']);
Route::get('get_app_init_message', [AuthController::class, 'getAppInitMessage']);
Route::get('get_allow_purecast_by_username', [AuthController::class, 'getAllowPurecastByUsername']);
Route::post('verify_username', [PasswordController::class, 'verifyUsername']);
Route::post('change_password_by_username', [PasswordController::class, 'changePasswordByUsername']);
Route::post('change_password', [PasswordController::class, 'changePassword']);

require __DIR__.'/view.php';
require __DIR__.'/profile.php';
require __DIR__.'/admin.php';

// Unmigrated v3 routes (incl. view_schedule): ProxyToLegacy middleware
Route::any('{path}', \App\Http\Controllers\V3\LegacyFallbackController::class)
    ->where('path', '.*');
