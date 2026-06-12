<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\Profile\ClientPurchaseService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function __construct(private readonly ClientPurchaseService $purchases) {}

    public function index(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        return V5ApiResponse::success(
            $this->purchases->list($user, (int) $request->query('language_id', 1)),
        );
    }
}
