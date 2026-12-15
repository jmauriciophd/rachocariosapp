<div class="ticket-indicators" aria-label="Indicadores do chamado">
    @if($ticket->isImportant())
        <span class="tag tag-ticket-important">@include('icon', ['icon' => 'star']) Importante</span>
    @endif
    <span class="tag tag-{{ $ticket->priority }}">{{ \App\Models\Ticket::PRIORITIES[$ticket->priority] ?? 'Sem prioridade' }}</span>
    @if($ticket->isQueueOverdue())
        <span class="tag tag-ticket-late">@include('icon', ['icon' => 'clock']) Atrasado</span>
    @endif
    @if($ticket->assignee_id !== null)
        <span class="tag">@include('icon', ['icon' => 'person']) Atribuído</span>
    @endif
    @if($ticket->opened_with_ai)
        <span class="tag tag-ticket-source">@include('icon', ['icon' => 'robot']) Criado por IA</span>
    @endif
    @if($ticket->opened_offline)
        <span class="tag tag-ticket-source">@include('icon', ['icon' => 'smartphone']) Criado Offline</span>
    @endif
</div>
