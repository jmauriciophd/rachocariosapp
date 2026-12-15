<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RanchoSecurity
{
    public static function isLocalDevelopment(Request $request): bool
    {
        return app()->environment('local')
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]', '::1'], true)
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);
    }

    public function handle(Request $request, Closure $next)
    {
        $local = self::isLocalDevelopment($request);
        abort_unless($request->isSecure() || $local, 403, 'Acesse pelo endereço HTTPS oficial do hotel.');
        $user = $request->user();
        $route = $request->route()?->getName();
        if ($user) {
            $session = $request->session();
            $device = $request->cookie('rancho_device');
            $fingerprint = $device ? hash('sha256', $device.'|'.$request->userAgent()) : '';
            $last = (int) $session->get('rancho.activity', 0);
            if (!$user->active || !hash_equals($user->webCredentialStamp(), (string) $session->get('rancho.credential'))
                || !$fingerprint || !hash_equals((string) $session->get('rancho.device'), $fingerprint) || time() - $last >= ((int) config('session.lifetime') * 60)) {
                Log::channel('rancho_audit')->notice('session_rejected', ['user' => $user->id]);
                Auth::logout();
                $session->invalidate();
                $session->regenerateToken();
                return $request->expectsJson() ? response()->json(['message' => 'Sessão expirada.'], 401) : redirect()->route('login');
            }
            if (!$local && $user->isAdmin() && !$session->get('rancho.verified') && !in_array($route, ['rancho.2fa', 'rancho.2fa.verify', 'logout', 'mobile.login', 'licenca.show', 'licenca.renovar'], true)) {
                return $request->expectsJson() ? response()->json(['message' => 'Verificação em duas etapas necessária.'], 403) : redirect()->route('rancho.2fa');
            }
            if (!in_array($route, ['admin.alerts', 'admin.health', 'rancho.sync', 'rancho.offline.prepare', 'assistant.status', 'operations.notices.count'], true)) {
                $session->put('rancho.activity', time());
            }
        }

        $response = $next($request);
        if (!$local && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Cache-Control', 'private, no-store');
        if ($user && !in_array($route, ['admin.alerts', 'admin.health', 'rancho.sync', 'rancho.offline.prepare', 'assistant.status', 'operations.notices.count'], true)) {
            Log::channel('rancho_audit')->info('request', [
                'user' => $user->id, 'route' => $route, 'method' => $request->method(),
                'ticket' => $request->route('ticket')?->id ?? null,
                'status' => $response->getStatusCode(),
            ]);
        }

        return $response;
    }
}
