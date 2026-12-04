<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class AccessProfile extends Model
{
    protected $fillable = ['code', 'name', 'base_role', 'permissions'];
    protected $casts = ['permissions' => 'array'];

    public static function catalog(): Collection
    {
        return once(fn () => self::query()->orderBy('name')->get()->keyBy('code'));
    }

    public function allowed(): array
    {
        $permissions = array_values(array_intersect(array_keys(User::PERMISSIONS), $this->permissions ?? []));

        // A conta Master não depende deste perfil, e a administração de perfis
        // permanece no perfil administrativo para evitar bloqueio acidental.
        return $this->code === 'gestor'
            ? array_values(array_unique([...$permissions, 'users.roles']))
            : array_values(array_diff($permissions, ['users.roles']));
    }
}
