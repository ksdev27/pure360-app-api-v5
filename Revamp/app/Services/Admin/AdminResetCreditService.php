<?php

namespace App\Services\Admin;

use App\Models\LegacyUser;
use App\Services\ResetCredit\ResetCreditService;

/**
 * @deprecated Use ResetCreditService directly; kept as thin alias for admin controllers.
 */
class AdminResetCreditService
{
    public function __construct(private readonly ResetCreditService $resetCredits) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array<int, array<string, mixed>>
     */
    public function history(LegacyUser $client, array $query): array
    {
        return $this->resetCredits->history($client, $query);
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(LegacyUser $client, array $query): array
    {
        return $this->resetCredits->summary($client, $query);
    }
}
