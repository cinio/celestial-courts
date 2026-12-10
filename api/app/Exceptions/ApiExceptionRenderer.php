<?php

namespace App\Exceptions;

use App\Helpers\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Turns any exception thrown inside an API request into the standard
 * JSON error envelope, without leaking internals outside debug mode.
 */
class ApiExceptionRenderer
{
    public static function render(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => ApiResponse::error(
                'The given data was invalid.',
                $e->errors(),
                422,
            ),

            $e instanceof AuthenticationException => ApiResponse::error(
                'Unauthenticated.',
                null,
                401,
            ),

            $e instanceof AuthorizationException,
            $e instanceof AccessDeniedHttpException => ApiResponse::error(
                $e->getMessage() ?: 'This action is unauthorized.',
                null,
                403,
            ),

            // Laravel's own message names the model class, so use a fixed one.
            $e instanceof ModelNotFoundException,
            $e instanceof NotFoundHttpException => ApiResponse::error(
                'Resource not found.',
                null,
                404,
            ),

            $e instanceof BadRequestHttpException => ApiResponse::error(
                'Invalid request body.',
                null,
                400,
            ),

            $e instanceof HttpExceptionInterface => self::http($e),

            default => self::serverError($e),
        };
    }

    private static function http(HttpExceptionInterface&Throwable $e): JsonResponse
    {
        $status = $e->getStatusCode();

        $message = $status < 500 && $e->getMessage() !== ''
            ? $e->getMessage()
            : (Response::$statusTexts[$status] ?? 'Error') . '.';

        return response()->json(['message' => $message], $status, $e->getHeaders());
    }

    private static function serverError(Throwable $e): JsonResponse
    {
        $body = ['message' => 'Server error.'];

        if (config('app.debug')) {
            $body['debug'] = [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ];
        }

        return response()->json($body, 500);
    }
}
