<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ApiExceptionRenderer
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        if ($e instanceof ValidationException) {
            return self::error('VALIDATION_ERROR', 'Data yang dikirim tidak valid.', $e->errors(), 422);
        }

        if ($e instanceof AuthenticationException) {
            return self::error('UNAUTHENTICATED', 'Autentikasi diperlukan. Silakan masuk terlebih dahulu.', [], 401);
        }

        if ($e instanceof AuthorizationException) {
            return self::error('FORBIDDEN', $e->getMessage() ?: 'Anda tidak memiliki hak akses untuk fitur ini.', [], 403);
        }

        if ($e instanceof ModelNotFoundException) {
            return self::error('NOT_FOUND', 'Data tidak ditemukan.', [], 404);
        }

        if ($e instanceof ThrottleRequestsException) {
            return self::error('TOO_MANY_REQUESTS', 'Terlalu banyak percobaan. Silakan coba beberapa saat lagi.', [], 429);
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $code = match ($status) {
                400 => 'BAD_REQUEST',
                401 => 'UNAUTHENTICATED',
                403 => 'FORBIDDEN',
                404 => 'NOT_FOUND',
                409 => 'CONFLICT',
                422 => 'UNPROCESSABLE_ENTITY',
                429 => 'TOO_MANY_REQUESTS',
                default => 'HTTP_ERROR',
            };

            return self::error($code, $e->getMessage() ?: 'Permintaan tidak dapat diproses.', [], $status);
        }

        if ($e instanceof DomainException) {
            return self::error($e->errorCode(), $e->getMessage(), $e->details(), $e->status());
        }

        $message = config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan pada server.';

        return self::error('INTERNAL_ERROR', $message, [], 500);
    }

    public static function error(string $code, string $message, array $details = [], int $status = 400): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details,
            ],
        ], $status);
    }
}
