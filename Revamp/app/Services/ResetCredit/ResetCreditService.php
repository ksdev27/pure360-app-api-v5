<?php

namespace App\Services\ResetCredit;

use App\Exceptions\ApiException;
use App\Models\LegacyUser;
use App\Models\Pure360\BusinessSetting;
use App\Models\Pure360\ResetCredit;
use App\Support\ErrorCode;

class ResetCreditService
{
    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     */
    public function history(LegacyUser $client, array $query): array
    {
        $regionId = (int) ($query['region_id'] ?? 0);
        if ($regionId < 1) {
            throw new ApiException(ErrorCode::MISSING_PARAMETERS);
        }

        $conditions = [];
        $locationIds = (string) ($query['location_ids'] ?? '');
        if ($locationIds !== '') {
            $conditions['location_ids'] = array_map('trim', explode('|', $locationIds));
        }

        $postDate = (string) ($query['post_date'] ?? '');
        if ($postDate !== '') {
            $conditions['r.post_date'] = $postDate;
        }

        $type = (string) ($query['type'] ?? '');
        if ($type !== '') {
            $conditions['r.action'] = array_map('trim', explode('|', $type));
        }

        $clockFormat = ! empty($client->clock_view_12hr) ? 'h:iA' : 'H:i';

        return ResetCredit::historyForClient((int) $client->id, $conditions, $clockFormat);
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(LegacyUser $client, array $query): array
    {
        $regionId = (int) ($query['region_id'] ?? 0);
        if ($regionId < 1) {
            throw new ApiException(ErrorCode::MISSING_PARAMETERS);
        }

        return ResetCredit::summaryForClient((int) $client->id);
    }

    /**
     * @return array<string, mixed>
     */
    public function rule(int $regionId): array
    {
        if ($regionId < 1) {
            throw new ApiException(ErrorCode::MISSING_PARAMETERS);
        }

        $rule = BusinessSetting::latestRule('reset_session_deduct_each_minutes', $regionId);

        if (! is_array($rule)) {
            return [
                'public' => ['minutes' => 1, 'credit' => 1, 'message' => 'Public class = 1 minute = 1 credit'],
                'private' => ['minutes' => 1, 'credit' => 1, 'message' => 'Private room = 1 minute = 1 credit'],
            ];
        }

        $message = [];
        foreach ($rule as $classType => $rules) {
            if (is_array($rules) && empty($rules['message'])) {
                $rules['message'] = null;
            }
            $message[$classType] = $rules;
        }

        return $message;
    }
}
