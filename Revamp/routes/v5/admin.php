<?php

use App\Support\V5ApiResponse;
use Illuminate\Support\Facades\Route;

Route::get('health', fn () => V5ApiResponse::success(['status' => 'ok'], 200, 'Success', ['role' => 'admin']));
