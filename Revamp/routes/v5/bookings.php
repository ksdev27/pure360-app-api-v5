<?php

use App\Http\Controllers\V5\BookingController;
use Illuminate\Support\Facades\Route;

// v3: POST /api/v3/view_booking_history → GET /bookings?filter=history
Route::apiResource('bookings', BookingController::class)->only(['index', 'store', 'show', 'destroy']);
