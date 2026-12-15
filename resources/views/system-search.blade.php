@extends('layout')
@section('title', 'Pesquisa geral')
@section('content')
<a href="{{ route('admin.dashboard') }}">Voltar à Visão geral</a>
<header class="rancho-query-header mt-2 mb-3">
    <h1 class="h2 mb-0 rancho-query-title">Pesquisa geral</h1>
    @include('system-search-form', ['systemSearchTerm' => $term, 'systemSearchCompact' => true])
</header>
@if($tickets->isNotEmpty())
    <section class="surface p-3 mb-3">
        <h2 class="h5">Chamados</h2>
        <ul class="list-group list-group-flush">
            @foreach($tickets as $ticket)
                <li class="list-group-item px-0"><a href="{{ route('tickets.show', $ticket) }}">#{{ $ticket->id }} · {{ $ticket->title }}</a>
                    <span class="small text-secondary">{{ \App\Models\Ticket::statuses()[$ticket->status] ?? $ticket->status }}</span></li>
            @endforeach
        </ul>
        <a href="{{ route(auth()->user()->allows('tickets.all') ? 'tickets.all' : 'tickets.index', ['q' => $term]) }}">Continuar na pesquisa de chamados</a>
    </section>
@endif
@if($articles->isNotEmpty())
    <section class="surface p-3 mb-3">
        <h2 class="h5">Procedimentos e documentos</h2>
        <ul class="list-group list-group-flush">
            @foreach($articles as $article)
                <li class="list-group-item px-0"><a href="{{ route('knowledge.index', ['q' => $article->title]) }}">{{ $article->title }}</a></li>
            @endforeach
        </ul>
        <a href="{{ route('knowledge.index', ['q' => $term]) }}">Continuar na base de conhecimento</a>
    </section>
@endif
@if($modules->isNotEmpty())
    <section class="surface p-3 mb-3">
        <h2 class="h5">Áreas do sistema</h2>
        <div class="d-flex flex-wrap gap-2">
            @foreach($modules as [$label, $keywords, $moduleRoute, $params])
                <a class="btn btn-outline-primary" href="{{ route($moduleRoute, $params) }}">{{ $label }}</a>
            @endforeach
        </div>
    </section>
@endif
@if($term !== '' && $tickets->isEmpty() && $articles->isEmpty() && $modules->isEmpty())
    <p class="surface p-3">Nenhum resultado acessível para “{{ $term }}”. Tente outra palavra ou o protocolo do chamado.</p>
@endif
@endsection
