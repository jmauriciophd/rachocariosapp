@php
    $canarioContext = match (true) {
        request()->routeIs('tickets.report') => 'relatorios',
        request()->routeIs('tickets.*') => 'chamados',
        request()->routeIs('knowledge.*') => 'conhecimento',
        request()->routeIs('registries.*') => 'cadastros',
        request()->routeIs('backups.*') => 'backup',
        default => 'geral',
    };
@endphp
<link rel="stylesheet" href="{{ asset('assets/canario-pilot.css') }}?v=2">
<aside class="canario-pilot" data-canario-pilot
       data-endpoint="{{ $canarioEnabled ? route('canario.query') : '' }}"
       data-context="{{ $canarioContext }}" data-csrf="{{ csrf_token() }}" data-account="{{ auth()->id() }}">
    <button type="button" class="canario-launcher" aria-controls="canario-panel" aria-expanded="false"
            aria-label="Abrir Canário IA. Alt e setas para mover." title="Canário IA">
        <svg viewBox="0 0 44 44" width="33" height="33" aria-hidden="true" focusable="false">
            <path d="M6 29l8 2 4-8c1-5 3-11 10-11 6 0 10 4 10 9l4 2-4 2c-1 7-7 11-15 11-7 0-13-2-17-7Z" fill="#ffdc73"/>
            <path d="M15 31c5-1 7-9 14-6-2 5-6 8-14 6Z" fill="#dfab36"/>
            <circle cx="32" cy="19" r="1.7" fill="#173e33"/>
        </svg>
    </button>
    <section class="canario-panel" id="canario-panel" aria-labelledby="canario-title" hidden>
        <header class="canario-head">
            <div><strong id="canario-title">Canário IA</strong><span>Teste no Rancho</span></div>
            <button type="button" data-canario-close aria-label="Minimizar Canário IA">×</button>
        </header>
        <p class="canario-state" data-canario-state role="status">{{ $canarioEnabled ? 'Consultas do Rancho · somente leitura' : 'IA desativada · acesso manual disponível' }}</p>
        <div class="canario-log" role="log" aria-label="Conversa com o Canário" aria-live="polite">
            @if($canarioEnabled)<p>Pesquise nesta tela ou em outra área que o seu perfil possa consultar.</p>
            @else <p>O complemento de IA não está ativo. Use os atalhos abaixo para continuar.</p> @endif
        </div>
        @if($canarioEnabled)
            <div class="canario-suggestions">
                @if(request()->routeIs('tickets.show') && request()->route('ticket') instanceof \App\Models\Ticket)
                    <button type="button" data-query="Chamado {{ request()->route('ticket')->id }}">Este chamado</button>
                @endif
                @if(request()->routeIs('tickets.report') && auth()->user()->allows('reports.read'))
                    <button type="button" data-query="Relatório dos chamados críticos">Relatório de críticos</button>
                @endif
                <button type="button" data-query="Meus chamados em aberto">Meus chamados</button>
                <button type="button" data-query="Chamados atrasados">Atrasados</button>
                @if(auth()->user()->allows('reports.read'))<button type="button" data-query="Relatório deste mês">Relatório do mês</button>@endif
            </div>
            <form class="canario-form">
                <input type="text" maxlength="180" required aria-label="Mensagem para o Canário" placeholder="Ex.: Como está o chamado 152?" autocomplete="off">
                <button type="submit" aria-label="Enviar consulta" title="Enviar consulta">↑</button>
            </form>
        @endif
        <nav class="canario-links" aria-label="Atalhos do Canário">
            <a href="{{ route('tickets.index') }}">Pesquisar chamados</a>
            @if(auth()->user()->allows('tickets.create'))<a href="{{ route('tickets.intake') }}">Chamado manual</a>@endif
            @if(auth()->user()->allows('reports.read'))<a href="{{ route('tickets.report') }}">Relatórios</a>@endif
            @if($canarioEnabled)<a href="{{ route('assistant.index') }}">Atendente IA</a>@endif
            <a href="{{ route('mobile.create') }}">Chamados off-line</a>
        </nav>
    </section>
</aside>
<script defer src="{{ asset('assets/canario-pilot.js') }}?v=2"></script>
