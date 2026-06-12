<?php

namespace App\Http\Controllers\V5\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\Admin\AdminClientLookupService;
use App\Services\Admin\AdminClientService;
use App\Services\Admin\AdminPasswordService;
use App\Services\Admin\AdminResetCreditService;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function __construct(
        private readonly AdminClientService $clients,
        private readonly AdminResetCreditService $resetCredits,
        private readonly AdminClientLookupService $clientLookup,
        private readonly AdminPasswordService $passwords,
    ) {}

    public function info(Request $request): JsonResponse
    {
        try {
            return V5ApiResponse::success($this->clients->info($request->query()));
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function services(Request $request, int $clientId): JsonResponse
    {
        $client = LegacyUser::findById($clientId);
        if ($client === null) {
            return V5ApiResponse::error(ErrorCode::NO_CLIENT_FOUND);
        }

        return V5ApiResponse::success([
            'clientServices' => $this->clients->services(
                $client,
                (int) $request->query('language_id', 1),
            ),
        ]);
    }

    public function resetCreditHistory(Request $request, int $clientId): JsonResponse
    {
        $client = LegacyUser::findById($clientId);
        if ($client === null) {
            return V5ApiResponse::error(ErrorCode::NO_CLIENT_FOUND);
        }

        try {
            return V5ApiResponse::success(
                $this->resetCredits->history($client, $request->query()),
            );
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function resetCreditSummary(Request $request, int $clientId): JsonResponse
    {
        $client = LegacyUser::findById($clientId);
        if ($client === null) {
            return V5ApiResponse::error(ErrorCode::NO_CLIENT_FOUND);
        }

        try {
            return V5ApiResponse::success(
                $this->resetCredits->summary($client, $request->query()),
            );
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function checkExisting(Request $request): JsonResponse
    {
        try {
            $result = $this->clientLookup->checkExisting($request->all());

            if ($result['exists']) {
                return ApiResponse::businessError(
                    ErrorCode::BAD_REQUEST,
                    $result['message'] ?? 'Client exist',
                    $result['data'],
                );
            }

            return V5ApiResponse::success($result['data']);
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function zoomAccountIsBind(Request $request): JsonResponse
    {
        try {
            $this->clientLookup->zoomAccountIsBound($request->all());

            return V5ApiResponse::success();
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $rssid = (string) $request->input('rssid', '');
        $password = (string) $request->input('password', '');

        if ($rssid === '' || $password === '') {
            return V5ApiResponse::error(ErrorCode::MISSING_PARAMETERS);
        }

        try {
            $this->passwords->updateByRssid(
                $rssid,
                $password,
                $request->input('region_code') ? (string) $request->input('region_code') : null,
            );

            return V5ApiResponse::success();
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }

    public function resetPassword(Request $request, int $clientId): JsonResponse
    {
        $password = (string) $request->input('password', '');

        if ($password === '') {
            return V5ApiResponse::error(ErrorCode::MISSING_PARAMETERS);
        }

        try {
            $this->passwords->resetByClientId($clientId, $password);

            return V5ApiResponse::success();
        } catch (ApiException $e) {
            return V5ApiResponse::fromException($e);
        }
    }
}
