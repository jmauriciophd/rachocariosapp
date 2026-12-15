<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Chamados') · Rancho dos Canários</title>
    <meta name="theme-color" content="#204b42">
    <link rel="manifest" href="{{ asset('rancho.webmanifest') }}?v=marca-completa">
    <link rel="apple-touch-icon" href="{{ asset('assets/rancho-marca-192.png') }}">
    <script defer src="{{ asset('assets/rancho-app.js') }}?v=4" data-worker="{{ asset('rancho-sw.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/hotel.css') }}?v={{ filemtime(public_path('assets/hotel.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/painel-rancho.css') }}?v={{ filemtime(public_path('assets/painel-rancho.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/rancho-guide.css') }}?v=1">
    <script defer src="{{ asset('assets/rancho-guide.js') }}?v=1"></script>
    @auth
        @if(auth()->user()->isAdmin())
            <script defer src="{{ asset('assets/alertas-rancho.js') }}?v=2"></script>
        @endif
    @endauth
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=marca-completa">
<link rel="stylesheet" href="{{ asset('assets/logo-rancho-completa.css') }}">
</head>
<body class="@yield('bodyClass', 'dashboard')">
    @hasSection('public')
        @yield('public')
    @else
        <aside class="sidebar">
            <a class="brand" href="{{ route('tickets.index') }}">@include('rancho-mark')</a>
            <nav aria-label="Principal">
                @if(auth()->user()->allows('reports.dashboard'))
                    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">@include('icon', ['icon' => 'dashboard']) <span>Visão geral</span></a>
                @endif
                <a class="nav-link" href="{{ route('tickets.mine') }}">@include('icon', ['icon' => 'list']) <span>Meus chamados</span></a>
                @if(auth()->user()->allows('tickets.all'))
                    <a class="nav-link" href="{{ route('tickets.all') }}">@include('icon', ['icon' => 'list']) <span>Todos os chamados</span></a>
                @elseif(auth()->user()->role !== 'tecnico')
                    <a class="nav-link" href="{{ route('tickets.index') }}">@include('icon', ['icon' => 'list']) <span>Chamados</span></a>
                @endif
                @if(app(\App\Services\LocalAiAccess::class)->enabled())
                    <a class="nav-link" href="{{ route('assistant.index') }}">@include('icon', ['icon' => 'person']) <span>Atendente IA</span></a>
                @endif
                @if(auth()->user()->allows('reports.read'))
                    <a class="nav-link" href="{{ route('tickets.report') }}">@include('icon', ['icon' => 'bars']) <span>Relatório</span></a>
                @endif
                @if(auth()->user()->allows('settings.categories') || auth()->user()->allows('settings.status') || auth()->user()->allows('settings.sla'))
                    <a class="nav-link" href="{{ route('operations.rules') }}">@include('icon', ['icon' => 'rules']) <span>Regras operacionais</span></a>
                @endif
                @if(auth()->user()->canAccessRegistry())
                    <a class="nav-link" href="{{ route('registries.index') }}">@include('icon', ['icon' => 'settings']) <span>Cadastros</span></a>
                    @if(auth()->user()->isAdmin() && auth()->user()->allows('users.roles'))<a class="nav-link" href="{{ route('operations.permissions') }}">@include('icon', ['icon' => 'permissions']) <span>Permissões</span></a>@endif
                @endif
                @if(auth()->user()->allows('backup.manage'))
                    <a class="nav-link {{ request()->routeIs('backups.*') ? 'active' : '' }}" href="{{ route('backups.index') }}">@include('icon', ['icon' => 'backup']) <span>Backup</span></a>
                @endif
                @if(app(\App\Services\LocalAiAccess::class)->canManage(auth()->user()))
                    <a class="nav-link" href="{{ route('master.local-ai') }}">@include('icon', ['icon' => 'settings']) <span>Painel Master</span></a>
                @endif
            </nav>
            <div class="sidebar-account">
                <span class="account-name">{{ auth()->user()->name }}</span>
                @if(auth()->user()->isAdmin()) @include('admin-bell') @endif
                <form method="post" action="{{ route('logout') }}" data-rancho-logout>@csrf
                    <button class="btn btn-logout" aria-label="Sair">@include('icon', ['icon' => 'exit']) <span>Sair</span></button>
                </form>
            </div>
        </aside>
        @include('mobile-nav')
        @if(config('hotel.canario_pilot') && auth()->user()->active)
            @php($canarioEnabled = app(\App\Services\LocalAiAccess::class)->enabled())
            @include('canario-widget')
        @endif
        <div data-rancho-queue data-account="{{ auth()->id() }}" data-sync="{{ route('rancho.sync') }}" data-store="{{ route('tickets.store') }}" class="queue-notice">
            <p role="status"></p>
            @if(request()->routeIs('tickets.create'))<button type="button" class="btn btn-outline-primary" data-restore-rejected hidden>Revisar envio pendente</button>@endif
        </div>
        <script defer src="{{ asset('assets/rancho-offline-storage.js') }}"></script>
        <script defer src="{{ asset('assets/rancho-offline-prepare.js') }}"
            data-endpoint="{{ route('rancho.offline.prepare') }}" data-account="{{ auth()->id() }}"
            data-csrf="{{ csrf_token() }}"></script>
        <script defer src="{{ asset('assets/rancho-connection.js') }}?v=4"
            @if(request()->routeIs('tickets.index', 'tickets.mine', 'tickets.all', 'tickets.intake', 'tickets.create', 'tickets.show')) data-ticket-screen @endif
            data-probe="{{ route('rancho.sync') }}" data-login="{{ route('login') }}" data-offline="{{ route('mobile.create') }}"></script>
        <script defer src="{{ asset('assets/rancho-queue.js') }}?v=2"></script>
        @if(auth()->user()->isAdmin() || request()->routeIs('tickets.index', 'tickets.mine', 'tickets.all', 'admin.dashboard'))
            <dialog id="ticket-dialog" class="ticket-dialog" aria-labelledby="ticket-dialog-label">
                <header><strong id="ticket-dialog-label">Detalhes do chamado</strong><form method="dialog"><button class="btn btn-outline-primary" aria-label="Fechar detalhes">Fechar</button></form></header>
                <div class="ticket-dialog-content">
                    <iframe title="Detalhes do chamado" aria-busy="false"></iframe>
                    <div class="ticket-dialog-loading" data-ticket-dialog-loading role="status" hidden>
                        <p>Carregando detalhes do chamado…</p>
                        <div class="ticket-dialog-skeleton" aria-hidden="true"></div>
                        <div class="ticket-dialog-skeleton" aria-hidden="true"></div>
                        <div class="ticket-dialog-skeleton" aria-hidden="true"></div>
                    </div>
                </div>
            </dialog>
            <script defer src="{{ asset('assets/ticket-dialog.js') }}?v=3"></script>
        @endif
        <main class="main-panel">
            @include('mobile-guide')
            @if(request()->routeIs('admin.dashboard'))
                @include('operations-bar')
            @endif
            @include('feedback')
            <p class="alert alert-success" role="status" data-rancho-sync-confirmed hidden>Dados sincronizados com o servidor.</p>
            <p class="alert alert-warning" role="status" data-rancho-connection-notice hidden>
                <span data-rancho-connection-message></span>
            </p>
            <p class="small" data-rancho-offline-controls hidden>
                <button type="button" class="btn btn-sm btn-outline-primary" data-rancho-offline-prepare>Preparar acesso offline</button>
                <a href="{{ route('mobile.create') }}">Chamados Off-line</a>
                <span role="status" data-rancho-offline-status></span>
            </p>
            @include('license-warning')
            @if(request()->routeIs('tickets.create', 'tickets.intake'))
                @include('filters', ['quickOnly' => true])
            @endif
            @yield('content')
        </main>
    @endif
    @yield('scripts')
</body>
</html>
