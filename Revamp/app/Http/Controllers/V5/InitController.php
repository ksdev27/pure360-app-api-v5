<?php

namespace App\Http\Controllers\V5;

use App\Http\Controllers\Controller;
use App\Models\LegacyUser;
use App\Services\Auth\InitSettingService;
use App\Support\V5ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InitController extends Controller
{
    public function __construct(private readonly InitSettingService $initSetting) {}

    public function show(Request $request): JsonResponse
    {
        /** @var LegacyUser|null $user */
        $user = $request->user();

        return V5ApiResponse::success(
            $this->initSetting->initSetting($request->query(), $user),
            200,
            'Success',
            ['api_version' => 'v5'],
        );
    }
}
