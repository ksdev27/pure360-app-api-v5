<?php

namespace App\Http\Controllers\V5\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\V5\Admin\Concerns\ForwardsV3Admin;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OperationsController extends Controller
{
    use ForwardsV3Admin;

    public function booking(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/booking', 'POST');
    }

    public function cancelBooking(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/cancel_booking', 'POST');
    }

    public function checkIn(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin_check_in', 'POST');
    }

    public function checkInByQrCode(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin_check_in_by_qr_code', 'POST');
    }

    public function signIn(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin_sign_in', 'POST');
    }

    public function createClient(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/client', 'POST');
    }

    public function clientCheckIn(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/client/checkin', 'POST');
    }

    public function purchaseService(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/client/purchase/service', 'POST');
    }

    public function syncProfile(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/client/sync/profile', 'POST');
    }

    public function syncService(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/client/sync/service', 'POST');
    }

    public function updateClientInfo(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/update_client_info', 'POST');
    }

    public function updateClientProfile(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin_update_client_profile', 'POST');
    }

    public function classCount(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/class_admin_count', 'POST');
    }

    public function addClass(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/class_admin_add_class', 'POST');
    }

    public function deleteClass(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/class_admin_del_class', 'POST');
    }
}
