<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Http\Requests\V5\Profile\UpdateProfileRequest;
use App\Http\Resources\V5\UserResource;
use App\Models\LegacyUser;
use App\Exceptions\ApiException;
use App\Services\Profile\ClientInfoService;
use App\Services\Profile\ClientPurchaseService;
use App\Services\Profile\ProfileService;
use App\Services\ResetCredit\ResetCreditService;
use App\Services\User\EformAutopayService;
use App\Services\User\MedicalClearanceService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
        private readonly ClientInfoService $clientInfo,
        private readonly ClientPurchaseService $purchases,
        private readonly ResetCreditService $resetCredits,
        private readonly MedicalClearanceService $medicalClearance,
        private readonly EformAutopayService $eformAutopay,
    ) {}

    public function show(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        return V5ApiResponse::success(new UserResource($user));
    }

    public function info(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        return V5ApiResponse::success($this->clientInfo->forUser($user, $request->query()));
    }

    public function services(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        return V5ApiResponse::success([
            'clientServices' => $this->purchases->list($user, (int) $request->query('language_id', 1)),
        ]);
    }

    public function resetCreditHistory(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        try {
            return V5ApiResponse::success($this->resetCredits->history($user, $request->query()));
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function resetCreditSummary(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        try {
            return V5ApiResponse::success($this->resetCredits->summary($user, $request->query()));
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function resetCreditRule(Request $request): JsonResponse
    {
        try {
            $regionId = (int) $request->query('region_id', $request->attributes->get('region_id', 1));

            return V5ApiResponse::success($this->resetCredits->rule($regionId));
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        $updated = $this->profileService->updateProfile($user, $request->validated());

        return V5ApiResponse::success(new UserResource($updated));
    }

    public function medicalClearance(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        return $this->medicalClearance->view(
            $user,
            (int) $request->query('region_id', 1),
            (int) $request->query('language_id', 1),
        );
    }

    public function eformAutopay(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        try {
            return V5ApiResponse::success(
                $this->eformAutopay->view($user, (int) $request->query('region_id', 1)),
            );
        } catch (\RuntimeException $e) {
            return V5ApiResponse::error((int) $e->getCode(), $e->getMessage(), (int) $e->getCode());
        }
    }
}
