<?php

namespace App\Services;

use App\Models\AssistantSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class AssistantProvider
{
    public const PROVIDERS = [
        'manual' => 'Somente operações Rancho', 'ollama' => 'Ollama local',
        'openai' => 'OpenAI GPT', 'anthropic' => 'Claude', 'gemini' => 'Gemini',
    ];

    public function settings(): AssistantSetting
    {
        return AssistantSetting::find(1) ?? new AssistantSetting([
            'provider' => config('hotel.ollama_model') ? 'ollama' : 'manual',
            'model' => config('hotel.ollama_model') ?? '',
        ]);
    }

    public function available(?AssistantSetting $settings = null): bool
    {
        $settings ??= $this->settings();
        if ($settings->provider === 'manual' || !$settings->model) {
            return false;
        }
        return (bool) Cache::remember($this->cacheKey($settings), 45, function () use ($settings) {
            try {
                $client = Http::connectTimeout(1)->timeout(3)->withoutRedirecting()->acceptJson();
                $model = rawurlencode($settings->model);
                if ($settings->provider === 'ollama') {
                    $models = $client->get('http://127.0.0.1:11434/api/tags')->throw()->json('models', []);
                    return in_array($settings->model, array_column($models, 'name'), true);
                }
                if (!$settings->secret) {
                    return false;
                }
                return match ($settings->provider) {
                    'openai' => $client->withToken($settings->secret)->get('https://api.openai.com/v1/models/'.$model)->successful(),
                    'anthropic' => $client->withHeaders(['x-api-key' => $settings->secret, 'anthropic-version' => '2023-06-01'])
                        ->get('https://api.anthropic.com/v1/models/'.$model)->successful(),
                    'gemini' => $client->withHeaders(['x-goog-api-key' => $settings->secret])
                        ->get('https://generativelanguage.googleapis.com/v1beta/models/'.$model)->successful(),
                    default => false,
                };
            } catch (\Throwable) {
                return false;
            }
        });
    }

    public function answer(string $prompt, bool $structured = false): ?string
    {
        $settings = $this->settings();
        if ($settings->provider === 'manual' || !$settings->model) {
            return null;
        }
        $system = $structured
            ? 'Extraia um rascunho de chamado em português. Retorne apenas JSON com title, description, location, category e priority. Use null para dados desconhecidos. Não execute ações nem invente dados.'
            : 'Responda em português, de forma breve. Use o contexto fornecido quando existir. Indique quando faltar uma fonte. Nunca afirme ter consultado, registrado ou modificado dados do Rancho.';
        $messages = [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]];
        $client = Http::connectTimeout(3)->timeout(25)->withoutRedirecting()->acceptJson();
        $result = null;
        try {
            $result = match ($settings->provider) {
                'ollama' => $client->post('http://127.0.0.1:11434/api/chat', [
                    'model' => $settings->model, 'stream' => false, 'messages' => $messages,
                ] + ($structured ? ['format' => 'json'] : []))->throw()->json('message.content'),
                'openai' => $client->withToken((string) $settings->secret)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $settings->model, 'messages' => $messages, 'max_completion_tokens' => 750,
                ])->throw()->json('choices.0.message.content'),
                'anthropic' => $client->withHeaders(['x-api-key' => $settings->secret, 'anthropic-version' => '2023-06-01'])
                    ->post('https://api.anthropic.com/v1/messages', [
                        'model' => $settings->model, 'system' => $system, 'max_tokens' => 750,
                        'messages' => [$messages[1]],
                    ])->throw()->json('content.0.text'),
                'gemini' => $client->withHeaders(['x-goog-api-key' => $settings->secret])
                    ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($settings->model).':generateContent', [
                        'systemInstruction' => ['parts' => [['text' => $system]]],
                        'contents' => [['parts' => [['text' => $prompt]]]],
                    ])->throw()->json('candidates.0.content.parts.0.text'),
                default => null,
            };
        } catch (\Throwable) {
            // Repasse apenas a indisponibilidade para a interface.
        }
        $valid = is_string($result) && trim($result) !== '';
        Cache::put($this->cacheKey($settings), $valid, $valid ? 45 : 30);
        return $valid ? mb_substr(trim($result), 0, 6000) : null;
    }

    private function cacheKey(AssistantSetting $settings): string
    {
        return 'rancho.assistant.provider.'.hash('sha256', $settings->provider.'|'.$settings->model.'|'.$settings->updated_at);
    }
}
