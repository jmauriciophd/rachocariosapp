<?php

namespace App\Http\Middleware;

use App\Services\RanchoLicense;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireRanchoLicense
{
    public function __construct(private readonly RanchoLicense $license)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $status = $this->license->status();
        $viewStatus = array_diff_key($status, array_flip(['code', 'public_key']));

        if ($status['status'] === 'ativo' || $request->routeIs('licenca.show', 'licenca.renovar', 'api.logout-token', 'logout')) {
            view()->share('licencaStatus', $viewStatus);
            return $next($request);
        }

        $headers = ['Cache-Control' => 'no-store'];
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'code' => 'license_inactive',
                'status' => 'licenca_bloqueada',
                'message' => $status['mensagem'],
            ], 403, $headers);
        }

        if ($request->routeIs('login', 'mobile.login')) {
            return response()->view('license-unavailable', ['message' => $status['mensagem']], 403, $headers);
        }

        return redirect()->route('mobile.login')->withHeaders($headers);
    }
}
