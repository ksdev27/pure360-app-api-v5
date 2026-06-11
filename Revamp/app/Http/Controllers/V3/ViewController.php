<?php

namespace App\Http\Controllers\V3;

use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\View\ViewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ViewController extends Controller
{
    public function __construct(private readonly ViewService $viewService) {}

    public function teacher(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function classtype(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function classMood(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function classCategory(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function location(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function level(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function pillar(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function bookingHistory(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function myPurchase(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function badge(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function badgeDetail(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function badgeTree(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function badgeEligibility(Request $request): Response
    {
        return $this->viewService->forward($request);
    }

    public function filterList(Request $request): JsonResponse
    {
        $regionId = (int) $request->query('region_id', $request->attributes->get('region_id', 1));

        return ApiResponse::success($this->viewService->getFilterList($regionId));
    }

    public function region(Request $request): JsonResponse
    {
        $result = $this->viewService->getRegions($request->query());

        return response()->json([
            'error' => ['code' => 200, 'message' => 'Success'],
            'data' => ['regions' => $result['regions']],
            'datetime' => $result['datetime'],
        ]);
    }

    public function urls(Request $request): JsonResponse
    {
        $regionId = (int) $request->query('region_id', 1);

        return ApiResponse::success($this->viewService->getUrls($regionId));
    }

    public function upSellingBar(Request $request): JsonResponse
    {
        $regionId = (int) $request->query('region_id', 1);

        return ApiResponse::success($this->viewService->getUpSellingBar($regionId));
    }

    public function medicalClearance(Request $request): JsonResponse|Response
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        return $this->viewService->getMedicalClearance(
            $user,
            (int) $request->query('region_id', 1),
            (int) $request->query('language_id', 1),
        );
    }

    public function eformAutopay(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        try {
            return ApiResponse::success(
                $this->viewService->getEformAutopay($user, (int) $request->query('region_id', 1)),
            );
        } catch (\RuntimeException $e) {
            return ApiResponse::error((int) $e->getCode(), $e->getMessage(), (int) $e->getCode());
        }
    }
}
