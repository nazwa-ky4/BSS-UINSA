<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiExceptionRenderer;
use Closure;
use Illuminate\Http\Request;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): mixed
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

        if ($user->status_akun !== 'Aktif') {
            return ApiExceptionRenderer::error(
                'ACCOUNT_INACTIVE',
                'Akun Anda berstatus Nonaktif. Hubungi Admin.',
                [],
                403
            );
        }

        return $next($request);
    }
}
