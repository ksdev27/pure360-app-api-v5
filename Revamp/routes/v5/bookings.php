<?php

use App\Http\Controllers\V5\BookingController;
use Illuminate\Support\Facades\Route;

Route::apiResource('bookings', BookingController::class)->only(['index', 'store', 'show', 'destroy']);
