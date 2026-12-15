<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    public const ROLES = ['gestor' => 'Administrador', 'recepcao' => 'Recepção', 'tecnico' => 'Executor', 'chefe' => 'Chefe de setor'];

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'sector_id', 'access_profile_key'];
    protected $hidden = ['password', 'remember_token', 'totp_secret', 'totp_step', 'phone_login_key'];
    protected $casts = ['password' => 'hashed', 'permission_overrides' => 'array', 'active' => 'boolean', 'phone' => 'encrypted', 'totp_secret' => 'encrypted'];

    public const PERMISSIONS = [
        'tickets.create' => 'Criar chamados', 'tickets.edit' => 'Editar e registrar andamentos',
        'tickets.delete' => 'Arquivar chamados', 'tickets.close' => 'Encerrar chamados',
        'tickets.reopen' => 'Reabrir chamados', 'tickets.all' => 'Consultar todos os chamados',
        'tickets.priority' => 'Definir prioridade', 'tickets.assign' => 'Atribuir responsáveis',
        'tickets.deadline' => 'Alterar prazos', 'tickets.status' => 'Alterar status',
        'reports.read' => 'Visualizar relatórios', 'reports.export' => 'Exportar relatórios',
        'reports.dashboard' => 'Acessar dashboards', 'backup.manage' => 'Gerenciar backup e restauração', 'users.create' => 'Criar usuários',
        'users.edit' => 'Editar usuários', 'users.disable' => 'Desativar usuários',
        'users.roles' => 'Gerenciar perfis individuais', 'settings.categories' => 'Gerenciar categorias e tipos',
        'settings.status' => 'Gerenciar estados de atendimento', 'settings.sla' => 'Gerenciar SLA',
        'settings.notifications' => 'Gerenciar notificações', 'knowledge.manage' => 'Gerenciar procedimentos',
    ];

    public function readablePhone(): ?string
    {
        try {
            return $this->phone;
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            return null;
        }
    }

    public static function masterEmail(): string
    {
        return mb_strtolower(trim((string) config('hotel.master_email')));
    }

    public function isMasterAccount(): bool
    {
        $email = self::masterEmail();

        return $email !== '' && hash_equals($email, mb_strtolower(trim((string) $this->email)));
    }

    public function scopeEmployees(Builder $query): Builder
    {
        $email = self::masterEmail();

        return $email === '' ? $query : $query->whereRaw('LOWER(TRIM(email)) <> ?', [$email]);
    }

    public static function defaultPermissions(string $role): array
    {
        if ($role === 'gestor') {
            return array_values(array_diff(array_keys(self::PERMISSIONS), ['backup.manage']));
        }
        $base = ['tickets.create', 'tickets.edit'];
        $management = ['tickets.close', 'tickets.reopen', 'tickets.priority', 'tickets.assign',
            'tickets.deadline', 'tickets.status', 'reports.read', 'reports.export'];

        return $role === 'chefe' ? [...$base, ...$management] : $base;
    }

    public function profileKey(): string
    {
        return $this->access_profile_key ?? $this->role;
    }

    public function profileName(): string
    {
        return AccessProfile::catalog()->get($this->profileKey())?->name ?? self::ROLES[$this->role] ?? $this->role;
    }

    public function profilePermissions(): array
    {
        return AccessProfile::catalog()->get($this->profileKey())?->allowed()
            ?? ($this->access_profile_key === null ? self::defaultPermissions($this->role) : []);
    }

    public function allows(string $permission): bool
    {
        if (!$this->active || !array_key_exists($permission, self::PERMISSIONS)) {
            return false;
        }
        if ($this->isAdmin() && $this->isMasterAccount()) {
            return true;
        }
        $overrides = $this->permission_overrides ?? [];
        if (array_key_exists($permission, $overrides)) {
            return (bool) $overrides[$permission];
        }

        return in_array($permission, $this->profilePermissions(), true);
    }

    public function canEditEmployee(User $employee): bool
    {
        return $this->allows('users.edit') && !$employee->isMasterAccount()
            && (!$employee->isAdmin() || $this->is($employee))
            && ($this->isAdmin() || ($this->sector_id !== null && (int) $this->sector_id === (int) $employee->sector_id));
    }

    public function canChangeEmployeeProfile(User $employee): bool
    {
        return $this->canEditEmployee($employee) && $this->isAdmin() && $this->allows('users.roles')
            && !$employee->isAdmin() && !$this->is($employee);
    }

    public function canDisableEmployee(User $employee): bool
    {
        return $this->allows('users.disable') && !$employee->isMasterAccount() && !$employee->isAdmin()
            && !$this->is($employee);
    }

    public function webCredentialStamp(): string
    {
        return hash_hmac('sha256', 'rancho.web-password:'.$this->getAuthPassword(), app('encrypter')->getKey());
    }

    public function canAccessRegistry(): bool
    {
        return $this->isAdmin() || $this->allows('users.create') || $this->allows('users.edit') ||
            $this->allows('users.disable') || $this->allows('settings.notifications') || $this->allows('settings.categories');
    }

    public function managesSector(Ticket $ticket): bool
    {
        return $this->allows('tickets.all') ||
            ($this->role === 'chefe' && $this->sector_id !== null && (int) $this->sector_id === (int) $ticket->sector_id);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'gestor';
    }

    public function canClaim(Ticket $ticket): bool
    {
        return !$this->isMasterAccount() && !$ticket->triage_required && $this->allows('tickets.edit') && $this->managesSector($ticket);
    }
}
