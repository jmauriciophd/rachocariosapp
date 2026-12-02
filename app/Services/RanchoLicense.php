<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RanchoLicense
{
    private const TZ = 'America/Sao_Paulo';
    private ?array $snapshot = null;

    public function active(): bool
    {
        return $this->status()['status'] === 'ativo';
    }

    public function status(): array
    {
        if ($this->snapshot !== null) {
            return $this->snapshot;
        }

        $record = DB::table('licencas')->find(1);
        $code = $record?->codigo === null
            ? (string) config('rancho-license.code')
            : ($record->ativa ? (string) $record->codigo : '');
        $key = $this->publicKey();
        $claims = $this->verify($code, $key);
        $now = CarbonImmutable::now(self::TZ);
        $expires = $claims ? CarbonImmutable::createFromTimestamp($claims['expires_at'], self::TZ) : null;
        $endDay = $expires?->subSecond();
        $active = $expires && $now->lt($expires);
        $days = $endDay ? (int) $now->startOfDay()->diffInDays($endDay->startOfDay(), false) : null;

        return $this->snapshot = [
            'status' => $active ? 'ativo' : 'bloqueado',
            'mensagem' => $active ? null : ($expires
                ? 'A licença expirou. Entre em contato com o fornecedor para renovar.'
                : 'O sistema está sem licença ativa. Entre em contato com o fornecedor.'),
            'expira_em' => $endDay?->toDateString(),
            'dias_restantes' => $days,
            'mostrar_aviso' => $active && $days > 0 && $days <= 30 && $now->isMonday(),
            'code' => $active ? $code : null,
            'public_key' => $active ? $key : null,
            'installation' => (string) config('rancho-license.installation'),
        ];
    }

    public function activate(string $code, bool $replaceForDevelopment = false): void
    {
        $code = trim($code);
        $key = $this->publicKey();
        $claims = $this->verify($code, $key);
        $now = CarbonImmutable::now(self::TZ);
        if (!$claims || $claims['expires_at'] <= $now->timestamp) {
            throw ValidationException::withMessages(['codigo_licenca' => 'Código inválido para esta instalação ou já vencido.']);
        }

        DB::transaction(function () use ($claims, $code, $key, $now, $replaceForDevelopment) {
            $current = DB::table('licencas')->where('id', 1)->lockForUpdate()->first();
            $previous = $this->verify((string) ($current->codigo ?? config('rancho-license.code')), $key);
            if ($current->codigo === $code && $current->ativa) {
                return;
            }
            if (!($replaceForDevelopment && app()->environment('local')) && $previous && $claims['expires_at'] <= $previous['expires_at']
                && !($current->codigo === null && $claims === $previous)) {
                throw ValidationException::withMessages(['codigo_licenca' => 'O novo código deve ampliar a validade da licença.']);
            }

            DB::table('licencas')->where('id', 1)->update([
                'codigo' => $code,
                'data_ativacao' => $now->toDateString(),
                'data_expiracao' => CarbonImmutable::createFromTimestamp($claims['expires_at'], self::TZ)->subSecond()->toDateString(),
                'ativa' => true,
                'created_at' => $current->created_at ?? $now,
                'updated_at' => $now,
            ]);
        });
        $this->snapshot = null;
    }

    private function publicKey(): string
    {
        $path = (string) config('rancho-license.public_key');
        return is_file($path) ? (string) @file_get_contents($path) : '';
    }

    private function verify(string $code, string $key): ?array
    {
        if ($key === '' || !function_exists('openssl_verify') || strlen($code) > 8192
            || !preg_match('/\A((?:[a-f0-9]{2})+)\.((?:[a-f0-9]{2})+)\z/', $code, $parts)) {
            return null;
        }

        $payload = hex2bin($parts[1]);
        if (@openssl_verify($payload, hex2bin($parts[2]), $key, OPENSSL_ALGO_SHA256) !== 1) {
            return null;
        }

        $claims = json_decode($payload, true);
        $installation = (string) config('rancho-license.installation');
        if (($claims['version'] ?? null) !== 1 || $installation === ''
            || ($claims['installation'] ?? null) !== $installation
            || !is_int($claims['expires_at'] ?? null)) {
            return null;
        }

        return $claims;
    }
}
