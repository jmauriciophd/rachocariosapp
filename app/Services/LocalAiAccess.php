<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

final class LocalAiAccess
{
    public function model(): string
    {
        $model = trim((string) config('hotel.ollama_model'));

        return preg_match('/\A[a-zA-Z0-9_.:\/-]{1,100}\z/', $model) && !str_contains(strtolower($model), 'cloud')
            ? $model : '';
    }

    public function canManage(?User $user): bool
    {
        $email = trim((string) config('hotel.master_email'));
        $hash = (string) config('hotel.master_password_hash');

        return $user && $user->active && $user->isAdmin() && $email !== ''
            && password_get_info($hash)['algo'] !== null
            && hash_equals(strtolower($email), strtolower((string) $user->email));
    }

    public function verifyMasterPassword(string $password): bool
    {
        return password_verify($password, (string) config('hotel.master_password_hash'));
    }

    public function enabled(): bool
    {
        return $this->model() !== '' && @file_get_contents($this->path(), false, null, 0, 3) === "1\n";
    }

    public function setEnabled(bool $enabled): void
    {
        $path = $this->path();
        if (!$enabled) {
            if (is_file($path) && !@unlink($path) && is_file($path)) {
                throw new RuntimeException('Não foi possível desativar a IA local.');
            }
            return;
        }

        $dir = dirname($path);
        if ((!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) || $this->model() === '') {
            throw new RuntimeException('IA local sem configuração válida.');
        }

        $temp = @tempnam($dir, '.ia-');
        if ($temp === false) {
            throw new RuntimeException('Não foi possível gravar a configuração da IA local.');
        }

        try {
            if (realpath(dirname($temp)) !== realpath($dir) || @file_put_contents($temp, "1\n") !== 2 || !@rename($temp, $path)) {
                throw new RuntimeException('Não foi possível gravar a configuração da IA local.');
            }
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
    }

    private function path(): string
    {
        return storage_path('app/rancho-control/local-ai.enabled');
    }
}
