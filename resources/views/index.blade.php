@extends('layout')
@section('title', 'Chamados')
@section('content')
@php
    $queueRoute = $mine ? 'tickets.mine' : (request()->routeIs('tickets.all') ? 'tickets.all' : 'tickets.index');
    $nativeQueue = $queueRoute === 'tickets.index';
@endphp
<header class="rancho-query-header mb-3">
    <div class="rancho-query-title">
        <h1 class="h2 mb-1">{{ $mine ? 'Meus chamados' : 'Chamados de atendimento' }}</h1>
        <p class="text-secondary mb-0">Acompanhe as solicitações do hotel.</p>
    </div>
    <div class="rancho-query-search">
        @include('ticket-search', ['searchFormId' => 'ticket-filters-form', 'searchCompact' => true])
    </div>
    @if($mine && auth()->user()->allows('tickets.create'))
        <div class="rancho-query-actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="{{ route('tickets.intake') }}">@include('icon', ['icon' => 'plus']) Chamado manual</a>
            @if(app(\App\Services\LocalAiAccess::class)->enabled())
                <a class="btn btn-primary" href="{{ route('assistant.index', ['foco' => 'mensagem']) }}#assistant-message">Chamado com IA</a>
            @endif
        </div>
    @elseif(auth()->user()->allows('tickets.create') && auth()->user()->role !== 'tecnico')
        <a class="btn btn-primary{{ $nativeQueue ? ' queue-desktop-heading' : '' }}" href="{{ route('tickets.create') }}">@include('icon', ['icon' => 'plus']) Novo chamado</a>
    @endif
</header>
@if($nativeQueue)
    @include('mobile-queue')
@endif
<div class="metrics{{ $nativeQueue ? ' queue-desktop-metrics' : '' }}">
    @foreach(['aguardando' => ['Aguardando','clock'], 'andamento' => ['Em andamento','list']] as $status => [$label, $icon])
        <a class="metric surface" href="{{ route($queueRoute, ['status' => $status]) }}">
            @include('icon', ['icon' => $icon])
            <span><strong>{{ $counts[$status] ?? 0 }}</strong>{{ $label }}</span>
        </a>
    @endforeach
    <a class="metric surface metric-attention" href="{{ route($queueRoute, ['quick' => 'atencao']) }}" @if(request('quick') === 'atencao') aria-current="true" @endif>
        @include('icon', ['icon' => 'alert'])
        <span><strong>{{ $attentionCount }}</strong>Exigem atenção</span>
    </a>
</div>
@if($mine)
<nav aria-label="Filtrar meus chamados" class="d-flex flex-wrap gap-2 mb-3">
    @foreach(['aguardando' => 'Abertos', 'andamento' => 'Em andamento', 'resolvida' => 'Aguardando validação', 'concluida' => 'Concluídos'] as $state => $label)
        <a class="btn btn-sm {{ request('status') === $state ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('tickets.mine', ['status' => $state]) }}">{{ $label }}</a>
    @endforeach
    <a class="btn btn-sm btn-outline-primary" href="{{ route('tickets.mine', ['quick' => 'atrasados']) }}">Atrasados</a>
</nav>
@endif
@include('filters', ['externalSearch' => true])
<div class="ticket-list" id="resultados">
    @forelse($tickets as $ticket)
        <article class="ticket-row surface">
            <div><div class="small text-secondary">#{{ $ticket->id }} · {{ $ticket->origin === 'hospede' ? 'Hóspede' : 'Equipe' }} · {{ $ticket->created_at->format('d/m H:i') }}</div>
                <a data-ticket-dialog href="{{ route('tickets.show', $ticket) }}">{{ $ticket->title }}</a>
            </div>
            <div><strong class="small">{{ $ticket->location }}</strong> @if($ticket->occupancy === 'ocupado')<span class="tag tag-media">Ocupado</span>@endif<div class="small text-secondary">{{ $ticket->sector?->name ?? 'Sem setor' }}</div></div>
            <div><span class="tag tag-{{ $ticket->priority }}">{{ \App\Models\Ticket::PRIORITIES[$ticket->priority] }}</span>
                @if($ticket->overdue())<span class="badge text-bg-danger">Atrasado</span>@endif
                @if($ticket->important)<span class="badge text-bg-warning">Importante</span>@endif
            </div>
            <div><div class="small fw-semibold">{{ $ticket->triage_required ? 'Aguardando triagem' : $statusLabels[$ticket->status] }}</div><div class="small text-secondary">{{ $ticket->assignee?->name ?? 'Sem responsável' }}</div></div>
        </article>
    @empty
        <div class="surface p-4">Nenhum chamado para os filtros selecionados.</div>
    @endforelse
</div>
<div class="mt-3">{{ $tickets->links('pagination::bootstrap-5') }}</div>
@endsection
