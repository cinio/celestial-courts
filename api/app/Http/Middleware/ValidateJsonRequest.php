<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateJsonRequest
{
    public function handle(
        Request $request,
        Closure $next,
    ): Response {
        if (
            $request->is('api/*') &&
            str_contains(
                strtolower($request->header('Content-Type', '')),
                'application/json',
            )
        ) {
            $content = $request->getContent();

            if ($content !== '') {
                json_decode($content);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    return ApiResponse::error(
                        'Invalid JSON request body.',
                        ['body' => [json_last_error_msg()]],
                        400,
                    );
                }
            }
        }

        return $next($request);
    }
}
