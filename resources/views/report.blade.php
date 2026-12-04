@extends('layout')
@section('title', 'Relatório')
@section('content')
<h1 class="h2">Relatório de manutenção</h1>
@if(auth()->user()->allows('reports.export'))
    <a class="btn btn-outline-primary mb-3" href="{{ route('tickets.pdf', $filters) }}">Exportar PDF</a>
@endif
@if($periodStart)
    <p class="small text-secondary">Sem filtros: chamados abertos de {{ $periodStart->format('d/m/Y') }} a {{ $periodEnd->format('d/m/Y') }} (últimos 30 dias, incluindo hoje).</p>
@endif
@include('filters')
@if($reportTickets !== null)
    <section class="surface p-3 mb-3">
        <h2 class="h5">Chamados encontrados</h2>
        <ul class="list-group list-group-flush">
            @forelse($reportTickets as $reportTicket)
                <li class="list-group-item px-0">
                    <a href="{{ route('tickets.show', $reportTicket) }}">#{{ $reportTicket->id }} · {{ $reportTicket->title }}</a>
                    <span class="small text-secondary">{{ \App\Models\Ticket::statuses()[$reportTicket->status] ?? $reportTicket->status }}</span>
                </li>
            @empty
                <li class="list-group-item px-0">Nenhum chamado encontrado com os filtros atuais.</li>
            @endforelse
        </ul>
        @if($reportTickets->hasPages())
            <div class="mt-2">{{ $reportTickets->links('pagination::simple-bootstrap-5') }}</div>
        @endif
    </section>
@endif
<div class="row g-3 mb-3">
    @foreach(\App\Models\Ticket::statuses() + ['atrasado' => 'Atrasados'] as $key => $label)
        <div class="col-6 col-md-3">
            <div class="surface p-3 h-100"><div>{{ $label }}</div><strong class="fs-3">{{ $key === 'atrasado' ? $overdue : ($counts[$key] ?? 0) }}</strong></div>
        </div>
    @endforeach
</div>
<section class="surface p-3" id="report-hours">
    <h2 class="h5">Tempo lançado por funcionário</h2>
    <ul class="list-group list-group-flush">
        @forelse($hours as $entry)
            <li class="list-group-item d-flex justify-content-between">{{ $entry->name }} <strong>{{ intdiv($entry->total, 60) }} h {{ $entry->total % 60 }} min</strong></li>
        @empty
            <li class="list-group-item">Nenhum tempo lançado nos chamados filtrados.</li>
        @endforelse
    </ul>
</section>
@endsection
