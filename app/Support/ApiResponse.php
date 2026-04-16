<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    public static function success(string $message, mixed $data = null, int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'code' => $code,
        ], $code);
    }

    public static function error(string $message, mixed $data = null, int $code = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
            'code' => $code,
        ], $code);
    }

    protected function successResponse(string $message, mixed $data = null, int $code = 200): JsonResponse
    {
        return self::success($message, $data, $code);
    }

    protected function errorResponse(string $message, mixed $data = null, int $code = 400): JsonResponse
    {
        return self::error($message, $data, $code);
    }
}
