<?php

namespace App\Http\Requests\V5\Booking;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_id' => ['required', 'integer'],
            'region_id' => ['sometimes', 'integer', 'in:1,2,3,4'],
        ];
    }
}
