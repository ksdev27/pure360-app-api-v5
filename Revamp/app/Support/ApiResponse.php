<?php

namespace App\Support;

use App\Exceptions\ApiException;
use Illuminate\Http\JsonResponse;

class ApiResponse
{
    private static function catalog(): ErrorCatalog
    {
        return app(ErrorCatalog::class);
    }

    public static function success(
        mixed $data = null,
        ?int $code = null,
        ?string $message = null,
        ?int $languageId = null,
    ): JsonResponse {
        $catalog = self::catalog();
        $code ??= $catalog->successCode();
        $message ??= $catalog->successMessage();

        return response()->json([
            'error' => ['code' => $code, 'message' => $message],
            'data' => $data,
        ], $catalog->httpStatus($code) >= 400 ? $catalog->httpStatus($code) : 200);
    }

    public static function error(
        int $code,
        ?string $message = null,
        ?int $httpStatus = null,
        ?int $languageId = null,
    ): JsonResponse {
        $catalog = self::catalog();

        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $catalog->message($code, $message, $languageId),
            ],
            'data' => null,
        ], $catalog->httpStatus($code, $httpStatus));
    }

    public static function fromException(ApiException $exception): JsonResponse
    {
        return self::error(
            $exception->errorCode,
            $exception->getMessage(),
            $exception->httpStatus,
            $exception->languageId,
        );
    }

    /**
     * Error using a config custom_messages key (auth / middleware strings).
     */
    public static function keyedError(int $code, string $customKey, ?int $httpStatus = null): JsonResponse
    {
        $catalog = self::catalog();

        return self::error($code, $catalog->custom($customKey), $httpStatus);
    }

    /**
     * Catalog list response — datetime at root level (CI v3 convention).
     *
     * @param  array<int, mixed>  $items
     */
    public static function catalogList(string $key, array $items): JsonResponse
    {
        $catalog = self::catalog();

        return response()->json([
            'error' => [
                'code' => $catalog->successCode(),
                'message' => $catalog->successMessage(),
            ],
            'data' => [$key => $items],
            'datetime' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * CI convention — HTTP 200 with a business error code in the JSON body.
     */
    public static function businessError(int $code, string $message, mixed $data = null): JsonResponse
    {
        return response()->json([
            'error' => ['code' => $code, 'message' => $message],
            'data' => $data,
        ], 200);
    }
}
