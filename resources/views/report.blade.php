@extends('layout')
@section('title', 'Relatório')
@section('content')
<h1 class="h2">Relatório de manutenção</h1>
<a class="btn btn-outline-primary mb-3" href="{{ route('tickets.pdf', request()->only(['q','quick','sector_id','assignee_id','status','priority','area','occupancy','location','important','from','to'])) }}">Exportar PDF</a>
@include('filters')
<div class="row g-3 mb-3">
    @foreach(\App\Models\Ticket::statuses() + ['atrasado' => 'Atrasados'] as $key => $label)
        <div class="col-6 col-md-3">
            <div class="surface p-3 h-100"><div>{{ $label }}</div><strong class="fs-3">{{ $key === 'atrasado' ? $overdue : ($counts[$key] ?? 0) }}</strong></div>
        </div>
    @endforeach
</div>
<section class="surface p-3">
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
