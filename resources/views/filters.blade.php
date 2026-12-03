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
<form class="surface p-3 mb-4" method="get" @if($quickOnly) action="{{ route(auth()->user()->allows('tickets.all') ? 'tickets.all' : 'tickets.index') }}" @endif>
    @if(!$quickOnly && in_array(request("quick"), ["meus", "livres", "atrasados", "hoje", "hospedes"], true))
        <input type="hidden" name="quick" value="{{ request("quick") }}">
    @endif
    @include('search-composer', [
        'searchId' => 'filter-q',
        'searchLabel' => $isReportSearch ? 'Pesquisar em relatórios' : 'Pesquisa Rápida de Chamados',
        'searchHint' => $isReportSearch ? 'Sugestões de relatórios' : 'Sugestões de chamados',
        'searchPlaceholder' => $isReportSearch ? 'Filtre o relatório por protocolo, assunto ou local' : 'Protocolo, assunto ou palavra do relato',
        'searchValue' => is_string(request('q')) ? request('q') : '',
        'searchChoices' => $searchChoices,
    ])
    @unless($quickOnly)
    <details class="queue-filters mb-0" @if(request()->filled('closed_from') || request()->filled('closed_to')) open @endif>
    <summary>Filtro Avançado</summary>
    <div class="row g-2">
        @foreach(['sector_id'=>['Setor',$sectors], 'assignee_id'=>['Responsável',$employees], 'status'=>['Status',\App\Models\Ticket::statuses()], 'priority'=>['Prioridade',\App\Models\Ticket::PRIORITIES], 'area'=>['Área',\App\Models\Ticket::AREAS], 'occupancy'=>['Ocupação',\App\Models\Ticket::OCCUPANCY], 'important'=>['Importante',['1'=>'Sim','0'=>'Não']]] as $key => [$label,$options])
            <div class="col-6 col-md-3">
                <label for="filter-{{ $key }}" class="form-label">{{ $label }}</label>
                <select class="form-select" id="filter-{{ $key }}" name="{{ $key }}">
                    <option value="">{{ $key === 'status' && request()->routeIs('tickets.index') ? 'Pendentes' : 'Todos' }}</option>
                    @foreach($options as $value => $name)
                        <option value="{{ $value }}" @selected(is_scalar(request($key)) && (string) request($key) === (string) $value)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        @foreach(['location'=>['Local exato','text'], 'from'=>['Abertos a partir de','date'], 'to'=>['Abertos até','date'], 'closed_from'=>['Encerrados a partir de','date'], 'closed_to'=>['Encerrados até','date']] as $key => [$label,$type])
            <div class="col-6 col-md-3">
                <label for="filter-{{ $key }}" class="form-label">{{ $label }}</label>
                <input class="form-control" id="filter-{{ $key }}" name="{{ $key }}" type="{{ $type }}" value="{{ is_string(request($key)) ? request($key) : '' }}">
            </div>
        @endforeach
    </div>
    <button class="btn btn-outline-dark mt-3">Filtrar</button>
    <a class="btn btn-link mt-3" href="{{ url()->current() }}">Limpar</a>
    </details>
    @endunless
</form>
