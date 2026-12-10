<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiResponse
{
    /**
     * Success envelope: { "message": "...", "data": ... }
     */
    public static function success(
        string $message,
        mixed $data = null,
        int $status = 200,
    ): JsonResponse {
        if ($data instanceof JsonResource) {
            $data = $data->resolve(request());
        }

        return response()->json([
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * Error envelope: { "message": "...", "errors": { field: [messages] } }
     *
     * `errors` is only present when there is something field-level to report.
     */
    public static function error(
        string $message,
        ?array $errors = null,
        int $status = 400,
    ): JsonResponse {
        $body = ['message' => $message];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }
}
