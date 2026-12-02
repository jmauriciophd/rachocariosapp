<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

final class RanchoTotp
{
    public function __construct(private Google2FA $totp)
    {
    }

    public function verify(User $account, string $code, ?string $enrollment = null): bool
    {
        return DB::transaction(function () use ($account, $code, $enrollment) {
            $user = User::query()->lockForUpdate()->findOrFail($account->id);
            $secret = $user->totp_secret ?: $enrollment;
            if (!$secret) {
                return false;
            }

            $step = $this->totp->verifyKeyNewer($secret, $code, (int) $user->totp_step, 1);
            if ($step === false) {
                return false;
            }

            $user->totp_secret = $secret;
            $user->totp_step = $step;
            $user->save();

            return true;
        });
    }
}
