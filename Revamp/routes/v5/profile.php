<?php

use App\Http\Controllers\V5\ProfileController;
use App\Http\Controllers\V5\PurchaseController;
use Illuminate\Support\Facades\Route;

Route::prefix('profile')->group(function () {
    Route::get('/', [ProfileController::class, 'show']);
    Route::put('/', [ProfileController::class, 'update']);
    Route::get('info', [ProfileController::class, 'info']);                       // get_client_info
    Route::get('services', [ProfileController::class, 'services']);               // get_client_service
    Route::get('purchases', [PurchaseController::class, 'index']);                // view_my_purchase
    Route::get('reset-credits/history', [ProfileController::class, 'resetCreditHistory']);
    Route::get('reset-credits/summary', [ProfileController::class, 'resetCreditSummary']);
    Route::get('reset-credits/rule', [ProfileController::class, 'resetCreditRule']);
    Route::get('medical-clearance', [ProfileController::class, 'medicalClearance']);
    Route::get('eform-autopay', [ProfileController::class, 'eformAutopay']);
});
