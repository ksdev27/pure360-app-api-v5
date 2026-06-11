<?php

namespace App\Services\Booking;

use App\Models\LegacyUser;
use App\Models\Pure360\ClassBooking;

class BookingService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function list(LegacyUser $user, array $filters = []): array
    {
        return ClassBooking::forClient(
            $user->id,
            $filters['filter'] ?? null,
        )->map(fn ($row) => $row->toArray())->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(LegacyUser $user, array $payload): array
    {
        $id = ClassBooking::createForClient($user->id, $payload['class_id'] ?? null);

        return $this->find($id);
    }

    /**
     * @return array<string, mixed>
     */
    public function find(int $bookingId): array
    {
        $row = ClassBooking::findById($bookingId);

        return $row ? $row->toArray() : [];
    }

    public function cancel(int $bookingId): void
    {
        ClassBooking::cancelById($bookingId);
    }
}
