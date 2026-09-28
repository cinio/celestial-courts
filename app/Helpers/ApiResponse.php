<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function success(
        string $message,
        mixed $data = null,
        int $status = 200,
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function error(
        string $message,
        mixed $error = null,
        int $status = 500,
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'error' => $error,
        ], $status);
    }
}
