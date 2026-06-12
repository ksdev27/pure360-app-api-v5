<?php

namespace App\Http\Controllers\V3;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\Admin\AdminClientLookupService;
use App\Services\Admin\AdminClientService;
use App\Services\Admin\AdminPasswordService;
use App\Services\Admin\AdminResetCreditService;
use App\Services\Admin\AdminServiceCategoryService;
use App\Services\Legacy\LegacyCiForwarder;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminController extends Controller
{
    public function __construct(
        private readonly LegacyCiForwarder $forwarder,
        private readonly AdminServiceCategoryService $serviceCategories,
        private readonly AdminClientService $clients,
        private readonly AdminResetCreditService $resetCredits,
        private readonly AdminClientLookupService $clientLookup,
        private readonly AdminPasswordService $passwords,
    ) {}

    public function serviceCategory(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'service_category' => $this->serviceCategories->list($request->query()),
        ]);
    }

    public function clientInfo(Request $request): JsonResponse
    {
        try {
            return ApiResponse::success($this->clients->info($request->query()));
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function clientServices(Request $request): JsonResponse
    {
        /** @var LegacyUser|null $client */
        $client = $request->attributes->get('legacy_user');
        if ($client === null) {
            return ApiResponse::error(ErrorCode::MISSING_PARAMETERS);
        }

        return ApiResponse::success([
            'clientServices' => $this->clients->services(
                $client,
                (int) $request->query('language_id', 1),
            ),
        ]);
    }

    public function resetCreditHistory(Request $request): JsonResponse
    {
        /** @var LegacyUser|null $client */
        $client = $request->attributes->get('legacy_user');
        if ($client === null) {
            return ApiResponse::error(ErrorCode::MISSING_PARAMETERS);
        }

        try {
            return ApiResponse::success(
                $this->resetCredits->history($client, $request->query()),
            );
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function resetCreditSummary(Request $request): JsonResponse
    {
        /** @var LegacyUser|null $client */
        $client = $request->attributes->get('legacy_user');
        if ($client === null) {
            return ApiResponse::error(ErrorCode::MISSING_PARAMETERS);
        }

        try {
            return ApiResponse::success(
                $this->resetCredits->summary($client, $request->query()),
            );
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function checkExisting(Request $request): JsonResponse
    {
        try {
            $result = $this->clientLookup->checkExisting($this->adminInput($request));

            if ($result['exists']) {
                return ApiResponse::businessError(
                    ErrorCode::BAD_REQUEST,
                    $result['message'] ?? 'Client exist',
                    $result['data'],
                );
            }

            return ApiResponse::success($result['data']);
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function zoomAccountIsBind(Request $request): JsonResponse
    {
        try {
            $this->clientLookup->zoomAccountIsBound($this->adminInput($request));

            return ApiResponse::success();
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function clientPassword(Request $request): JsonResponse
    {
        $input = $this->adminInput($request);

        foreach (['rssid', 'password'] as $field) {
            if (empty($input[$field])) {
                return ApiResponse::error(ErrorCode::MISSING_PARAMETERS);
            }
        }

        try {
            $this->passwords->updateByRssid(
                (string) $input['rssid'],
                (string) $input['password'],
                isset($input['region_code']) ? (string) $input['region_code'] : null,
            );

            return ApiResponse::success();
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $input = $this->adminInput($request);

        if (empty($input['password'])) {
            return ApiResponse::error(ErrorCode::MISSING_PARAMETERS);
        }

        /** @var LegacyUser|null $client */
        $client = $request->attributes->get('legacy_user');
        if ($client === null) {
            return ApiResponse::error(ErrorCode::MISSING_PARAMETERS);
        }

        try {
            $this->passwords->resetByClientId((int) $client->id, (string) $input['password']);

            return ApiResponse::success();
        } catch (ApiException $e) {
            return ApiResponse::fromException($e);
        }
    }

    public function bookingHistory(Request $request): JsonResponse|Response
    {
        return $this->forwarder->forward($request);
    }

    public function bookingHistoryByUsername(Request $request): JsonResponse|Response
    {
        return $this->forwarder->forward($request);
    }

    public function forward(Request $request): JsonResponse|Response
    {
        return $this->forwarder->forward($request);
    }

    /**
     * @return array<string, mixed>
     */
    private function adminInput(Request $request): array
    {
        return $request->isMethod('post')
            ? $request->all()
            : $request->query();
    }
}
