<?php

namespace App\Http\Controllers\V3;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class LegacyFallbackController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return ApiResponse::error(404, 'Route not found', 404);
    }
}
