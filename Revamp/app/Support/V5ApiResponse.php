<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class V5ApiResponse
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    public static function success(
        mixed $data = null,
        int $code = 200,
        string $message = 'Success',
        ?array $meta = null,
    ): JsonResponse {
        $payload = [
            'error' => ['code' => $code, 'message' => $message],
            'data' => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $code >= 400 ? $code : 200);
    }

    public static function error(int $code, string $message, ?int $httpStatus = null): JsonResponse
    {
        return ApiResponse::error($code, $message, $httpStatus);
    }

    /**
     * @param  array<int, mixed>  $items
     * @param  array<string, mixed>  $pagination
     */
    public static function paginated(array $items, array $pagination, string $message = 'Success'): JsonResponse
    {
        return self::success($items, 200, $message, ['pagination' => $pagination]);
    }
}
