<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

final class Operations
{
    public static function rules(string $name): array
    {
        return Cache::remember('rancho.operations.rules.'.$name, 300,
            fn () => json_decode(DB::table('operations_rules')->where('name', $name)->value('settings') ?? '[]', true, 8, JSON_THROW_ON_ERROR));
    }

    public static function saveRules(string $name, array $settings): void
    {
        DB::table('operations_rules')->upsert(
            ['name' => $name, 'settings' => json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)],
            ['name'], ['settings']
        );
        Cache::forget('rancho.operations.rules.'.$name);
    }

    public static function audit(User $actor, string $action, ?int $subject, array $changes = []): void
    {
        DB::table('operations_audit')->insert([
            'user_id' => $actor->id, 'action' => $action, 'subject_id' => $subject,
            'changes' => json_encode($changes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'created_at' => now(),
        ]);
    }

    public static function notify(Ticket $ticket, array $users, string $message): void
    {
        foreach (array_unique($users) as $id) {
            DB::table('operational_notifications')->insert([
                'user_id' => $id, 'ticket_id' => $ticket->id, 'message' => $message,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public static function notifyTriage(Ticket $ticket): void
    {
        $recipients = User::query()->employees()->where('active', true)->where(function ($query) use ($ticket) {
            $query->where(fn ($scope) => $scope->where('role', 'chefe')->where('sector_id', $ticket->sector_id))
                ->orWhere(fn ($scope) => $scope->where('role', 'gestor')
                    ->where(fn ($sector) => $sector->whereNull('sector_id')->orWhere('sector_id', $ticket->sector_id)));
        })->get()->filter(fn (User $user) => $user->allows('tickets.assign'));
        self::notify($ticket, $recipients->modelKeys(), 'Novo chamado para triagem');
    }
}
