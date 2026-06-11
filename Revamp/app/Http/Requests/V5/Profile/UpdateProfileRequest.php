<?php

namespace App\Http\Requests\V5\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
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
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'gender' => ['sometimes', 'string', 'in:M,F,O'],
            'preferred_language' => ['sometimes', 'integer'],
            'confirm_email' => ['sometimes', 'email'],
        ];
    }
}
