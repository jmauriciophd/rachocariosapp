<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
        $exceptions->shouldRenderJsonWhen(fn (\Illuminate\Http\Request $request, \Throwable $e) =>
            $request->is('api/*') || $request->expectsJson());
    })
    ->create();
