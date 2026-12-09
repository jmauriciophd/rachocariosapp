<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketPriority;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class TicketPriorityController
{
    public function __invoke(Request $request, Ticket $ticket)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() && TicketPriority::canSet($user), 403);
        $details = route('tickets.show', $request->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]);
        $data = $request->validate(['important' => ['required', 'boolean']]);

        $changed = DB::transaction(function () use ($ticket, $user, $data) {
            $current = Ticket::query()->visibleTo($user)->lockForUpdate()->findOrFail($ticket->id);
            abort_unless(TicketPriority::canManageDetail($user, $current), 403);
            abort_if($current->status === 'concluida', 409, 'O chamado já foi encerrado.');
            abort_if($current->origin === 'hospede' && !$data['important'], 422,
                'A prioridade automática de chamados de hóspedes não pode ser removida.');

            $before = TicketPriority::state($current);
            $current->important = (bool) $data['important'];
            if ($current->important) {
                $current->priority = TicketPriority::elevated($current->priority);
            }
            if (!$current->isDirty(['important', 'priority'])) {
                return false;
            }
            $current->save();
            TicketPriority::record($user, $current, $before);
            return true;
        });

        if ($request->expectsJson()) {
            return response()->json(['id' => $ticket->id, 'changed' => $changed]);
        }
        return redirect($details)->with('success', $changed ? 'Marcação de prioridade atualizada.' : 'A marcação de prioridade já estava atualizada.');
    }
}
