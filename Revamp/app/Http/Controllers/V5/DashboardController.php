<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardViewService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardViewService $dashboard) {}

    public function urls(Request $request): JsonResponse
    {
        $regionId = (int) $request->query('region_id', 1);

        return V5ApiResponse::success($this->dashboard->urls($regionId));
    }

    public function upSellingBar(Request $request): JsonResponse
    {
        $regionId = (int) $request->query('region_id', 1);

        return V5ApiResponse::success($this->dashboard->upSellingBar($regionId));
    }
}
