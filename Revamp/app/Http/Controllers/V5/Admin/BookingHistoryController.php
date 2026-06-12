<?php

namespace App\Http\Controllers\V5\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\V5\Admin\Concerns\ForwardsV3Admin;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BookingHistoryController extends Controller
{
    use ForwardsV3Admin;

    public function index(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/get_booking_history');
    }

    public function byUsername(Request $request): Response
    {
        return $this->forwardV3($request, '/api/v3/admin/get_booking_history_by_username');
    }
}
