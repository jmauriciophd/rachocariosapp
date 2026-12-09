@extends('layout')
@section('title', 'Visão geral')
@section('content')
@php
    $cards = [
        ['clock', route('tickets.index')],
        ['alert', route('tickets.index', ['quick' => 'atrasados'])],
        ['inbox', route('tickets.index', ['status' => 'aguardando'])],
        ['bars', route('tickets.index', ['status' => 'concluida', 'closed_from' => $periodStart, 'closed_to' => $periodEnd])],
    ];
    $peak = max(1, collect($trend)->max('opened'), collect($trend)->max('closed'));
    $sectorPeak = max(1, $sectors->max('total'));
@endphp
<div class="admin-overview">
    <header class="rancho-query-header mb-3">
        <div class="rancho-query-title">
            <h1 class="h2 mb-1">Visão geral</h1>
            <p class="mb-0 text-secondary">Gerencie as demandas do Rancho dos Canários.</p>
        </div>
        @include('system-search-form', ['systemSearchTerm' => '', 'systemSearchCompact' => true])
        <div class="rancho-query-actions d-flex flex-wrap gap-2 justify-content-end">
            @if(auth()->user()->allows('tickets.create') && auth()->user()->role !== 'tecnico')
                <a class="btn btn-primary" href="{{ route('tickets.create') }}">@include('icon', ['icon' => 'plus']) Abrir chamado</a>
            @endif
            @if(auth()->user()->allows('reports.read'))
                <a class="btn btn-outline-primary" href="{{ route('tickets.report') }}">@include('icon', ['icon' => 'bars']) Relatório</a>
            @endif
        </div>
    </header>

    @if(auth()->user()->isAdmin())
        @include('ai-license-summary')
    @endif

    <section class="overview-metrics" aria-label="Indicadores">
        @foreach($stats as $label => $value)
            @php
                [$icon, $href] = $cards[$loop->index];
            @endphp
            <a class="overview-metric" href="{{ $href }}">
                <span class="overview-metric-icon">@include('icon', ['icon' => $icon])</span>
                <span>{{ $label }}</span>
                <strong>{{ number_format($value, 0, ',', '.') }}</strong>
            </a>
        @endforeach
    </section>

    @include('system-health')

    <div class="overview-columns">
        <section class="surface overview-card">
            <header class="overview-header">
                <div><h2 class="h5 mb-1">Evolução dos chamados</h2>
                    <p class="small text-secondary mb-0">Aberturas e encerramentos por intervalo</p></div>
                <details class="queue-filters overview-filter mb-0"><summary>@include('icon', ['icon' => 'filter']) Filtrar</summary>
                <form method="get" action="{{ route('admin.dashboard') }}" class="overview-period">
                    <label class="visually-hidden" for="period">Período</label>
                    <select name="dias" id="period" class="form-select form-select-sm">
                        @foreach([7,30,90] as $option)
                            <option value="{{ $option }}" @selected($days === $option)>{{ $option }} dias</option>
                        @endforeach
                    </select>
                    <button class="btn btn-sm btn-outline-primary">Filtrar</button>
                </form></details>
            </header>
            <div class="overview-legend" aria-hidden="true"><span>Abertos</span><span>Encerrados</span></div>
            <div class="overview-chart" aria-hidden="true">
                @foreach($trend as $bucket)
                    <div class="overview-group">
                        <div class="overview-bars">
                            <span style="--height:{{ $bucket['opened'] / $peak * 100 }}%" title="{{ $bucket['opened'] }} abertos"></span>
                            <span style="--height:{{ $bucket['closed'] / $peak * 100 }}%" title="{{ $bucket['closed'] }} encerrados"></span>
                        </div>
                        <small>{{ $bucket['label'] }}</small>
                    </div>
                @endforeach
            </div>
            <details class="mt-3 small">
                <summary>Ver valores do gráfico</summary>
                <table class="table table-sm mt-2 mb-0">
                    <thead><tr><th scope="col">Intervalo</th><th scope="col">Abertos</th><th scope="col">Encerrados</th></tr></thead>
                    <tbody>@foreach($trend as $bucket)<tr><th scope="row">{{ $bucket['label'] }}</th><td>{{ $bucket['opened'] }}</td><td>{{ $bucket['closed'] }}</td></tr>@endforeach</tbody>
                </table>
            </details>
        </section>

        <section class="surface overview-card">
            <h2 class="h5">Pendências por setor</h2>
            <ul class="overview-sector-list">
                @forelse($sectors as $sector)
                    <li><div><span>{{ $sector->name ?? 'Sem setor' }}</span><strong>{{ $sector->total }}</strong></div>
                        <span class="sector-track" aria-hidden="true"><span style="width:{{ $sector->total / $sectorPeak * 100 }}%"></span></span></li>
                @empty
                    <li class="text-secondary small">Nenhuma pendência no momento.</li>
                @endforelse
            </ul>
            <h3 class="h6 mt-4">Fila atual</h3>
            <ul class="overview-statuses">
                @foreach(['aguardando' => 'Aguardando', 'andamento' => 'Em andamento', 'resolvida' => 'Para aprovação'] as $status => $label)
                    <li><a href="{{ route('tickets.index', ['status' => $status]) }}">{{ $label }}</a><strong>{{ $statuses[$status] ?? 0 }}</strong></li>
                @endforeach
            </ul>
        </section>
    </div>

    <section class="surface overview-card">
        <header class="overview-header">
            <div><h2 class="h5 mb-1">Atenção imediata</h2><p class="small text-secondary mb-0">Chamados com prazo vencido ou prioridade alta</p></div>
            <a href="{{ route('tickets.index') }}">Ver chamados</a>
        </header>
        <ul class="overview-urgent">
            @forelse($urgent as $ticket)
                <li>
                    <div><a data-ticket-dialog href="{{ route('tickets.show', $ticket) }}">#{{ $ticket->id }} · {{ $ticket->title }}</a>
                        <div class="small text-secondary">{{ $ticket->location }} · {{ $ticket->sector?->name ?? 'Sem setor' }}</div></div>
                    <span class="tag tag-alta">{{ $ticket->overdue() ? 'Atrasado' : 'Alta prioridade' }}</span>
                </li>
            @empty
                <li class="text-secondary small">Nenhum chamado urgente no momento.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
