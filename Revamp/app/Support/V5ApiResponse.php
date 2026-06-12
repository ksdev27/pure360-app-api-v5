<?php

namespace App\Support;

use App\Exceptions\ApiException;
use Illuminate\Http\JsonResponse;

class V5ApiResponse
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    public static function success(
        mixed $data = null,
        ?int $code = null,
        ?string $message = null,
        ?array $meta = null,
        ?int $languageId = null,
    ): JsonResponse {
        $catalog = app(ErrorCatalog::class);
        $code ??= $catalog->successCode();
        $message ??= $catalog->successMessage();

        $payload = [
            'error' => ['code' => $code, 'message' => $message],
            'data' => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        $httpStatus = $catalog->httpStatus($code);

        return response()->json($payload, $httpStatus >= 400 ? $httpStatus : 200);
    }

    public static function error(
        int $code,
        ?string $message = null,
        ?int $httpStatus = null,
        ?int $languageId = null,
    ): JsonResponse {
        return ApiResponse::error($code, $message, $httpStatus, $languageId);
    }

    public static function fromException(ApiException $exception): JsonResponse
    {
        return ApiResponse::fromException($exception);
    }

    public static function keyedError(int $code, string $customKey, ?int $httpStatus = null): JsonResponse
    {
        return ApiResponse::keyedError($code, $customKey, $httpStatus);
    }

    /**
     * @param  array<int, mixed>  $items
     * @param  array<string, mixed>  $pagination
     */
    public static function paginated(array $items, array $pagination, ?string $message = null): JsonResponse
    {
        return self::success($items, null, $message, ['pagination' => $pagination]);
    }
}
