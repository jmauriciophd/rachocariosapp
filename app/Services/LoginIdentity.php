<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;

final class LoginIdentity
{
    public const MASTER = 'master';

    public static function phone(string $input): ?string
    {
        $input = trim($input);
        if (!preg_match('/\A\+?[0-9(). -]+\z/', $input)) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', $input);
        if (str_starts_with($digits, '55') && in_array(strlen($digits), [12, 13], true)) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($input, '+')) {
            return null;
        }
        return in_array(strlen($digits), [8, 9, 10, 11], true) ? $digits : null;
    }

    public static function phoneKey(string $digits): string
    {
        // The phone remains encrypted; this keyed index allows exact lookup without storing digits in clear text.
        return hash_hmac('sha256', "rancho.phone.login:".$digits, app('encrypter')->getKey());
    }

    public static function phoneRules(): array
    {
        return ['bail', 'required', 'string', 'max:25', function ($attribute, $value, $fail) {
            if (self::phone($value) === null) {
                $fail('Informe um celular válido, com ou sem DDD.');
            }
        }];
    }

    public static function ensurePhoneAvailable(string $key, ?int $exceptId = null): void
    {
        if (User::query()->where('phone_login_key', $key)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))->exists()) {
            throw ValidationException::withMessages(['phone' => 'Esse celular já está cadastrado.']);
        }
    }

    public static function nickname(string $name): string
    {
        $base = substr(Str::slug($name, '.'), 0, 64);
        if ($base === self::MASTER || !preg_match('/[a-z]/', $base) || !preg_match('/\A[a-z0-9]/', $base)) {
            $base = 'usuario'.($base ? '.'.$base : '');
        }

        return $base;
    }

    public static function initialNickname(User $user): string
    {
        $base = self::nickname($user->name);
        $nickname = $base;
        $suffix = 0;
        while (User::query()->where('nickname', $nickname)->exists()) {
            $nickname = $base.'.'.$user->id.($suffix ? '.'.$suffix : '');
            $suffix++;
        }
        return $nickname;
    }

    public static function addNickname(User $user): void
    {
        if (!$user->isMasterAccount()) {
            $user->forceFill(['nickname' => self::initialNickname($user)])->save();
        }
    }

    public static function resolve(string $input): array
    {
        $input = strtolower(trim($input));
        if ($input === self::MASTER) {
            $masterEmail = User::masterEmail();
            return [$masterEmail === '' ? null : User::query()->whereRaw('LOWER(TRIM(email)) = ?', [$masterEmail])->first(), self::MASTER];
        }
        if ($phone = self::phone($input)) {
            $key = self::phoneKey($phone);
            return [User::query()->employees()->where('phone_login_key', $key)->first(), 'phone:'.$key];
        }
        $user = preg_match('/\A[a-z0-9][a-z0-9.-]{0,95}\z/', $input)
            ? User::query()->employees()->where('nickname', $input)->first() : null;
        return [$user, 'login:'.$input];
    }

    public static function attemptKey(?User $user, string $resolved, string $ip): string
    {
        return 'hotel-login:'.hash('sha256', ($user ? 'id:'.$user->id : $resolved).'|'.$ip);
    }

    public static function verify(?User $user, string $password): bool
    {
        return (new Timebox)->call(
            fn () => $user !== null && $user->active && Hash::check($password, $user->password),
            250000,
        );
    }

    public static function passwordRules(bool $admin): array
    {
        return $admin
            ? ['bail', 'required', 'string', 'min:12', 'max:72', function ($attribute, $value, $fail) {
                if (strlen($value) > 72) {
                    $fail('A senha deve ter até 72 bytes.');
                }
            }]
            : ['bail', 'required', 'string', 'size:6', 'regex:/\A(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{6}\z/'];
    }
}
