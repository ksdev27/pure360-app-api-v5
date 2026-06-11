<?php

use App\Http\Controllers\V5\AdminAuthController;
use App\Http\Controllers\V5\AuthController;
use App\Http\Controllers\V5\InitController;
use App\Services\Auth\TokenService;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthController::class, 'login']);
Route::post('admin/auth/login', [AdminAuthController::class, 'login']);
Route::get('init', [InitController::class, 'show']);

Route::middleware(['auth:sanctum', 'abilities:'.TokenService::ABILITY_APP])->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::get('tokens', [AuthController::class, 'tokens']);
        Route::delete('tokens/{tokenId}', [AuthController::class, 'revokeToken']);
        Route::delete('tokens', [AuthController::class, 'revokeAll']);
    });
});
