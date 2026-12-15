<?php

use App\Services\DatabaseAvailability;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo('/');
        $middleware->web(append: [
            \App\Http\Middleware\RanchoSecurity::class,
            \App\Http\Middleware\RequireRanchoLicense::class,
        ]);
        $middleware->api(prepend: [
            \App\Http\Middleware\SecureDeviceApi::class,
            \App\Http\Middleware\RequireRanchoLicense::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(["codigo_licenca", "code", "secret", "master_password"]);
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() !== 419 || $request->expectsJson() || $request->is('api/*')) {
                return null;
            }

            return response()->view('errors.419', [], 419, [
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'",
            ]);
        });

        $exceptions->render(function (PDOException $exception, Request $request) {
            if (!DatabaseAvailability::connectionFailed($exception)) {
                return null;
            }

            // Preserve the error in server logs, but let the PWA use its existing
            // 503 fallback without sending database or connection details to clients.
            $message = 'O banco de dados do Rancho está indisponível no momento.';
            $headers = ['Cache-Control' => 'private, no-store'];

            return $request->expectsJson() || $request->is('api/*')
                ? response()->json(['code' => 'database_unavailable', 'message' => $message], 503, $headers)
                : response($message, 503, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
        });

        $exceptions->shouldRenderJsonWhen(fn (\Illuminate\Http\Request $request, \Throwable $e) =>
            $request->is('api/*') || $request->expectsJson());
    })
    ->create();
