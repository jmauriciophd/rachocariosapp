<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use SoftDeletes;

    public const AREAS = ['suites' => 'Suítes', 'lazer' => 'Áreas de lazer', 'comum' => 'Áreas comuns'];
    public const CATEGORIES = ['hidraulica' => 'Hidráulica', 'eletrica' => 'Elétrica', 'climatizacao' => 'Climatização', 'mobiliario' => 'Mobiliário', 'outros' => 'Outros'];
    public const PRIORITIES = ['baixa' => 'Baixa', 'media' => 'Média', 'alta' => 'Alta', 'critica' => 'Crítica'];
    public const STATUSES = ['aguardando' => 'Aguardando', 'andamento' => 'Em andamento', 'resolvida' => 'Aguardando aprovação', 'concluida' => 'Concluído'];
    public const OCCUPANCY = ['ocupado' => 'Ocupado', 'livre' => 'Desocupado', 'na' => 'Não se aplica'];

    protected $fillable = ['area', 'location', 'category', 'title', 'description', 'priority', 'occupancy', 'important', 'due_at'];
    protected $casts = [
        'additional_photo_paths' => 'array', 'triage_required' => 'boolean', 'guest_name' => 'encrypted', 'important' => 'boolean', 'due_at' => 'datetime', 'claimed_at' => 'datetime', 'completed_at' => 'datetime',
        'started_at' => 'datetime', 'resolved_at' => 'datetime', 'approved_at' => 'datetime',
    ];

    public static function categories(): array
    {
        return array_replace(self::CATEGORIES, \App\Services\Operations::rules('categories'));
    }

    public static function statuses(): array
    {
        return array_replace(self::STATUSES, \App\Services\Operations::rules('status'));
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->allows('tickets.all')) {
            return $query;
        }
        return $query->where(function (Builder $scope) use ($user) {
            $scope->where('assignee_id', $user->id);
            if ($user->role === 'recepcao') {
                $scope->orWhere('user_id', $user->id);
            }
            if ($user->role === 'chefe' && $user->sector_id !== null) {
                $scope->orWhere('sector_id', $user->sector_id);
            }
        });
    }

    public function scopeRequiringAttention(Builder $query): Builder
    {
        return $query->whereIn('status', ['aguardando', 'andamento'])
            ->where(fn (Builder $scope) => $scope->where('due_at', '<', now())
                ->orWhere('priority', 'critica')->orWhere('important', true));
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function requestType(): BelongsTo
    {
        return $this->belongsTo(RequestType::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class)->orderByDesc('id');
    }

    public function openingPhotoPaths(): array
    {
        return $this->photo_path ? [$this->photo_path, ...($this->additional_photo_paths ?? [])] : [];
    }

    public function overdue(): bool
    {
        return $this->status !== 'concluida' && $this->due_at?->isPast();
    }
}
