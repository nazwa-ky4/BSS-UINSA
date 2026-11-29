<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiExceptionRenderer;
use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): mixed
    {
        $user = $request->user();

        if (! $user) {
            return ApiExceptionRenderer::error(
                'UNAUTHENTICATED',
                'Autentikasi diperlukan. Silakan masuk terlebih dahulu.',
                [],
                401
            );
        }

        if (! in_array($user->role, $roles, true)) {
            return ApiExceptionRenderer::error(
                'FORBIDDEN',
                'Anda tidak memiliki hak akses untuk fitur ini.',
                [],
                403
            );
        }

        return $next($request);
    }
}
