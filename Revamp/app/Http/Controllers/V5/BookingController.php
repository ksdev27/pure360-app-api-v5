<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Http\Requests\V5\Booking\StoreBookingRequest;
use App\Http\Resources\V5\BookingResource;
use App\Models\LegacyUser;
use App\Services\Booking\BookingService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService) {}

    public function index(Request $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();
        $items = $this->bookingService->list($user, $request->query());

        return V5ApiResponse::paginated(
            BookingResource::collection($items)->resolve(),
            ['count' => count($items), 'filter' => $request->query('filter')],
        );
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        /** @var LegacyUser $user */
        $user = $request->user();

        return V5ApiResponse::success(
            new BookingResource($this->bookingService->create($user, $request->validated())),
            201,
        );
    }

    public function show(Request $request, int $booking): JsonResponse
    {
        return V5ApiResponse::success(
            new BookingResource($this->bookingService->find($booking)),
        );
    }

    public function destroy(Request $request, int $booking): JsonResponse
    {
        $this->bookingService->cancel($booking);

        return V5ApiResponse::success(null);
    }
}
