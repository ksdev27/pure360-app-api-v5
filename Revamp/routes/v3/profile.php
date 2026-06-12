<?php

use App\Http\Controllers\V3\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('get_client_info', [ProfileController::class, 'clientInfo']);
Route::get('get_client_service', [ProfileController::class, 'clientServices']);
Route::get('get_reset_credit_history', [ProfileController::class, 'resetCreditHistory']);
Route::get('get_reset_credit_summary', [ProfileController::class, 'resetCreditSummary']);
Route::get('get_reset_credit_rule', [ProfileController::class, 'resetCreditRule']);
Route::get('get_possible_book_credit', [ProfileController::class, 'possibleBookCredit']);
