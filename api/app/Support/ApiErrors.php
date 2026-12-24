<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Turns every exception into the one error shape: message, code, errors. */
class ApiErrors
{
    public static function render(Throwable $e): JsonResponse
    {
        if ($e instanceof ValidationException) {
            return self::make($e->status, 'validation_failed', $e->getMessage(), $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return self::make(401, 'unauthenticated', 'Please sign in.');
        }

        if ($e instanceof AuthorizationException) {
            return self::make($e->status() ?? 403, 'forbidden', 'You do not have permission to do this.');
        }

        if ($e instanceof ConfirmationRequiredException) {
            return self::make(409, 'conflict', $e->getMessage(), ['warnings' => $e->warnings])
                ->withHeaders($e->getHeaders());
        }

        if ($e instanceof HttpExceptionInterface) {
            [$code, $message] = match ($e->getStatusCode()) {
                403 => ['forbidden', 'You do not have permission to do this.'],
                404 => ['not_found', 'Not found.'],
                405 => ['method_not_allowed', 'This action is not available here.'],
                409 => ['conflict', $e->getMessage() ?: 'This conflicts with the current state.'],
                429 => ['too_many_requests', 'Too many attempts. Please wait and try again.'],
                503 => ['unavailable', 'The system is being updated. Please try again in a few minutes.'],
                default => ['http_error', $e->getStatusCode() < 500 ? ($e->getMessage() ?: 'The request could not be completed.') : 'Something went wrong.'],
            };

            return self::make($e->getStatusCode(), $code, $message)->withHeaders($e->getHeaders());
        }

        return self::make(500, 'server_error', config('app.debug') ? $e->getMessage() : 'Something went wrong.');
    }

    /** @param array<string, list<string>> $errors */
    private static function make(int $status, string $code, string $message, array $errors = []): JsonResponse
    {
        return new JsonResponse(['message' => $message, 'code' => $code, 'errors' => (object) $errors], $status);
    }
}
