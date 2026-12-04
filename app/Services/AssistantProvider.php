<?php

namespace App\Services;

use App\Models\AssistantSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class AssistantProvider
{
    public function __construct(private readonly LocalAiAccess $access)
    {
    }

    public function settings(): AssistantSetting
    {
        $model = $this->access->enabled() ? $this->access->model() : '';

        return new AssistantSetting(['provider' => $model !== '' ? 'ollama' : 'manual', 'model' => $model]);
    }

    public function available(): bool
    {
        $model = $this->settings()->model;
        if (!$model) {
            return false;
        }

        return (bool) Cache::remember($this->cacheKey($model), 45, function () use ($model) {
            try {
                $models = Http::connectTimeout(1)->timeout(3)->withoutRedirecting()->acceptJson()
                    ->get('http://127.0.0.1:11434/api/tags')->throw()->json('models', []);
                return in_array($model, array_column($models, 'name'), true);
            } catch (\Throwable) {
                return false;
            }
        });
    }

    public function answer(string $prompt, bool $structured = false): ?string
    {
        $model = $this->settings()->model;
        if (!$model) {
            return null;
        }
        $system = $structured
            ? 'Extraia um rascunho de chamado em português. Retorne apenas JSON com title, description, location, category e priority. Use null para dados desconhecidos. Não execute ações nem invente dados.'
            : 'Responda em português, de forma breve. Use o contexto fornecido quando existir. Indique quando faltar uma fonte. Nunca afirme ter consultado, registrado ou modificado dados do Rancho.';
        $result = null;
        try {
            $result = Http::connectTimeout(3)->timeout(60)->withoutRedirecting()->acceptJson()
                ->post('http://127.0.0.1:11434/api/chat', [
                    'model' => $model, 'stream' => false, 'think' => false,
                    'options' => ['num_predict' => 512, 'temperature' => 0],
                    'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]],
                ] + ($structured ? ['format' => 'json'] : []))->throw()->json('message.content');
        } catch (\Throwable) {
            // Repasse apenas a indisponibilidade para a interface.
        }
        $valid = is_string($result) && trim($result) !== '';
        Cache::put($this->cacheKey($model), $valid, $valid ? 45 : 30);

        return $valid ? mb_substr(trim($result), 0, 6000) : null;
    }

    private function cacheKey(string $model): string
    {
        return 'rancho.assistant.local.'.hash('sha256', $model);
    }
}
