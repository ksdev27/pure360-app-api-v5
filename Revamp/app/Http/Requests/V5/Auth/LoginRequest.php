<?php

namespace App\Http\Requests\V5\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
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
            'username' => ['required_without_all:wechat_open_id,uuid', 'string'],
            'password' => ['required_with:username', 'string'],
            'wechat_open_id' => ['sometimes', 'string'],
            'uuid' => ['sometimes', 'string'],
            'otp' => ['required_with:uuid', 'string'],
            'language_id' => ['sometimes', 'integer'],
            'notification_id' => ['sometimes', 'nullable', 'string'],
            'notification_type' => ['sometimes', 'string', 'in:fcm,jpush'],
            'device_name' => ['sometimes', 'string', 'max:60'],
            'platform' => ['sometimes', 'string'],
        ];
    }
}
