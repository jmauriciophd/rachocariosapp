@extends(request()->boolean('modal') ? 'ticket-frame' : 'layout')
@section('title', 'Detalhes do chamado')
@section('content')
@php
    $user = auth()->user();
    $admin = $user->managesSector($ticket);
    $assigned = (int) $ticket->assignee_id === (int) $user->id;
    $finished = $ticket->status === 'concluida';
@endphp
@unless(request()->boolean('modal'))<a href="{{ route('tickets.index') }}">Voltar aos chamados</a>@endunless
<h1 class="h2 mt-2">#{{ $ticket->id }} · {{ $ticket->title }}</h1>
@if($ticket->triage_required)
    <p class="alert alert-info">Aguardando triagem do setor.</p>
    @if($admin && $user->allows('tickets.assign') && $user->allows('tickets.priority') && $user->allows('tickets.deadline') && $user->allows('tickets.status') && $user->allows('tickets.edit'))
        @include('ticket-triage')
    @endif
@endif
@if(!$finished && $user->allows('tickets.edit') && ($admin || $assigned || ($ticket->triage_required && $user->role === 'recepcao' && (int) $ticket->user_id === $user->id)))
    <details class="surface p-3 mb-3"><summary>Editar título e descrição</summary>
        <form method="post" action="{{ route('tickets.update', $ticket) }}" class="mt-2">@csrf
            <label class="form-label d-block">Título<input class="form-control" name="title" maxlength="150" value="{{ old('title', $ticket->title) }}" required></label>
            <label class="form-label d-block">Descrição<textarea class="form-control" name="description" maxlength="2000" required>{{ old('description', $ticket->description) }}</textarea></label>
            <button class="btn btn-outline-primary" name="action" value="editar">Salvar</button>
        </form>
    </details>
@endif
    @if($ticket->status === 'aguardando' && !$ticket->assignee_id && $user->canClaim($ticket))
        <form class="surface p-3 mb-3" method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}">@csrf
            <button class="btn btn-primary" name="action" value="assumir">Assumir chamado</button>
        </form>
    @endif
<div class="surface p-3 p-md-4 mb-3">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <span class="tag">{{ \App\Models\Ticket::statuses()[$ticket->status] }}</span>
        <span class="tag tag-{{ $ticket->priority }}">{{ \App\Models\Ticket::PRIORITIES[$ticket->priority] }}</span>
        @if($ticket->overdue())<span class="badge text-bg-danger">Atrasado</span>@endif
        @if($ticket->important)<span class="badge text-bg-warning">Importante</span>@endif
    </div>
    <dl class="row mb-0">
        <dt class="col-sm-4">Solicitante</dt><dd class="col-sm-8">{{ $ticket->guest_name ?? $ticket->requester?->name ?? 'Não identificado' }} · {{ $ticket->origin === 'hospede' ? 'Hóspede' : 'Equipe' }}</dd>
        <dt class="col-sm-4">Local</dt><dd class="col-sm-8">{{ $ticket->location }} @if($ticket->occupancy === 'ocupado') · Ocupado. Confirme a liberação com a recepção.@endif</dd>
        <dt class="col-sm-4">Tipo e setor</dt><dd class="col-sm-8">{{ $ticket->requestType?->name ?? \App\Models\Ticket::categories()[$ticket->category] }} · {{ $ticket->sector?->name ?? 'Sem setor' }}</dd>
        <dt class="col-sm-4">Responsável</dt><dd class="col-sm-8">{{ $ticket->assignee?->name ?? 'Sem responsável' }}</dd>
        @foreach(['created_at' => 'Abertura', 'claimed_at' => 'Atribuição', 'started_at' => 'Início', 'due_at' => 'Prazo', 'resolved_at' => 'Resolução', 'approved_at' => 'Aprovação', 'completed_at' => 'Encerramento'] as $key => $label)
            @if($ticket->$key)<dt class="col-sm-4">{{ $label }}</dt><dd class="col-sm-8">{{ $ticket->$key->format('d/m/Y H:i') }}</dd>@endif
        @endforeach
        @if($ticket->approver)<dt class="col-sm-4">Aprovado por</dt><dd class="col-sm-8">{{ $ticket->approver->name }}</dd>@endif
        @if($ticket->duplicate_of_id)<dt class="col-sm-4">Duplicidade</dt><dd class="col-sm-8"><a href="{{ route('tickets.show', request()->boolean('modal') ? ['ticket' => $ticket->duplicate_of_id, 'modal' => 1] : ['ticket' => $ticket->duplicate_of_id]) }}">Chamado de referência #{{ $ticket->duplicate_of_id }}</a></dd>@endif
        @php
            $minutes = $ticket->events->sum('minutes');
        @endphp
        <dt class="col-sm-4">Tempo trabalhado</dt><dd class="col-sm-8">{{ intdiv($minutes, 60) }} h {{ $minutes % 60 }} min</dd>
    </dl>
    @if($ticket->description)<p class="notes mb-0">{{ $ticket->description }}</p>@endif
    @if($ticket->photo_path)
        <div class="d-flex flex-wrap gap-2 mt-3" aria-label="Fotos anexadas ao chamado">
            @foreach($ticket->openingPhotoPaths() as $path)
                @php($photoUrl = route('tickets.photos.show', ['ticket' => $ticket, 'number' => $loop->iteration]))
                <a href="{{ $photoUrl }}" class="d-inline-block">
                    <img class="ticket-photo" src="{{ $photoUrl }}" alt="Foto {{ $loop->iteration }} anexada ao chamado" loading="lazy" decoding="async">
                </a>
            @endforeach
        </div>
    @endif
