<?php

use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => CheckRole::class,
            'api.role' => EnsureRole::class,
            'api.active' => EnsureAccountActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            $apiResponse = ApiExceptionRenderer::render($e, $request);
            if ($apiResponse !== null) {
                return $apiResponse;
            }

            if (
                $e instanceof \Illuminate\Session\TokenMismatchException
                || ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface && $e->getStatusCode() === 419)
            ) {
                if ($request->is('keluar')) {
                    return redirect('/masuk')->with('error', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
                }

                return redirect()->back()
                    ->withInput($request->except(['password', 'password_confirmation', '_token']))
                    ->with('error', 'Sesi halaman telah kedaluwarsa karena terlalu lama tidak aktif. Silakan kirim ulang.');
            }

            return null;
        });
    })->create();
