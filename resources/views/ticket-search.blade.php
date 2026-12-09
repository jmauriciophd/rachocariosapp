@php
    $quickOnly = $quickOnly ?? false;
    $isReportSearch = request()->routeIs('tickets.report');
    $searchChoices = $isReportSearch ? [
        ['Atrasados', null, route('tickets.report', ['quick' => 'atrasados'])],
        ['Abertos hoje', null, route('tickets.report', ['quick' => 'hoje'])],
        ['Em andamento', null, route('tickets.report', ['status' => 'andamento'])],
        ['Concluídos', null, route('tickets.report', ['status' => 'concluida'])],
        ['Tempo por funcionário', null, '#report-hours'],
    ] : [
        ['Ar-condicionado', 'ar-condicionado', null],
        ['Vazamento', 'vazamento', null],
        ['Iluminação', 'iluminação', null],
        ['Cadastro de nomes', 'nomes', null],
    ];
    if (!$isReportSearch && !$quickOnly && isset($tickets)) {
        foreach ($tickets->getCollection()->take(3) as $suggestedTicket) {
            $searchChoices[] = ['#'.$suggestedTicket->id.' · '.\Illuminate\Support\Str::limit($suggestedTicket->title, 45), '#'.$suggestedTicket->id, null];
        }
    }
@endphp
@include('search-composer', [
    'searchId' => 'filter-q',
    'searchLabel' => $isReportSearch ? 'Pesquisar em relatórios' : 'Pesquisa Rápida de Chamados',
    'searchHint' => $isReportSearch ? 'Sugestões de relatórios' : 'Sugestões de chamados',
    'searchPlaceholder' => $isReportSearch ? 'Protocolo, assunto ou local' : 'Protocolo, assunto ou relato',
    'searchValue' => is_string(request('q')) ? request('q') : '',
    'searchChoices' => $searchChoices,
    'searchFormId' => $searchFormId ?? null,
    'searchCompact' => $searchCompact ?? false,
])
