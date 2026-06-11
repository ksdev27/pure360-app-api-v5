<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(mixed $data = null, int $code = 200, string $message = 'Success'): JsonResponse
    {
        return response()->json([
            'error' => ['code' => $code, 'message' => $message],
            'data' => $data,
        ], $code >= 400 ? $code : 200);
    }

    public static function error(int $code, string $message, ?int $httpStatus = null): JsonResponse
    {
        $httpStatus = $httpStatus ?? ($code >= 100 && $code < 600 ? $code : 400);

        return response()->json([
            'error' => ['code' => $code, 'message' => $message],
            'data' => null,
        ], $httpStatus);
    }
}
