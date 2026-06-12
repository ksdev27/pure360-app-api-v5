<?php

use App\Http\Controllers\V5\Admin\BookingHistoryController;
use App\Http\Controllers\V5\Admin\ClientController;
use App\Http\Controllers\V5\Admin\OperationsController;
use App\Http\Controllers\V5\Admin\ServiceCategoryController;
use App\Support\V5ApiResponse;
use Illuminate\Support\Facades\Route;

Route::get('health', fn () => V5ApiResponse::success(['status' => 'ok'], 200, 'Success', ['role' => 'admin']));

Route::get('service-categories', [ServiceCategoryController::class, 'index']);
Route::get('clients/info', [ClientController::class, 'info']);
Route::post('clients/existing', [ClientController::class, 'checkExisting']);
Route::post('clients/zoom-account/check', [ClientController::class, 'zoomAccountIsBind']);
Route::post('clients/password', [ClientController::class, 'updatePassword']);
Route::get('clients/{clientId}/services', [ClientController::class, 'services']);
Route::get('clients/{clientId}/reset-credits/history', [ClientController::class, 'resetCreditHistory']);
Route::get('clients/{clientId}/reset-credits/summary', [ClientController::class, 'resetCreditSummary']);
Route::post('clients/{clientId}/reset-password', [ClientController::class, 'resetPassword']);

Route::get('bookings/history', [BookingHistoryController::class, 'index']);
Route::get('bookings/history/by-username', [BookingHistoryController::class, 'byUsername']);
Route::post('bookings', [OperationsController::class, 'booking']);
Route::post('bookings/cancel', [OperationsController::class, 'cancelBooking']);

Route::post('checkins', [OperationsController::class, 'checkIn']);
Route::post('checkins/qr-code', [OperationsController::class, 'checkInByQrCode']);
Route::post('signins', [OperationsController::class, 'signIn']);

Route::post('clients', [OperationsController::class, 'createClient']);
Route::post('clients/checkins', [OperationsController::class, 'clientCheckIn']);
Route::post('clients/purchases/services', [OperationsController::class, 'purchaseService']);
Route::post('clients/sync/profile', [OperationsController::class, 'syncProfile']);
Route::post('clients/sync/services', [OperationsController::class, 'syncService']);
Route::post('clients/info', [OperationsController::class, 'updateClientInfo']);
Route::post('clients/{clientId}/profile', [OperationsController::class, 'updateClientProfile']);

Route::post('classes/count', [OperationsController::class, 'classCount']);
Route::post('classes', [OperationsController::class, 'addClass']);
Route::post('classes/delete', [OperationsController::class, 'deleteClass']);
