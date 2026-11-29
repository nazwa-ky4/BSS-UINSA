<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckRole
{
    /**
     * Handle an incoming request.
     * Usage: middleware('role:nasabah,petugas')
     */
    public function handle(Request $request, Closure $next, string ...$roles): mixed
    {
        $user = $request->user();

        if (! $user || $user->status_akun !== 'Aktif' || ! in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses tidak diizinkan.'], 403);
            }
            abort(403, 'Akses tidak diizinkan.');
        }

        return $next($request);
    }
}
