<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Services\Catalog\RegionViewService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegionController extends Controller
{
    public function __construct(private readonly RegionViewService $regions) {}

    public function index(Request $request): JsonResponse
    {
        $result = $this->regions->list($request->query());

        return V5ApiResponse::success(
            $result['regions'],
            200,
            'Success',
            ['datetime' => $result['datetime']],
        );
    }
}
