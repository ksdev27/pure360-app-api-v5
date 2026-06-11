<?php

namespace App\Http\Requests\V5\Auth;

use Illuminate\Foundation\Http\FormRequest;

class AdminLoginRequest extends FormRequest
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
            'region_id' => ['required', 'integer', 'in:1,2,3,4'],
            'staff_id' => ['required', 'integer', 'min:1'],
            'device_name' => ['sometimes', 'string', 'max:60'],
        ];
    }
}
