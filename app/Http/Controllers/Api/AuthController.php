<?php

namespace App\Http\Controllers\Api;

use App\Http\Middleware\RanchoSecurity;
use App\Models\HotelLocation;
use App\Models\KnowledgeArticle;
use App\Models\RequestType;
use App\Models\Ticket;
use App\Models\User;
use App\Services\OfflineDevice;
use App\Services\RanchoLicense;
use App\Services\RanchoTotp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;

final class AuthController
{
    public function login(Request $request, RanchoLicense $license, RanchoTotp $totp): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|max:190',
            'password' => 'required|string|max:255',
            'device_name' => 'required|string|max:255',
            'device_reference' => ['nullable', 'regex:/\A[A-F0-9]{8}\z/'],
            'code' => 'nullable|digits:6',
        ]);
        $email = mb_strtolower($data['email']);
        $key = 'hotel-login:'.hash('sha256', $email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'Limite de tentativas atingido. Aguarde antes de tentar novamente.'], 429);
        }

        $user = User::query()->where('email', $email)->first();
        if (!$user || !$user->active || !Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 900);
            Log::channel('rancho_audit')->notice('device_login_invalid', ['account_hash' => hash('sha256', $email)]);
            return response()->json(['message' => 'E-mail ou senha incorretos.'], 401);
        }

        if ($user->isAdmin() && !RanchoSecurity::isLocalDevelopment($request)) {
            if (!$user->totp_secret) {
                return response()->json(['message' => 'Configure a verificação em duas etapas pelo acesso da equipe antes de usar o modo offline.'], 403);
            }
            if (!isset($data['code']) || !$totp->verify($user, $data['code'])) {
                if (isset($data['code'])) {
                    RateLimiter::hit($key, 900);
                }
                return response()->json(['code' => 'totp_required', 'message' => 'Informe um código novo do autenticador.'], 403);
            }
        }

        RateLimiter::clear($key);
        $token = $user->createToken(OfflineDevice::name($request, $data['device_reference'] ?? null), ['offline:chamados'], now()->addDays(7));
        Log::channel('rancho_audit')->info('device_login_ok', ['user' => $user->id, 'token_id' => $token->accessToken->id]);

        return response()->json($this->sessionData($user, $token->accessToken, $license) + ['token' => $token->plainTextToken]);
    }

    public function prepareFromWeb(Request $request, RanchoLicense $license): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->active, 403);
        abort_unless(!$user->isAdmin() || RanchoSecurity::isLocalDevelopment($request)
            || $request->session()->get('rancho.verified'), 403);

        $reference = $request->validate(['device_reference' => ['nullable', 'regex:/\A[A-F0-9]{8}\z/']])['device_reference'] ?? null;
        $plainText = self::webToken($request);
        $token = is_string($plainText) ? PersonalAccessToken::findToken($plainText) : null;
        if (!$token || $token->tokenable_type !== $user->getMorphClass()
            || (int) $token->tokenable_id !== (int) $user->id
            || !$token->can('offline:chamados') || !$token->expires_at?->isFuture()) {
            $issued = $user->createToken(OfflineDevice::name($request, $reference), ['offline:chamados'], now()->addDays(7));
            $token = $issued->accessToken;
            $plainText = $issued->plainTextToken;
            $request->session()->put('rancho.offline_token', Crypt::encryptString($plainText));
            Log::channel('rancho_audit')->info('device_login_ok', ['user' => $user->id, 'token_id' => $token->id]);
        } elseif ($reference && !str_ends_with($token->name, ' · '.$reference)) {
            $token->forceFill(['name' => OfflineDevice::name($request, $reference)])->save();
        }

        return response()->json($this->sessionData($user, $token, $license) + ['token' => $plainText]);
    }

    public static function revokeWebToken(Request $request): void
    {
        $plainText = self::webToken($request);
        $request->session()->forget('rancho.offline_token');
        $token = is_string($plainText) ? PersonalAccessToken::findToken($plainText) : null;
        if ($token && $token->tokenable_type === $request->user()->getMorphClass()
            && (int) $token->tokenable_id === (int) $request->user()->id) {
            $token->delete();
        }
    }

    private static function webToken(Request $request): ?string
    {
        $encrypted = $request->session()->get('rancho.offline_token');
        try {
            return is_string($encrypted) ? Crypt::decryptString($encrypted) : null;
        } catch (DecryptException) {
            return null;
        }
    }

    public function session(Request $request, RanchoLicense $license): JsonResponse
    {
        return response()->json($this->sessionData($request->user(), $request->user()->currentAccessToken(), $license));
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken && $token->can('offline:chamados'), 403);
        $token->delete();

        return response()->json(['message' => 'Desconectado com sucesso.']);
    }

    private function sessionData(User $user, PersonalAccessToken $token, RanchoLicense $license): array
    {
        $now = now();

        $tickets = Ticket::visibleTo($user)->where('assignee_id', $user->id)
            ->with(['assignee:id,name', 'events' => fn ($query) => $query->limit(20)])
            ->latest('updated_at')->limit(40)->get()->map(fn (Ticket $ticket) => [
                'id' => $ticket->id, 'title' => $ticket->title, 'status' => Ticket::statuses()[$ticket->status],
                'priority' => Ticket::PRIORITIES[$ticket->priority], 'assignee' => $ticket->assignee?->name,
                'updated' => $ticket->updated_at->format('d/m/Y H:i'),
                'can_note' => $user->allows('tickets.edit') && !$ticket->triage_required && in_array($ticket->status, ['aguardando', 'andamento'], true),
                'history' => $ticket->events->map(fn ($event) => [
                    'action' => $event->action, 'note' => $event->note, 'date' => $event->created_at->format('d/m/Y H:i'),
                ])->values(),
            ])->values();
        $knowledge = KnowledgeArticle::where('published', true)->latest('updated_at')->limit(30)
            ->get(['id', 'title', 'kind', 'body'])->map(fn ($article) => [
                'id' => $article->id, 'title' => $article->title, 'kind' => $article->kind, 'body' => mb_substr($article->body, 0, 12000),
            ]);
        return [
            'operations' => ['tickets' => $tickets, 'knowledge' => $knowledge],
            'access' => ['intake' => $user->role === 'recepcao', 'create' => $user->allows('tickets.create')],
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'server_time' => $now->timestamp,
            'offline_until' => min($now->copy()->addHours(72)->timestamp, $token->expires_at->timestamp),
            'licenca' => $license->status(),
            'catalogs' => [
                'locations' => HotelLocation::query()->orderBy('name')->get(['id', 'name', 'area']),
                'types' => RequestType::query()->orderBy('name')->get(['id', 'name']),
                'areas' => Ticket::AREAS,
                'categories' => Ticket::categories(),
                'priorities' => Ticket::PRIORITIES,
            ],
        ];
    }
}
