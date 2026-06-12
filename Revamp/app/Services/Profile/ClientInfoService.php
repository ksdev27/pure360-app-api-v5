<?php

namespace App\Services\Profile;

use App\Exceptions\ApiException;
use App\Models\LegacyUser;
use App\Models\Pure360\ClientDetail;
use App\Models\Pure360\Location;
use App\Support\ErrorCode;

class ClientInfoService
{
    /**
     * Authenticated user — v3 get_client_info.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function forUser(LegacyUser $user, array $query = []): array
    {
        $details = ClientDetail::findByClientId((int) $user->id);
        $homeClub = ! empty($user->home_club_id)
            ? Location::onRead()->where('id', (int) $user->home_club_id)->first()
            : null;

        $birthday = $this->formatBirthday($user->birthday);
        $state = '';
        $stateCode = 'na';

        $data = [
            'id' => (int) $user->id,
            'mbo_rssid' => $user->displayRssid(),
            'main_rssid' => (string) ($user->main_rssid ?? ''),
            'mbo_uid' => (string) ($user->mbo_client_uid ?? ''),
            'first_name' => (string) ($user->first_name ?? ''),
            'last_name' => (string) ($user->last_name ?? ''),
            'nickname' => (string) ($user->nickname ?? ''),
            'contact_no' => (string) ($details->contact_no ?? ''),
            'email' => (string) ($details->email_address ?? ''),
            'username' => (string) ($user->username ?? ''),
            'preferred_location' => (string) ($homeClub->location_name ?? ''),
            'address' => (string) ($details->address_line ?? $details->address ?? ''),
            'district' => (string) ($details->district ?? ''),
            'state' => $state,
            'postal_code' => (string) ($details->postal_code ?? ''),
            'country' => (string) ($details->country ?? ''),
            'birthday' => $birthday,
            'home_phone' => (string) ($details->home_phone ?? ''),
            'work_phone' => (string) ($details->work_phone ?? ''),
            'work_extension' => (string) ($details->work_extension ?? ''),
            'mobile_phone' => (string) ($details->mobile_phone ?? ''),
            'email_reminder' => ($user->confirm_email ?? '') === '1',
            'news_subscription' => ! empty($details->subscription),
            'auto_waitlist' => ($user->auto_waitlist ?? '') === '1',
            'clock_view_12hr' => ($user->clock_view_12hr ?? '') === '1',
            'direct_marketing' => ($user->enews_subscribed ?? '') === '1',
            'contact_id' => null,
            'ext_ref_contact_id' => null,
            'ext_ref_reset_id' => null,
            'state_code' => $stateCode,
            'reset_state' => 'Active',
            'reset_state_code' => 'active',
            'suspension' => null,
        ];

        if ((int) ($query['is_mobile'] ?? 0) === 1) {
            $data['is_yoga'] = false;
            $data['is_fitness'] = false;
            $data['vaccination_status'] = (int) ($user->is_vaccinated ?? 0) === 1 ? 1 : 0;
            $data['picture'] = (string) ($user->image ?? '');
        }

        return ['user' => $data];
    }

    /**
     * Admin lookup by rssid — v3 admin/client/info.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function forRssid(array $query): array
    {
        $regionId = (int) ($query['region_id'] ?? 0);
        $rssid = (string) ($query['rssid'] ?? '');

        if ($regionId < 1 || $rssid === '') {
            throw new ApiException(ErrorCode::MISSING_PARAMETERS);
        }

        $user = LegacyUser::findByRssid($rssid, $regionId);
        if ($user === null) {
            throw new ApiException(ErrorCode::NO_CLIENT_FOUND);
        }

        $result = $this->forUser($user, $query);
        $userData = $result['user'];
        $userData['email_address'] = $userData['email'] ?? '';
        $userData['notification_type'] = (string) ($user->notification_type ?? '');
        $userData['notification_id'] = (string) ($user->notification_id ?? '');
        $userData['session_id'] = (string) ($user->session_id ?? '');
        unset($userData['email'], $userData['nickname'], $userData['work_extension'],
            $userData['clock_view_12hr'], $userData['direct_marketing'],
            $userData['contact_id'], $userData['ext_ref_contact_id'], $userData['ext_ref_reset_id']);

        if (! empty($user->home_club_id)) {
            $homeClub = Location::onRead()->where('id', (int) $user->home_club_id)->first();
            if ($homeClub) {
                $userData['home_club'] = [
                    'code' => (string) ($homeClub->location_code ?? ''),
                    'name' => (string) ($homeClub->location_name ?? ''),
                ];
            }
        }

        return ['user' => $userData];
    }

    private function formatBirthday(mixed $birthday): string
    {
        if (empty($birthday)) {
            return '';
        }

        $formatted = date('Y-m-d', (int) $birthday / 1000);

        return $formatted === '1970-01-01' ? '' : $formatted;
    }
}
