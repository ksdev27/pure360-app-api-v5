<?php

namespace App\Http\Resources\V5;

use App\Models\LegacyUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LegacyUser */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'gender' => $this->gender,
            'region' => $this->region,
            'mbo_client_uid' => $this->mbo_client_uid,
            'mbo_client_rssid' => $this->mbo_client_rssid,
            'preferred_language' => $this->preferred_language,
        ];
    }
}
