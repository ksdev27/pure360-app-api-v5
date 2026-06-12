<?php

use App\Http\Controllers\V3\AdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    // Native read
    Route::get('service/category', [AdminController::class, 'serviceCategory']);
    Route::get('client/info', [AdminController::class, 'clientInfo']);
    Route::get('get_client_info', [AdminController::class, 'clientInfo']);
    Route::get('client/services', [AdminController::class, 'clientServices']);
    Route::get('get_reset_credit_history', [AdminController::class, 'resetCreditHistory']);
    Route::get('get_reset_credit_summary', [AdminController::class, 'resetCreditSummary']);

    // Native write / validation
    Route::match(['get', 'post'], 'client/existing', [AdminController::class, 'checkExisting']);
    Route::match(['get', 'post'], 'zoom_account_isbind', [AdminController::class, 'zoomAccountIsBind']);
    Route::match(['get', 'post'], 'client/password', [AdminController::class, 'clientPassword']);

    // Forward to CI (booking history)
    Route::match(['get', 'post'], 'get_booking_history', [AdminController::class, 'bookingHistory']);
    Route::match(['get', 'post'], 'get_booking_history_by_username', [AdminController::class, 'bookingHistoryByUsername']);

    // Forward to CI (MBO / ops)
    Route::match(['get', 'post'], 'booking', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'cancel_booking', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'client', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'client/checkin', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'client/login', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'client/purchase/service', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'client/suspension', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'client/sync/profile', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'client/sync/service', [AdminController::class, 'forward']);
    Route::post('client/update/info', [AdminController::class, 'forward']);
    Route::post('client/update/service', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'delete_class', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'notification/batch/push', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'submit_pos', [AdminController::class, 'forward']);
    Route::match(['get', 'post'], 'sync_class', [AdminController::class, 'forward']);
    Route::post('update_client_info', [AdminController::class, 'forward']);
    Route::post('update_client_service_period', [AdminController::class, 'forward']);
});

// Legacy flat admin paths (still under /api/v3)
Route::match(['get', 'post'], 'admin_booking', [AdminController::class, 'forward']);
Route::match(['get', 'post'], 'admin_cancel_booking', [AdminController::class, 'forward']);
Route::match(['get', 'post'], 'admin_check_in', [AdminController::class, 'forward']);
Route::match(['get', 'post'], 'admin_check_in_by_qr_code', [AdminController::class, 'forward']);
Route::match(['get', 'post'], 'admin_sign_in', [AdminController::class, 'forward']);
Route::match(['get', 'post'], 'admin_reset_password', [AdminController::class, 'resetPassword']);
Route::post('admin_update_client_profile', [AdminController::class, 'forward']);

Route::match(['get', 'post'], 'class_admin_add_class', [AdminController::class, 'forward']);
Route::match(['get', 'post'], 'class_admin_count', [AdminController::class, 'forward']);
Route::match(['get', 'post'], 'class_admin_del_class', [AdminController::class, 'forward']);
