@php
    $shortcuts = [
        ['Aguardando','clock',['status' => 'aguardando']],
        ['Em andamento','list',['status' => 'andamento']],
        ['Para aprovação','check',['status' => 'resolvida']],
        ['Meus chamados','person',['quick' => 'meus']],
        ['Sem responsável','inbox',['quick' => 'livres']],
        ['Atrasados','alert',['quick' => 'atrasados']],
        ['Abertos hoje','calendar',['quick' => 'hoje']],
        ['Hóspedes','room',['quick' => 'hospedes']],
    ];
    $activeShortcut = collect($shortcuts)->first(fn ($shortcut) =>
        collect($shortcut[2])->every(fn ($value, $key) => request($key) === $value)
    );
@endphp
<section class="mobile-queue" aria-labelledby="mobile-queue-title">
    <div class="queue-hero">
        <h1 id="mobile-queue-title">Chamados</h1>
        <div class="queue-summary">
            <span><strong>{{ $counts->sum() }}</strong> Pendentes</span>
            <span><strong>{{ $tickets->total() }}</strong> Na seleção</span>
        </div>
    </div>
    <div class="shortcut-panel">
        <div class="shortcuts">
            @foreach($shortcuts as [$label, $icon, $query])
                <a class="shortcut" href="{{ route('tickets.index', $query) }}#resultados" @if(($activeShortcut[2] ?? null) === $query) aria-current="true" @endif>
                    <span class="shortcut-icon">@include('icon', ['icon' => $icon])</span>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
            <a class="shortcut shortcut-new" href="{{ route('tickets.create') }}">
                <span class="shortcut-icon">@include('icon', ['icon' => 'plus'])</span><span>Novo chamado</span>
            </a>
        </div>
        @if($activeShortcut)
            <div class="shortcut-selection"><strong>{{ $activeShortcut[0] }}</strong><a href="{{ route('tickets.index') }}">Limpar seleção</a></div>
        @endif
    </div>
</section>
