@php
    $user = auth()->user();
    $items = [['tickets.mine', 'tickets.mine', 'list', 'Meus']];
    if ($user->allows('tickets.all')) {
        $items[] = ['tickets.all', 'tickets.all', 'list', 'Todos'];
    } elseif ($user->role !== 'tecnico') {
        $items[] = ['tickets.index', 'tickets.index', 'list', 'Chamados'];
    }
    if (app(\App\Services\LocalAiAccess::class)->enabled()) {
        $items[] = ['assistant.index', 'assistant.*', 'person', 'Atendente IA'];
    }
    if ($user->isAdmin()) {
        $items[] = ['admin.dashboard', 'admin.dashboard', 'dashboard', 'Visão geral'];
        $items[] = ['registries.index', 'registries.*', 'settings', 'Cadastros'];
    }
    if ($user->allows('backup.manage')) {
        $items[] = ['backups.index', 'backups.*', 'backup', 'Backup'];
    }
    if (app(\App\Services\LocalAiAccess::class)->canManage($user)) {
        $items[] = ['master.local-ai', 'master.*', 'settings', 'Master'];
    }
@endphp
<nav class="mobile-dock" aria-label="Navegação móvel">
    @foreach($items as [$route, $patterns, $icon, $label])
        @php
            $current = request()->routeIs(...explode('|', $patterns));
        @endphp
        <a href="{{ route($route) }}" @if($current) aria-current="page" @endif>
            <span class="dock-icon">@include('icon', ['icon' => $icon])</span><span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
