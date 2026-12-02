<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecureDeviceApi
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->isSecure() && !RanchoSecurity::isLocalDevelopment($request)) {
            return response()->json(['message' => 'Acesse pelo endereço HTTPS oficial do hotel.'], 403)
                ->header('Cache-Control', 'no-store');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
