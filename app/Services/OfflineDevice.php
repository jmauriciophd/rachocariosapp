<?php

namespace App\Services;

use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

final class OfflineDevice
{
    public static function name(Request $request, ?string $reference = null): string
    {
        $agent = (string) $request->userAgent();
        $kind = match (true) {
            str_contains($agent, 'Android') => 'Celular ou tablet Android',
            str_contains($agent, 'iPhone') => 'iPhone',
            str_contains($agent, 'iPad') => 'iPad',
            default => 'Dispositivo Rancho',
        };

        return $kind.' · '.($reference ?? strtoupper(bin2hex(random_bytes(4))));
    }

    public static function fromSync(Request $request): ?string
    {
        if (!$request->routeIs('api.offline.store', 'api.offline.update')) {
            return null;
        }
        $token = $request->user()?->currentAccessToken();
        if (!$token instanceof PersonalAccessToken || !$token->can('offline:chamados')) {
            return null;
        }

        // Older tokens used the raw browser agent as their name. Do not display it.
        return preg_match('/\A(?:Celular ou tablet Android|iPhone|iPad|Dispositivo Rancho) · [A-F0-9]{8}\z/u', $token->name)
            ? $token->name
            : 'Dispositivo Rancho · '.strtoupper(substr(hash('sha256', (string) $token->id), 0, 8));
    }
}
