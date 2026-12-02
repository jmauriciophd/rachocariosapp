<form class="surface p-3 mb-4" method="get">
    @if(in_array(request("quick"), ["meus", "livres", "atrasados", "hoje", "hospedes"], true))
        <input type="hidden" name="quick" value="{{ request("quick") }}">
    @endif
    <label for="filter-q" class="form-label">Pesquisa Rápida de Chamados</label>
    <div class="d-flex gap-2 mb-2">
        <input id="filter-q" name="q" type="search" maxlength="100" class="form-control" placeholder="Número, título ou local" value="{{ is_string(request('q')) ? request('q') : '' }}">
        <button class="btn btn-primary">Pesquisar</button>
    </div>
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
</form>
