<?php

use App\Models\User;
use App\Services\LoginIdentity;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('hotel:corrigir-telefones {--id=* : Limita o reparo aos IDs informados} {--aplicar : Grava os reparos identificados}', function () {
    $apply = $this->option('aplicar');
    $ids = $this->option('id');
    foreach ($ids as $id) {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->error('Informe IDs de usuários válidos, por exemplo --id=42 --id=43.');
            return 1;
        }
    }
    $selected = array_fill_keys(array_map('intval', $ids), true);
    $review = [];
    $candidates = [];
    $owners = [];

    foreach (User::query()->select('id', 'email', 'phone', 'phone_login_key')->lazyById() as $user) {
        $raw = $user->getRawOriginal('phone');
        $storedKey = $user->phone_login_key;
        if ($storedKey !== null) {
            $owners[$storedKey][$user->id] = true;
        }
        if ($raw === null) {
            continue;
        }

        $plain = strlen($raw) <= 25 ? LoginIdentity::phone($raw) : null;
        $decoded = $user->readablePhone();
        $digits = $plain ?? ($decoded === null ? null : LoginIdentity::phone($decoded));
        $inScope = !$user->isMasterAccount() && ($selected === [] || isset($selected[$user->id]));
        if ($digits === null) {
            if ($decoded === null && $inScope) {
                $review[$user->id] = 'valor não reconhecido; preservado';
            }
            continue;
        }

        $key = LoginIdentity::phoneKey($digits);
        $owners[$key][$user->id] = true;

        if ($plain !== null && $decoded === null && $inScope) {
            $candidates[$user->id] = [$raw, $storedKey, $key];
        }
    }

    $ready = 0;
    $updated = 0;
    foreach ($candidates as $id => [$raw, $storedKey, $key]) {
        if (($storedKey !== null && !hash_equals($storedKey, $key)) || count($owners[$key]) > 1) {
            $review[$id] = 'número repetido ou índice de login divergente; preservado';
            continue;
        }
        $ready++;
        if (!$apply) {
            continue;
        }

        try {
            $saved = DB::transaction(function () use ($id, $raw, $storedKey, $key) {
                $user = User::query()->employees()->lockForUpdate()->find($id);
                if (!$user || $user->getRawOriginal('phone') !== $raw || $user->phone_login_key !== $storedKey
                    || User::query()->where('phone_login_key', $key)->whereKeyNot($id)->exists()) {
                    return false;
                }
                // The cast encrypts the original display value using this installation's key.
                $encrypted = (new User(['phone' => $raw]))->getAttributes()['phone'];
                return DB::table('users')->where('id', $id)->update([
                    'phone' => $encrypted,
                    'phone_login_key' => $key,
                    'updated_at' => now(),
                ]) === 1;
            });
        } catch (UniqueConstraintViolationException) {
            $saved = false;
        }
        if ($saved) {
            $updated++;
        } else {
            $review[$id] = 'registro ou índice alterado durante o reparo; preservado';
        }
    }

    foreach ($review as $id => $reason) {
        $this->warn("Usuário #$id: $reason.");
    }
    $this->info("Reparáveis: $ready | Corrigidos: $updated | Revisão manual: ".count($review));
    if (!$apply) {
        $this->info('Simulação: nenhum dado alterado. Após backup, execute com --aplicar.');
    }
    return $review ? 1 : 0;
})->purpose('Corrige celulares gravados sem criptografia por importação SQL');
