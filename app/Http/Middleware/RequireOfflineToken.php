<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

final class RequireOfflineToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        abort_unless($request->user()?->active, 401);
        abort_unless($token instanceof PersonalAccessToken && $token->can('offline:chamados'), 403);

        return $next($request);
    }
}
