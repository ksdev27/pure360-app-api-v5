<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v3')
    ->middleware(['region', 'legacy.v3', 'legacy.proxy'])
    ->group(base_path('routes/v3/routes.php'));

Route::prefix('v5')
    ->middleware(['region'])
    ->group(base_path('routes/v5/routes.php'));
