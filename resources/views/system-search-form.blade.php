<form class="{{ !empty($systemSearchCompact) ? 'rancho-query-search' : 'surface p-3 mb-3' }}" action="{{ route('admin.search') }}" method="get">
    @php
        $systemChoices = [
            ['Chamados', 'chamados', null],
            ['Procedimentos', 'procedimentos', null],
            ['Notificações', 'notificações', null],
        ];
        if (app(\App\Services\LocalAiAccess::class)->enabled()) {
            $systemChoices[] = ['Atendente IA', 'atendente ia', null];
        }
        if (auth()->user()->allows('tickets.create') && auth()->user()->role !== 'tecnico') {
            array_unshift($systemChoices, ['Abrir chamado', 'abra um chamado', null]);
        }
        if (auth()->user()->allows('reports.read')) $systemChoices[] = ['Relatórios', 'relatórios', null];
        if (auth()->user()->allows('backup.manage')) $systemChoices[] = ['Backup', 'backup', null];
        if (auth()->user()->canAccessRegistry()) $systemChoices[] = ['Cadastros', 'cadastros', null];
    @endphp
    @include('search-composer', [
        'searchId' => 'system-q',
        'searchLabel' => 'Pesquisar no Rancho',
        'searchHint' => 'Sugestões de áreas do sistema',
        'searchPlaceholder' => 'Chamado, procedimento ou área',
        'searchValue' => $systemSearchTerm,
        'searchChoices' => $systemChoices,
        'searchCompact' => $systemSearchCompact ?? false,
    ])
</form>
