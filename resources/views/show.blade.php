@extends(request()->boolean('modal') ? 'ticket-frame' : 'layout')
@section('title', 'Detalhes do chamado')
@section('content')
@php
    $user = auth()->user();
    $admin = $user->managesSector($ticket);
    $manager = $user->isAdmin() && $admin;
    $assigned = (int) $ticket->assignee_id === (int) $user->id;
    $finished = $ticket->status === 'concluida';
    $modal = request()->boolean('modal');
    $updateUrl = route('tickets.update', $modal ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]);
    $canEdit = !$finished && $manager && $user->allows('tickets.edit');
    $canDeadline = !$finished && \App\Services\TicketPriority::canManageDeadline($user, $ticket);
    $canPriority = !$finished && \App\Services\TicketPriority::canManageDetail($user, $ticket);
    $canAssign = !$finished && $admin && $user->allows('tickets.assign') && in_array($ticket->status, ['aguardando', 'andamento'], true);
    $canClose = !$finished && $admin && $user->allows('tickets.close');
    $canReturn = $ticket->status === 'resolvida' && $admin && $user->allows('tickets.status');
    $canAssume = $ticket->status === 'aguardando' && !$ticket->assignee_id && $user->canClaim($ticket);
@endphp
<link rel="stylesheet" href="{{ asset('assets/ticket-details.css') }}?v=1">
<div class="ticket-details">
    <header class="ticket-details-header surface">
        <h1><span>Detalhes do chamado</span> <strong>#{{ $ticket->id }}</strong></h1>
        <div class="ticket-details-badges" aria-label="Situação do chamado">
            <span class="tag">{{ \App\Models\Ticket::statuses()[$ticket->status] }}</span>
            <span class="tag tag-{{ $ticket->priority }}">{{ \App\Models\Ticket::PRIORITIES[$ticket->priority] }}</span>
            @if($ticket->isQueueOverdue())
                <span class="tag tag-ticket-late">@include('icon', ['icon' => 'clock']) Atrasado</span>
            @endif
            @if($ticket->isImportant())
                <span class="tag tag-ticket-important">@include('icon', ['icon' => 'star']) Importante</span>
            @endif
        </div>
        <div class="ticket-details-header-actions">
            @if($canAssume)
                <form method="post" action="{{ $updateUrl }}">@csrf
                    <button class="btn btn-sm btn-primary" name="action" value="assumir">Assumir chamado</button>
                </form>
            @endif
            <a class="btn btn-sm btn-outline-primary" href="{{ route('tickets.index') }}" @if($modal) data-ticket-frame-close target="_top" @endif aria-label="Fechar detalhes">Fechar</a>
        </div>
    </header>

    <section class="ticket-details-card surface" aria-label="Dados do chamado">
        <dl class="ticket-details-facts{{ $canEdit ? ' ticket-details-with-edit' : '' }}">
            <dt>Título</dt><dd class="fw-semibold">{{ $ticket->title }}</dd>
            <dt>Descrição</dt><dd class="notes">{{ filled($ticket->description) ? $ticket->description : 'Sem descrição' }}</dd>
            <dt>Solicitante</dt><dd>{{ $ticket->guest_name ?? $ticket->requester?->name ?? 'Não identificado' }} · {{ $ticket->origin === 'hospede' ? 'Hóspede' : 'Equipe' }}</dd>
            <dt>Local</dt><dd>{{ $ticket->location }}@if($ticket->occupancy === 'ocupado') <small class="ticket-details-occupancy">Suíte ocupada. Confirme a liberação com a recepção.</small>@endif</dd>
            <dt>Tipo e setor</dt><dd>{{ $ticket->requestType?->name ?? (\App\Models\Ticket::categories()[$ticket->category] ?? 'Sem tipo') }} · {{ $ticket->sector?->name ?? 'Sem setor' }}</dd>
            <dt>Responsável</dt><dd>{{ $ticket->assignee?->name ?? 'Sem responsável' }}</dd>
            <dt>Abertura</dt><dd><time datetime="{{ $ticket->created_at->toAtomString() }}">{{ $ticket->created_at->format('d/m/Y H:i') }}</time></dd>
            <dt>Prazo</dt><dd>@if($ticket->due_at)<time datetime="{{ $ticket->due_at->toAtomString() }}">{{ $ticket->due_at->format('d/m/Y H:i') }}</time>@else Sem prazo definido @endif</dd>
        </dl>
        @if($canEdit)
            @include('ticket-details-edit')
        @endif
        @if($ticket->duplicate_of_id && ($canViewDuplicate ?? false))
            <p class="small mt-2 mb-0"><a href="{{ route('tickets.show', $modal ? ['ticket' => $ticket->duplicate_of_id, 'modal' => 1] : ['ticket' => $ticket->duplicate_of_id]) }}">Chamado de referência #{{ $ticket->duplicate_of_id }}</a></p>
        @endif
        @if($ticket->photo_path)
            <div class="d-flex flex-wrap gap-2 mt-2" aria-label="Fotos anexadas ao chamado">
                @foreach($ticket->openingPhotoPaths() as $path)
                    @php($photoUrl = route('tickets.photos.show', ['ticket' => $ticket, 'number' => $loop->iteration]))
                    <a href="{{ $photoUrl }}" class="d-inline-block">
                        <img class="ticket-photo" src="{{ $photoUrl }}" alt="Foto {{ $loop->iteration }} anexada ao chamado" loading="lazy" decoding="async">
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    @if($canAssign || $canPriority || $canDeadline || $canClose || $canReturn)
        @include('ticket-details-management')
    @elseif($ticket->triage_required && !$finished)
        <p class="small text-secondary mb-0">Aguardando triagem do setor.</p>
    @endif

    @if(!$finished && !$ticket->triage_required)
    @if($assigned && $user->allows('tickets.edit') && $ticket->status === 'aguardando')
        <form class="surface p-3 mb-3" method="post" action="{{ $updateUrl }}">@csrf
            <button class="btn btn-primary" name="action" value="iniciar">Iniciar atendimento</button>
        </form>
    @endif
    @if($assigned && $user->allows('tickets.edit') && $ticket->status === 'andamento')
        <form data-ticket-note class="surface p-3 mb-3" method="post" enctype="multipart/form-data" action="{{ $updateUrl }}">@csrf
            <h2 class="h5">Registrar andamento</h2>
            <label class="form-label" for="note">Relato do técnico</label>
            <div class="position-relative mb-2">
                <textarea class="form-control pe-5" id="note" name="note" rows="3" maxlength="2000" placeholder="Descreva o que foi feito." required>{{ old('note') }}</textarea>
                <button class="btn btn-outline-secondary rounded-circle position-absolute bottom-0 end-0 m-1 p-2 lh-1" type="button" name="action" value="anotar" data-note-action aria-label="Ditar relato" hidden>
                    <span data-note-mic><svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3z M5 11v1a7 7 0 0 0 14 0v-1 M12 19v3 M8 22h8"/></svg></span>
                    <span data-note-arrow hidden><svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5 M5 12l7-7 7 7"/></svg></span>
                </button>
            </div>
            <p class="small text-secondary mb-2" data-note-status role="status"></p>
            <button class="btn btn-outline-dark mb-2" name="action" value="anotar" data-note-fallback>Registrar andamento</button>
            <details class="mt-2">
                <summary class="small text-secondary">Outras opções do chamado</summary>
                <label class="form-label d-block mt-2">Anexo do andamento (opcional)<input class="form-control" type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf"></label>
                <label class="form-label" for="minutes">Minutos trabalhados nesta atualização</label>
                <input class="form-control mb-3" id="minutes" name="minutes" type="number" min="0" max="10080" value="{{ old('minutes', 0) }}">
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-outline-dark" name="action" value="aguardar">Colocar em espera</button>
                    <button class="btn btn-outline-primary" name="action" value="resolver">Enviar resolução para aprovação</button>
                </div>
            </details>
        </form>
        <script defer src="{{ asset('assets/ticket-note.js') }}"></script>
    @endif
    @endif

    @if($admin && $finished && $user->allows('tickets.reopen'))
        <details class="surface p-3">
            <summary>Reabrir chamado</summary>
            <form method="post" action="{{ $updateUrl }}" class="mt-2">@csrf
                <label class="form-label d-block">Justificativa<input class="form-control" name="note" maxlength="2000" required></label>
                <button class="btn btn-outline-primary" name="action" value="reabrir">Reabrir chamado</button>
            </form>
        </details>
    @endif

<details class="surface p-3 p-md-4">
    <summary>Histórico do Chamado</summary>
    <ul class="list-group list-group-flush">
        @foreach($ticket->events as $event)
            <li class="list-group-item px-0">
                <strong>{{ $event->action }}</strong>
                <div class="text-secondary small">{{ $event->author?->name ?? $ticket->guest_name ?? 'Sistema' }} · {{ $event->created_at->format('d/m/Y H:i') }}</div>
                @if($event->offline_device)
                    <div class="text-secondary small">Sincronizado pelo modo offline · {{ $event->offline_device }}</div>
                @endif
                @if($event->note)<div class="notes">{{ $event->note }}</div>@endif
                @if($event->attachment_path)<a href="{{ route('tickets.attachment', [$ticket, $event->id]) }}">Baixar anexo</a>@endif
                @if($event->minutes)<div>{{ $event->minutes }} min registrados</div>@endif
            </li>
        @endforeach
    </ul>
</details>
</div>
@if($modal)
    <script defer src="{{ asset('assets/ticket-frame-actions.js') }}?v=1"></script>
@endif
@endsection
