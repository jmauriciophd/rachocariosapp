@if(!$finished && \App\Services\TicketPriority::canManage($user, $ticket))
    <section class="surface p-3 mb-3" aria-labelledby="ticket-priority-heading">
        <h2 class="h5" id="ticket-priority-heading">Marcação de prioridade</h2>
        @if($ticket->origin === 'hospede')
            <p class="mb-0">Chamados de hóspedes são prioritários automaticamente.</p>
        @else
            <form method="post" action="{{ route('tickets.importance', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}">
                @csrf
                <input type="hidden" name="important" value="0">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="important" id="ticket-important" value="1" aria-describedby="ticket-priority-help" @checked($ticket->important)>
                    <label class="form-check-label" for="ticket-important">Marcar como prioridade</label>
                </div>
                <p class="small text-secondary mb-2" id="ticket-priority-help">A marcação eleva a prioridade para Alta ou mantém a Crítica. Desmarcar não reduz o nível atual.</p>
                <button type="submit" class="btn btn-outline-primary">Salvar marcação</button>
            </form>
        @endif
    </section>
@endif
