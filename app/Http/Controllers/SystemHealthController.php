<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\LocalAiAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class SystemHealthController
{
    public function show(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $start = hrtime(true);
        $database = ['status' => 'Indisponível'];
        $notifications = ['status' => 'Dados indisponíveis'];
        $sync = ['status' => 'Dados indisponíveis'];
        try {
            DB::select('SELECT 1');
            $database = ['status' => 'Disponível', 'latency_ms' => $this->milliseconds($start)];
            $notifications = [
                'status' => config('hotel.ntfy_url') ? 'Configurado' : 'Sem configuração',
                'pending' => Ticket::query()->whereNull('alerted_at')->where('status', '!=', 'concluida')
                    ->whereHas('sector', fn ($query) => $query->whereNotNull('notification_topic'))->count(),
            ] + Cache::get('rancho.health.ntfy', []);
            $sync = [
                'status' => 'Consultada',
                'last_confirmed' => Ticket::query()->whereNotNull('user_id')->whereNotNull('submission_key')->max('created_at'),
            ];
        } catch (Throwable $exception) {
            // Mantenha o painel disponível para diagnosticar falhas de serviço.
        }

        $ollama = null;
        $access = app(LocalAiAccess::class);
        if ($access->enabled()) {
            $model = $access->model();
            $ollama = ['status' => 'Indisponível', 'model' => $model];
            try {
                $start = hrtime(true);
                $models = $this->ollama()->get('http://127.0.0.1:11434/api/tags')->throw()->json('models');
                if (is_array($models)) {
                    $ollama['status'] = !$model ? 'Conectado · sem modelo configurado' :
                        (in_array($model, array_column($models, 'name'), true) ? 'Conectado · modelo disponível' : 'Conectado · modelo não encontrado');
                    $ollama['latency_ms'] = $this->milliseconds($start);
                }
            } catch (Throwable $exception) {
                // O cliente recebe um estado, sem detalhes internos do servidor.
            }
            $ollama['last_test'] = Cache::get('rancho.health.ollama.'.hash('sha256', $model));
        }

        return response()->json([
            'checked_at' => now()->toIso8601String(),
            'database' => $database,
            'ollama' => $ollama,
            'notifications' => $notifications,
            'sync' => $sync,
        ]);
    }

    public function test(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $model = app(LocalAiAccess::class)->model();
        abort_unless(is_string($model) && $model !== '', 422, 'Configure o modelo do Ollama.');
        $start = hrtime(true);
        $ok = false;
        try {
            $response = $this->ollama()->timeout(40)->post('http://127.0.0.1:11434/api/chat', [
                'model' => $model,
                'stream' => false,
                'format' => 'json',
                'think' => false,
                'options' => ['num_predict' => 64, 'temperature' => 0],
                'messages' => [['role' => 'user', 'content' => 'Retorne apenas um objeto JSON com a chave ok e valor booleano true.']],
            ])->throw();
            $ok = (json_decode($response->json('message.content', ''), true)['ok'] ?? false) === true;
        } catch (Throwable $exception) {
            // Registra o resultado abaixo.
        }
        $result = ['ok' => $ok, 'latency_ms' => $this->milliseconds($start), 'at' => now()->toIso8601String()];
        Cache::forever('rancho.health.ollama.'.hash('sha256', $model), $result);

        return response()->json($result);
    }

    private function ollama()
    {
        return Http::connectTimeout(2)->timeout(3)->withoutRedirecting();
    }

    private function milliseconds(int|float $start): int
    {
        return (int) round((hrtime(true) - $start) / 1_000_000);
    }
}
