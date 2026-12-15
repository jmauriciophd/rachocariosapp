@php
    $quickOnly = $quickOnly ?? false;
    $externalSearch = $externalSearch ?? false;
    $filterFields = ['sector_id', 'assignee_id', 'status', 'priority', 'area', 'occupancy', 'important', 'location', 'from', 'to', 'closed_from', 'closed_to'];
    $activeFilters = count(array_filter($filterFields, fn ($field) => request()->filled($field)));
@endphp
<form class="{{ $externalSearch ? 'rancho-filter-form mb-3' : 'surface p-3 mb-3' }}" method="get" @if($externalSearch) id="ticket-filters-form" @endif @if($quickOnly) action="{{ route(auth()->user()->allows('tickets.all') ? 'tickets.all' : 'tickets.index') }}" @endif>
    @if(!$quickOnly && in_array(request("quick"), ["meus", "livres", "atrasados", "atencao", "hoje", "hospedes"], true))
        <input type="hidden" name="quick" value="{{ request("quick") }}">
    @endif
    @unless($externalSearch)
        @include('ticket-search', ['searchCompact' => true])
    @endunless
    @unless($quickOnly)
    <details class="queue-filters mb-0" @if(!$externalSearch && $activeFilters) open @endif>
    <summary>@include('icon', ['icon' => 'filter']) Filtrar @if($activeFilters)<span class="rancho-filter-count">{{ $activeFilters }}</span>@endif</summary>
    <div class="surface p-3 rancho-filter-fields">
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
    </div>
    </details>
    @endunless
</form>
