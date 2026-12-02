<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    public const ROLES = ['gestor' => 'Administrador', 'recepcao' => 'Recepção', 'tecnico' => 'Executor', 'chefe' => 'Chefe de setor'];

    protected $fillable = ['name', 'email', 'password', 'role', 'phone', 'sector_id'];
    protected $hidden = ['password', 'remember_token', 'totp_secret', 'totp_step'];
    protected $casts = ['password' => 'hashed', 'permission_overrides' => 'array', 'active' => 'boolean', 'phone' => 'encrypted', 'totp_secret' => 'encrypted'];

    public const PERMISSIONS = [
        'tickets.create' => 'Criar chamados', 'tickets.edit' => 'Editar e registrar andamentos',
        'tickets.delete' => 'Arquivar chamados', 'tickets.close' => 'Encerrar chamados',
        'tickets.reopen' => 'Reabrir chamados', 'tickets.all' => 'Consultar todos os chamados',
        'tickets.priority' => 'Definir prioridade', 'tickets.assign' => 'Atribuir responsáveis',
        'tickets.deadline' => 'Alterar prazos', 'tickets.status' => 'Alterar status',
        'reports.read' => 'Visualizar relatórios', 'reports.export' => 'Exportar relatórios',
        'reports.dashboard' => 'Acessar dashboards', 'users.create' => 'Criar usuários',
        'users.edit' => 'Editar usuários', 'users.disable' => 'Desativar usuários',
        'users.roles' => 'Gerenciar perfis individuais', 'settings.categories' => 'Gerenciar categorias e tipos',
        'settings.status' => 'Gerenciar estados de atendimento', 'settings.sla' => 'Gerenciar SLA',
        'settings.notifications' => 'Gerenciar notificações', 'knowledge.manage' => 'Gerenciar procedimentos',
    ];

    public function allows(string $permission): bool
    {
        if (!$this->active || !array_key_exists($permission, self::PERMISSIONS)) {
            return false;
        }
        $overrides = $this->permission_overrides ?? [];
        if (array_key_exists($permission, $overrides)) {
            return (bool) $overrides[$permission];
        }
        if ($this->isAdmin()) {
            return true;
        }
        $base = ['tickets.create', 'tickets.edit'];
        $management = ['tickets.close', 'tickets.reopen', 'tickets.priority', 'tickets.assign',
            'tickets.deadline', 'tickets.status', 'reports.read', 'reports.export'];
        return in_array($permission, $this->role === 'chefe' ? [...$base, ...$management] : $base, true);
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
        return !$ticket->triage_required && $this->allows('tickets.edit') && $this->managesSector($ticket);
    }
}
