<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use RuntimeException;

final class LocalAiAccess
{
    public const MODES = [
        'off' => 'Desativada (sem complemento)',
        'trial' => 'Avaliação de 30 dias',
        'contracted' => 'Contratada (sem prazo de avaliação)',
    ];
    private const TZ = 'America/Sao_Paulo';

    public function model(): string
    {
        $model = trim((string) config('hotel.ollama_model'));

        return preg_match('/\A[a-zA-Z0-9_.:\/-]{1,100}\z/', $model) && !str_contains(strtolower($model), 'cloud')
            ? $model : '';
    }

    public function canManage(?User $user): bool
    {
        $hash = (string) config('hotel.master_password_hash');

        return $user && $user->active && $user->isAdmin() && $user->isMasterAccount()
            && password_get_info($hash)['algo'] !== null;
    }

    public function verifyMasterPassword(string $password): bool
    {
        return password_verify($password, (string) config('hotel.master_password_hash'));
    }

    public function enabled(): bool
    {
        return $this->status()['enabled'];
    }

    public function status(): array
    {
        $state = $this->read();
        $mode = $state['mode'];
        $now = CarbonImmutable::now(self::TZ);
        $start = $state['trial_start'] === null ? null : CarbonImmutable::createFromTimestamp($state['trial_start'], self::TZ);
        $end = $start?->addDays(30);
        $expired = $end !== null && $now->gte($end);
        $enabled = $state['problem'] === null && $mode !== 'off' && !($mode === 'trial' && $expired) && $this->model() !== '';

        return [
            'mode' => $mode,
            'enabled' => $enabled,
            'trial_exhausted' => $expired,
            'trial_started_at' => $start?->format('d/m/Y H:i'),
            'trial_expires_at' => $end?->format('d/m/Y H:i'),
            'trial_days_left' => $end ? max(0, (int) ceil(($end->timestamp - $now->timestamp) / 86400)) : null,
            'problem' => $state['problem'],
            'label' => match (true) {
                $state['problem'] === 'legacy' => 'Aguardando definição pelo Master',
                $state['problem'] === 'invalid' => 'Indisponível. Configuração precisa de revisão',
                $mode === 'trial' && $expired => 'Avaliação de IA encerrada',
                $mode !== 'off' && !$enabled => 'Indisponível. Modelo local não configurado',
                $mode === 'trial' => 'Em avaliação',
                $mode === 'contracted' => 'Complemento contratado',
                default => 'Desativada',
            },
        ];
    }

    public function setMode(string $mode): void
    {
        if (!isset(self::MODES[$mode])) {
            throw new RuntimeException('Selecione um modo de licença válido.');
        }
        if ($mode !== 'off' && $this->model() === '') {
            throw new RuntimeException('Configure um modelo local do Ollama antes de ativar.');
        }
        $path = $this->path();
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Não foi possível preparar o armazenamento da licença de IA.');
        }
        $lock = @fopen($path.'.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Não foi possível preparar a atualização da licença de IA.');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('Não foi possível bloquear a licença de IA para atualização.');
            }
            $state = $this->read();
            if ($state['problem'] === 'invalid') {
                throw new RuntimeException('A licença de IA precisa de revisão no servidor antes de ser alterada.');
            }
            $start = $state['trial_start'];
            if ($mode === 'trial') {
                $now = CarbonImmutable::now(self::TZ);
                if ($start !== null && $now->gte(CarbonImmutable::createFromTimestamp($start, self::TZ)->addDays(30))) {
                    throw new RuntimeException('A avaliação de 30 dias já terminou. Não é possível reiniciá-la.');
                }
                $start ??= $now->timestamp;
            }
            $this->write($path, [
                'version' => 1, 'installation' => $this->installation(),
                'mode' => $mode, 'trial_start' => $start,
            ]);
        } finally {
            fclose($lock);
        }
    }

    private function read(): array
    {
        $path = $this->path();
        clearstatcache(true, $path);
        $default = ['mode' => 'off', 'trial_start' => null, 'problem' => null];
        if (!file_exists($path)) {
            return $default;
        }
        $raw = @file_get_contents($path, false, null, 0, 2049);
        if ($raw === "1\n") {
            return array_replace($default, ['problem' => 'legacy']);
        }
        $state = is_string($raw) && strlen($raw) <= 2048 ? json_decode($raw, true) : null;
        if (!is_array($state) || ($state['version'] ?? null) !== 1
            || ($state['installation'] ?? null) !== $this->installation()
            || !is_string($state['mode'] ?? null) || !isset(self::MODES[$state['mode']])
            || !array_key_exists('trial_start', $state)
            || ($state['trial_start'] !== null && (!is_int($state['trial_start']) || $state['trial_start'] <= 0))
            || ($state['mode'] === 'trial' && $state['trial_start'] === null)) {
            return array_replace($default, ['problem' => 'invalid']);
        }

        return ['mode' => $state['mode'], 'trial_start' => $state['trial_start'], 'problem' => null];
    }

    private function write(string $path, array $data): void
    {
        $dir = dirname($path);
        $temp = @tempnam($dir, '.ia-');
        if ($temp === false) {
            throw new RuntimeException('Não foi possível gravar a licença de IA.');
        }

        try {
            $json = json_encode($data, JSON_THROW_ON_ERROR)."\n";
            if (realpath(dirname($temp)) !== realpath($dir)
                || @file_put_contents($temp, $json) !== strlen($json) || !@rename($temp, $path)) {
                throw new RuntimeException('Não foi possível gravar a licença de IA.');
            }
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
    }

    private function installation(): string
    {
        return (string) config('rancho-license.installation');
    }

    private function path(): string
    {
        return storage_path('app/rancho-control/local-ai.enabled');
    }
}
