<?php

namespace App\Http\Controllers\V5\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminServiceCategoryService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceCategoryController extends Controller
{
    public function __construct(private readonly AdminServiceCategoryService $serviceCategories) {}

    public function index(Request $request): JsonResponse
    {
        return V5ApiResponse::success([
            'service_category' => $this->serviceCategories->list($request->query()),
        ]);
    }
}
