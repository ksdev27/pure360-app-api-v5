<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Services\Catalog\CatalogService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService) {}

    public function schedules(Request $request): JsonResponse
    {
        $items = $this->catalogService->schedules($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }

    public function teachers(Request $request): JsonResponse
    {
        $items = $this->catalogService->teachers($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }

    public function locations(Request $request): JsonResponse
    {
        $items = $this->catalogService->locations($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }
}
