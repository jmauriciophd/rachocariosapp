<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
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
        $particles = ['da', 'das', 'de', 'do', 'dos', 'e'];
        preg_match_all("/[a-z]+(?:['-][a-z]+)*/", strtolower(Str::ascii($name)), $matches);
        $parts = array_map(static fn (string $part) => preg_replace('/[^a-z]/', '', $part), $matches[0]);
        $parts = array_values(array_diff($parts, $particles));
        $first = array_shift($parts) ?? '';

        if (self::acceptableNickname($first)) {
            foreach ($parts as $surname) {
                $candidate = $first.$surname[0];
                if (self::acceptableNickname($candidate)) {
                    return $candidate;
                }
            }
            return $first;
        }

        // For an unusable first name, prefer a real surname to inventing a word.
        foreach ($parts as $surname) {
            if (self::acceptableNickname($surname)) {
                return $surname;
            }
        }
        return 'usuario';
    }

    private static function acceptableNickname(string $candidate): bool
    {
        // Filter obvious unintended combinations without rejecting valid names by substring.
        return strlen($candidate) >= 2 && strlen($candidate) <= 24 && !in_array($candidate, [
            self::MASTER, 'admin', 'administrador', 'root', 'sistema', 'suporte',
            'anal', 'bosta', 'bunda', 'caralho', 'cu', 'fdp', 'foda', 'idiota',
            'merda', 'pau', 'porra', 'puta', 'puto', 'sexo', 'viado',
        ], true);
    }

    public static function availableNickname(string $name, callable $inUse): string
    {
        $base = self::nickname($name);
        $nickname = $base;
        for ($suffix = 2; $inUse($nickname); $suffix++) {
            $nickname = $base.$suffix;
        }
        return $nickname;
    }

    public static function addNickname(User $user): void
    {
        if ($user->isMasterAccount() || $user->nickname !== null) {
            return;
        }

        $rejected = [];
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $nickname = self::availableNickname($user->name, static fn (string $candidate) =>
                isset($rejected[$candidate]) || User::query()->where('nickname', $candidate)->exists());
            try {
                DB::transaction(fn () => $user->forceFill(['nickname' => $nickname])->save());
                return;
            } catch (UniqueConstraintViolationException $exception) {
                // The unique index settles simultaneous registrations, even if the earlier lookup missed one.
                $rejected[$nickname] = true;
                if ($attempt === 4) {
                    throw $exception;
                }
            }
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