</div>
@if(!$finished && !$ticket->triage_required)

    @if($assigned && $user->allows('tickets.edit') && $ticket->status === 'aguardando')
        <form class="surface p-3 mb-3" method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}">@csrf
            <button class="btn btn-primary" name="action" value="iniciar">Iniciar atendimento</button>
        </form>
    @endif
    @if($assigned && $user->allows('tickets.edit') && $ticket->status === 'andamento')
        <form data-ticket-note class="surface p-3 mb-3" method="post" enctype="multipart/form-data" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}">@csrf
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
    @if($admin)
        @if($ticket->status === 'resolvida' && ($user->allows('tickets.close') || $user->allows('tickets.status')))
            <section class="surface p-3 mb-3">
                <h2 class="h5">Validar resolução</h2>
                <p class="notes">{{ $ticket->events->firstWhere('action', 'Resolução informada')?->note }}</p>
                <form method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}" class="mb-3">@csrf
                    @if($user->allows('tickets.close'))<button class="btn btn-primary" name="action" value="aprovar">Aprovar e concluir</button>@endif
                </form>
                <form method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}">@csrf
                    <label class="form-label" for="return-note">O que falta corrigir?</label>
                    <textarea class="form-control mb-2" name="note" id="return-note" maxlength="2000" required></textarea>
                    @if($user->allows('tickets.status'))<button class="btn btn-outline-dark" name="action" value="devolver">Devolver para atendimento</button>@endif
                </form>
            </section>
        @endif
        <section class="surface p-3 mb-3">
            <h2 class="h5">Gerenciar chamado</h2>
            <div class="row g-3">
                @if($user->allows('tickets.assign') && in_array($ticket->status, ['aguardando', 'andamento'], true))
                    <form class="col-md-4" method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}">@csrf
                        <label class="form-label" for="assignee_id">Responsável do setor</label>
                        <select class="form-select mb-2" name="assignee_id" id="assignee_id" required>
                            <option value="">Selecione</option>
                            @foreach($available->where('sector_id', $ticket->sector_id) as $employee)<option value="{{ $employee->id }}" @selected($employee->id === (int) $ticket->assignee_id)>{{ $employee->name }}</option>@endforeach
                        </select>
                        <button class="btn btn-outline-primary" name="action" value="atribuir">Atribuir</button>
                    </form>
                @endif
                @if(!$user->allows('tickets.priority'))
                @elseif($ticket->origin === 'hospede')
                    <div class="col-md-4">
                        <span class="form-label d-block">Prioridade do hóspede</span>
                        <span class="tag">{{ \App\Models\Ticket::PRIORITIES[$ticket->priority] }}</span>
                    </div>
                @else
                <form class="col-md-4" method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}">@csrf
                    <label class="form-label" for="priority">Revisar prioridade</label>
                    <select class="form-select mb-2" id="priority" name="priority" required>
                        @foreach(\App\Models\Ticket::PRIORITIES as $key => $label)
                            <option value="{{ $key }}" @selected($ticket->priority === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-outline-primary" name="action" value="prioridade">Salvar prioridade</button>
                </form>
                @endif
                @if($user->allows('tickets.deadline'))
                <form class="col-md-4" method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}">@csrf
                    <label class="form-label" for="due_at">Prazo</label>
                    <input class="form-control mb-2" type="datetime-local" id="due_at" name="due_at" value="{{ $ticket->due_at?->format('Y-m-d\TH:i') }}" required>
                    <button class="btn btn-outline-primary" name="action" value="prazo">Salvar prazo</button>
                </form>
                @endif
            </div>
            @if($user->allows('tickets.close'))
            <details class="mt-3">
                <summary>Encerrar por duplicidade</summary>
                <form method="post" action="{{ route('tickets.update', request()->boolean('modal') ? ['ticket' => $ticket, 'modal' => 1] : ['ticket' => $ticket]) }}" class="pt-2">@csrf
                    <label class="form-label" for="duplicate_of_id">Número do chamado de referência</label>
                    <input class="form-control mb-2" type="number" name="duplicate_of_id" id="duplicate_of_id" min="1" required>
                    <label class="form-label" for="duplicate-note">Justificativa</label>
                    <textarea class="form-control mb-2" name="note" id="duplicate-note" maxlength="2000" required></textarea>
                    <button class="btn btn-outline-danger" name="action" value="duplicidade">Encerrar duplicidade</button>
                </form>
            </details>
            @endif
        </section>
    @endif
@endif
@if($admin && $finished && $user->allows('tickets.reopen'))
    <form method="post" action="{{ route('tickets.update', $ticket) }}" class="surface p-3 mb-3">@csrf
        <label class="d-block mb-2">Justificativa<input class="form-control" name="note" maxlength="2000" required></label>
        <button class="btn btn-outline-primary" name="action" value="reabrir">Reabrir chamado</button>
    </form>
@endif
@if($admin && $user->allows('tickets.delete'))
    <details class="surface p-3 mb-3"><summary>Arquivar chamado</summary>
        <form method="post" action="{{ route('tickets.archive', $ticket) }}" class="mt-2">@csrf
            <button class="btn btn-outline-danger">Confirmar arquivamento</button>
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
@endsection
