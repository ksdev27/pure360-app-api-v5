<?php

namespace App\Http\Controllers\V3;

use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\Badge\BadgeService;
use App\Services\Catalog\ClassCategoryViewService;
use App\Services\Catalog\ClassMoodViewService;
use App\Services\Catalog\ClassTypeCatalogService;
use App\Services\Catalog\FilterListService;
use App\Services\Catalog\LevelViewService;
use App\Services\Catalog\LocationViewService;
use App\Services\Catalog\PillarViewService;
use App\Services\Catalog\RegionViewService;
use App\Services\Catalog\TeacherCatalogService;
use App\Services\Dashboard\DashboardViewService;
use App\Services\Legacy\LegacyCiForwarder;
use App\Services\Profile\ClientPurchaseService;
use App\Services\User\EformAutopayService;
use App\Services\User\MedicalClearanceService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ViewController extends Controller
{
    public function __construct(
        private readonly LegacyCiForwarder $forwarder,
        private readonly FilterListService $filterList,
        private readonly RegionViewService $regions,
        private readonly TeacherCatalogService $teachers,
        private readonly ClassTypeCatalogService $classTypes,
        private readonly LevelViewService $levels,
        private readonly PillarViewService $pillars,
        private readonly ClassMoodViewService $classMoods,
        private readonly ClassCategoryViewService $classCategories,
        private readonly LocationViewService $locations,
        private readonly DashboardViewService $dashboard,
        private readonly MedicalClearanceService $medicalClearance,
        private readonly EformAutopayService $eformAutopay,
        private readonly BadgeService $badges,
        private readonly ClientPurchaseService $purchases,
    ) {}

    public function teacher(Request $request): JsonResponse|Response
    {
        if ($request->isMethod('post')) {
            return $this->forwarder->forward($request);
        }

        /** @var LegacyUser|null $user */
        $user = $request->attributes->get('legacy_user');

        return ApiResponse::catalogList(
            'teachers',
            $this->teachers->list($request->query(), $user),
        );
    }

    public function classtype(Request $request): JsonResponse
    {
        return ApiResponse::catalogList(
            'classtypes',
            $this->classTypes->list($request->query()),
        );
    }

    public function classMood(Request $request): JsonResponse
    {
        return ApiResponse::catalogList('class_moods', $this->classMoods->list($request->query()));
    }

    public function classCategory(Request $request): JsonResponse
    {
        try {
            return ApiResponse::catalogList('categories', $this->classCategories->list($request->query()));
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error((int) $e->getCode(), $e->getMessage(), (int) $e->getCode());
        }
    }

    public function location(Request $request): JsonResponse
    {
        try {
            return ApiResponse::catalogList('locations', $this->locations->list($request->query()));
        } catch (\InvalidArgumentException $e) {
            return ApiResponse::error((int) $e->getCode(), $e->getMessage(), (int) $e->getCode());
        }
    }

    public function level(Request $request): JsonResponse
    {
        return ApiResponse::catalogList('levels', $this->levels->list($request->query()));
    }

    public function pillar(Request $request): JsonResponse
    {
        return ApiResponse::catalogList('pillars', $this->pillars->list($request->query()));
    }

    public function bookingHistory(Request $request): Response
    {
        return $this->forwarder->forward($request);
    }

    public function myPurchase(Request $request): JsonResponse|Response
    {
        if ($request->isMethod('post')) {
            return $this->forwarder->forward($request);
        }

        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        return ApiResponse::success([
            'clientServices' => $this->purchases->list($user, (int) $request->query('language_id', 1)),
        ]);
    }

    public function badge(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        return ApiResponse::success($this->badges->list($request->query(), (int) $user->id));
    }

    public function badgeDetail(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        try {
            return ApiResponse::success($this->badges->detail($request->query(), (int) $user->id));
        } catch (\RuntimeException $e) {
            return ApiResponse::error((int) $e->getCode(), $e->getMessage(), (int) $e->getCode());
        }
    }

    public function badgeTree(Request $request): JsonResponse
    {
        return ApiResponse::success($this->badges->tree($request->query()));
    }

    public function badgeEligibility(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        try {
            return ApiResponse::success($this->badges->eligibility($request->query(), (int) $user->id));
        } catch (\RuntimeException $e) {
            return ApiResponse::error((int) $e->getCode(), $e->getMessage(), (int) $e->getCode());
        }
    }

    public function filterList(Request $request): JsonResponse
    {
        $regionId = (int) $request->query('region_id', $request->attributes->get('region_id', 1));

        return ApiResponse::success($this->filterList->list($regionId));
    }

    public function region(Request $request): JsonResponse
    {
        $result = $this->regions->list($request->query());

        return response()->json([
            'error' => ['code' => 200, 'message' => 'Success'],
            'data' => ['regions' => $result['regions']],
            'datetime' => $result['datetime'],
        ]);
    }

    public function urls(Request $request): JsonResponse
    {
        $regionId = (int) $request->query('region_id', 1);

        return ApiResponse::success($this->dashboard->urls($regionId));
    }

    public function upSellingBar(Request $request): JsonResponse
    {
        $regionId = (int) $request->query('region_id', 1);

        return ApiResponse::success($this->dashboard->upSellingBar($regionId));
    }

    public function medicalClearance(Request $request): JsonResponse|Response
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        return $this->medicalClearance->view(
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
                $this->eformAutopay->view($user, (int) $request->query('region_id', 1)),
            );
        } catch (\RuntimeException $e) {
            return ApiResponse::error((int) $e->getCode(), $e->getMessage(), (int) $e->getCode());
        }
    }
}
