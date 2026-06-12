<?php

namespace App\Services\User;

use App\Integrations\AdminPanel\Pure360AdminPanelBridge;
use App\Models\LegacyUser;
use Illuminate\Http\JsonResponse;

class MedicalClearanceService
{
    public function view(LegacyUser $user, int $regionId, int $languageId): JsonResponse
    {
        $bridge = new Pure360AdminPanelBridge($regionId, $languageId);
        $response = $bridge->request('POST', 'api/pt-kickstarter/get-medical-clearance-view', [
            'json' => [
                'client_id' => $user->id,
                'session_id' => $user->session_id,
            ],
        ]);

        $body = is_array($response['body']) ? $response['body'] : [];
        unset($body['success']);
        $code = $body['error']['code'] ?? ($response['status'] ?: 200);

        return response()->json($body, is_int($code) && $code >= 100 && $code < 600 ? $code : 200);
    }
}
