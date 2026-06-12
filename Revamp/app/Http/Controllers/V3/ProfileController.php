<?php

namespace App\Http\Controllers\V3;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\Legacy\LegacyCiForwarder;
use App\Services\Profile\ClientInfoService;
use App\Services\Profile\ClientPurchaseService;
use App\Services\ResetCredit\ResetCreditService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ClientInfoService $clientInfo,
        private readonly ClientPurchaseService $purchases,
        private readonly ResetCreditService $resetCredits,
        private readonly LegacyCiForwarder $forwarder,
    ) {}

    public function clientInfo(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        return ApiResponse::success($this->clientInfo->forUser($user, $request->query()));
    }

    public function clientServices(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        return ApiResponse::success([
            'clientServices' => $this->purchases->list($user, (int) $request->query('language_id', 1)),
        ]);
    }

    public function resetCreditHistory(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        try {
            return ApiResponse::success($this->resetCredits->history($user, $request->query()));
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function resetCreditSummary(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->attributes->get('legacy_user');

        try {
            return ApiResponse::success($this->resetCredits->summary($user, $request->query()));
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function resetCreditRule(Request $request): JsonResponse
    {
        try {
            $regionId = (int) $request->query('region_id', $request->attributes->get('region_id', 1));

            return ApiResponse::success($this->resetCredits->rule($regionId));
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function possibleBookCredit(Request $request): JsonResponse|Response
    {
        return $this->forwarder->forward($request);
    }
}
