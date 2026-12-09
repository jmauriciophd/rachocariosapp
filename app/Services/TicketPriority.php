<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;

final class TicketPriority
{
    public static function canSet(User $user): bool
    {
        return in_array($user->role, ['gestor', 'chefe'], true) && $user->allows('tickets.priority');
    }

    public static function canManage(User $user, Ticket $ticket): bool
    {
        return self::canSet($user) && $user->managesSector($ticket);
    }

    public static function canManageDetail(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() && self::canManage($user, $ticket);
    }

    public static function canManageDeadline(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() && $user->allows('tickets.deadline') && $user->managesSector($ticket);
    }

    public static function isHigh(string $priority): bool
    {
        return in_array($priority, ['alta', 'critica'], true);
    }

    public static function elevated(string $priority): string
    {
        return self::isHigh($priority) ? $priority : 'alta';
    }

    public static function state(Ticket $ticket): array
    {
        return ['important' => (bool) $ticket->important, 'priority' => $ticket->priority];
    }

    public static function record(User $actor, Ticket $ticket, array $before): void
    {
        $after = self::state($ticket);
        $event = $ticket->events()->create([
            'user_id' => $actor->id,
            'action' => $after['important'] ? 'Marcado como prioridade' : 'Marcação de prioridade removida',
            'note' => sprintf('Nível: %s → %s. Marcação: %s → %s.',
                Ticket::PRIORITIES[$before['priority']], Ticket::PRIORITIES[$after['priority']],
                $before['important'] ? 'sim' : 'não', $after['important'] ? 'sim' : 'não'),
        ]);
        Operations::audit($actor, 'ticket.importance', $ticket->id, ['before' => $before, 'after' => $after, 'event' => $event->id]);
    }
}
