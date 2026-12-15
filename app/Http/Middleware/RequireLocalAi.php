<?php

namespace App\Http\Middleware;

use App\Services\LocalAiAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireLocalAi
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!app(LocalAiAccess::class)->enabled()) {
            if ($request->routeIs('assistant.index')) {
                return redirect()->route(
                    $request->user()?->allows('tickets.create') ? 'tickets.intake' : 'tickets.mine'
                );
            }
            abort(404);
        }

        return $next($request);
    }
}
