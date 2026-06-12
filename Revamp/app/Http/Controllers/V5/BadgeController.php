<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\Badge\BadgeService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BadgeController extends Controller
{
    public function __construct(private readonly BadgeService $badges) {}

    public function index(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        return V5ApiResponse::success(
            $this->badges->list($request->query(), (int) $user->id),
        );
    }

    public function show(Request $request, int $badgeId): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        try {
            $query = array_merge($request->query(), ['badge_id' => $badgeId]);

            return V5ApiResponse::success($this->badges->detail($query, (int) $user->id));
        } catch (\RuntimeException $e) {
            return V5ApiResponse::error((int) $e->getCode(), $e->getMessage(), (int) $e->getCode());
        }
    }

    public function tree(Request $request, int $badgeId): JsonResponse
    {
        $query = array_merge($request->query(), ['badge_id' => $badgeId]);

        return V5ApiResponse::success($this->badges->tree($query));
    }

    public function eligibility(Request $request, int $badgeId): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        try {
            $query = array_merge($request->query(), ['badge_id' => $badgeId]);

            return V5ApiResponse::success($this->badges->eligibility($query, (int) $user->id));
        } catch (\RuntimeException $e) {
            return V5ApiResponse::error((int) $e->getCode(), $e->getMessage(), (int) $e->getCode());
        }
    }
}
