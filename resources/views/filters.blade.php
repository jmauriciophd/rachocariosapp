@php($quickOnly = $quickOnly ?? false)
<form class="surface p-3 mb-4" method="get" @if($quickOnly) action="{{ route(auth()->user()->allows('tickets.all') ? 'tickets.all' : 'tickets.index') }}" @endif>
    @if(!$quickOnly && in_array(request("quick"), ["meus", "livres", "atrasados", "hoje", "hospedes"], true))
        <input type="hidden" name="quick" value="{{ request("quick") }}">
    @endif
    <div data-quick-search>
        <label for="filter-q" class="form-label">Pesquisa Rápida de Chamados</label>
        <div class="d-flex gap-2 mb-2">
            <input id="filter-q" name="q" type="search" maxlength="100" class="form-control" placeholder="Protocolo, assunto ou palavra do relato" value="{{ is_string(request('q')) ? request('q') : '' }}" aria-controls="quick-search-suggestions" aria-expanded="false" data-quick-query>
            <button class="btn btn-primary rounded-circle flex-shrink-0 p-2 lh-1" type="submit" title="Pesquisar chamados" aria-label="Pesquisar chamados">
                <svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5 M5 12l7-7 7 7"/></svg>
            </button>
        </div>
        <div id="quick-search-suggestions" data-quick-suggestions class="mb-2" hidden>
            <p class="small text-secondary mb-1">Sugestões de pesquisa</p>
            @foreach(['Ar-condicionado' => 'ar-condicionado', 'Vazamento' => 'vazamento', 'Iluminação' => 'iluminação', 'Cadastro de nomes' => 'nomes'] as $quickLabel => $quickTerm)
                <button type="button" class="btn btn-sm btn-outline-secondary me-1 mb-1" data-quick-term="{{ $quickTerm }}">{{ $quickLabel }}</button>
            @endforeach
            @if(!$quickOnly && isset($tickets))
                @foreach($tickets->getCollection()->take(3) as $suggestedTicket)
                    <button type="button" class="btn btn-sm btn-outline-secondary me-1 mb-1" data-quick-term="#{{ $suggestedTicket->id }}">#{{ $suggestedTicket->id }} · {{ \Illuminate\Support\Str::limit($suggestedTicket->title, 45) }}</button>
                @endforeach
            @endif
        </div>
    </div>
    @unless($quickOnly)
    <details class="queue-filters mb-0">
    <summary>Filtro Avançado</summary>
    <div class="row g-2">
        @foreach(['sector_id'=>['Setor',$sectors], 'assignee_id'=>['Responsável',$employees], 'status'=>['Status',\App\Models\Ticket::statuses()], 'priority'=>['Prioridade',\App\Models\Ticket::PRIORITIES], 'area'=>['Área',\App\Models\Ticket::AREAS], 'occupancy'=>['Ocupação',\App\Models\Ticket::OCCUPANCY], 'important'=>['Importante',['1'=>'Sim','0'=>'Não']]] as $key => [$label,$options])
            @continue($key === 'status' && request()->routeIs('tickets.approvals'))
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
        @foreach(['location'=>['Local exato','text'], 'from'=>['Abertos a partir de','date'], 'to'=>['Abertos até','date']] as $key => [$label,$type])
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
<script defer src="{{ asset('assets/ticket-quick-search.js') }}"></script>
