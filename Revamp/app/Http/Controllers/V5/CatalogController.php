<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\Catalog\CatalogService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService) {}

    public function filters(Request $request): JsonResponse
    {
        $regionId = (int) $request->query('region_id', $request->attributes->get('region_id', 1));

        return V5ApiResponse::success($this->catalogService->filters($regionId));
    }

    public function schedules(Request $request): JsonResponse
    {
        $items = $this->catalogService->schedules($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }

    public function teachers(Request $request): JsonResponse
    {
        /** @var LegacyUser|null $user */
        $user = $request->user();
        $filters = $request->isMethod('post')
            ? array_merge($request->query(), $request->all())
            : $request->query();
        $items = $this->catalogService->teachers($filters, $user);

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }

    public function classTypes(Request $request): JsonResponse
    {
        $items = $this->catalogService->classTypes($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }

    public function locations(Request $request): JsonResponse
    {
        $items = $this->catalogService->locations($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }

    public function levels(Request $request): JsonResponse
    {
        $items = $this->catalogService->levels($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }

    public function pillars(Request $request): JsonResponse
    {
        $items = $this->catalogService->pillars($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }

    public function classMoods(Request $request): JsonResponse
    {
        $items = $this->catalogService->classMoods($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }

    public function categories(Request $request): JsonResponse
    {
        $items = $this->catalogService->categories($request->query());

        return V5ApiResponse::paginated($items, ['count' => count($items)]);
    }
}
