<?php

namespace App\Services\Admin;

use App\Exceptions\ApiException;
use App\Models\LegacyUser;
use App\Models\Pure360\ClientDetail;
use App\Support\ErrorCode;

class AdminClientLookupService
{
    /**
     * @param  array<string, mixed>  $input
     * @return array{exists: bool, data: array<string, mixed>}
     */
    public function checkExisting(array $input): array
    {
        $email = isset($input['email']) ? trim((string) $input['email']) : null;
        $contactNo = isset($input['contact_no']) ? trim((string) $input['contact_no']) : null;

        if (($email === null || $email === '') && ($contactNo === null || $contactNo === '')) {
            throw new ApiException(ErrorCode::MISSING_PARAMETERS);
        }

        if ($email !== null && $email === '') {
            throw new ApiException(ErrorCode::MISSING_PARAMETERS, 'Email is empty');
        }

        if ($contactNo !== null && $contactNo === '') {
            throw new ApiException(ErrorCode::MISSING_PARAMETERS, 'Contact no is empty');
        }

        $client = null;

        if ($email !== null && $email !== '') {
            $client = LegacyUser::findByUsername($email);
        }

        if ($client === null && $contactNo !== null && $contactNo !== '') {
            $detail = ClientDetail::onRead()->where('contact_no', $contactNo)->first();
            if ($detail !== null) {
                $client = LegacyUser::findById((int) $detail->client_id);
            }
        }

        if ($client === null) {
            return ['exists' => false, 'data' => []];
        }

        $responseData = [];
        if (filter_var($input['return_id'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $responseData = [
                'id' => (int) $client->id,
                'mbo_client_uid' => $client->mbo_client_uid,
                'mbo_client_rssid' => $client->mbo_client_rssid,
            ];
        }

        if (isset($input['check_status'])) {
            $status = array_map('strtolower', explode(',', (string) $input['check_status']));
            if (in_array(strtolower((string) $client->mbo_status), $status, true)) {
                return [
                    'exists' => true,
                    'data' => $responseData,
                    'message' => 'Client exist with status',
                ];
            }

            return ['exists' => false, 'data' => $responseData];
        }

        return [
            'exists' => true,
            'data' => $responseData,
            'message' => 'Client exist',
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function zoomAccountIsBound(array $input): void
    {
        foreach (['region_id', 'zoom_account'] as $field) {
            if (! isset($input[$field]) || $input[$field] === '') {
                throw new ApiException(ErrorCode::MISSING_PARAMETERS);
            }
        }

        $query = LegacyUser::onRead()->where('zoom_account', (string) $input['zoom_account']);

        if (isset($input['rssid']) && $input['rssid'] !== '') {
            $query->where('mbo_client_rssid', '!=', $input['rssid']);
        }

        if ($query->exists()) {
            throw new ApiException(ErrorCode::BAD_REQUEST, 'Zoom accountis exist');
        }
    }
}
