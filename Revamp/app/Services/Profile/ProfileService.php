<?php

namespace App\Services\Profile;

use App\Models\LegacyUser;

class ProfileService
{
    /**
     * @return array<string, mixed>
     */
    public function getProfile(LegacyUser $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'gender' => $user->gender,
            'mbo_client_uid' => $user->mbo_client_uid,
            'mbo_client_rssid' => $user->mbo_client_rssid,
            'preferred_language' => $user->preferred_language,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function updateProfile(LegacyUser $user, array $payload): LegacyUser
    {
        $allowed = ['first_name', 'last_name', 'gender', 'preferred_language', 'confirm_email'];
        $updates = array_intersect_key($payload, array_flip($allowed));

        if ($updates !== []) {
            $user->fill($updates);
            $user->save();
        }

        return $user->fresh() ?? $user;
    }
}
