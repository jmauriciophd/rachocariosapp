@extends('layout')
@section('title', 'Novo chamado')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/ticket-photos.css') }}?v=1">
<h1 class="h2 mb-3">Novo chamado</h1>
<div class="d-flex flex-wrap gap-2 mb-3" aria-label="Modo de cadastro">
    <button type="button" class="btn btn-outline-primary" id="mode-ai" aria-pressed="true">Com IA</button>
    <button type="button" class="btn btn-outline-primary" id="mode-manual" aria-pressed="false">Manual</button>
    <a class="btn btn-outline-primary" href="{{ route('mobile.create') }}">Chamados Off-line</a>
</div>
<section class="surface p-3 p-md-4 mb-3" id="ai-panel" data-url="{{ route('tickets.ai') }}">
    <label for="ai-input" class="form-label">Relato ou transcrição</label>
    <div class="position-relative">
        <textarea class="form-control pe-5" id="ai-input" rows="4" maxlength="2000" placeholder="Descreva o problema e indique o local." aria-describedby="ai-status"></textarea>
        <button type="button" id="generate-ticket" class="btn btn-primary rounded-circle position-absolute bottom-0 end-0 m-1 p-2 lh-1" aria-label="Gravar fala" title="Gravar fala" disabled>
            <span id="ai-mic-icon"><svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3z M5 11v1a7 7 0 0 0 14 0v-1 M12 19v3 M8 22h8"/></svg></span>
            <span id="ai-stop-icon" hidden><svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="6" width="12" height="12" rx="2"/></svg></span>
            <span id="ai-send-icon" hidden><svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5 M5 12l7-7 7 7"/></svg></span>
        </button>
    </div>
    <p id="ai-status" class="small mt-2 mb-0" role="status">Informe pelo menos 20 caracteres.</p>
</section>
<form id="ticket" data-review-form method="post" enctype="multipart/form-data" action="{{ route('tickets.store') }}" class="surface p-3 p-md-4">
    @csrf
    <h2 class="h5 mb-3">Dados do chamado</h2>
    <div class="row g-3">
        <div class="col-12">
            <label for="request_type_id" class="form-label">Tipo de solicitação</label>
            <select class="form-select" id="request_type_id" name="request_type_id" required>
                <option value="">Selecione</option>
                @foreach($types as $type)
                    <option value="{{ $type->id }}" @selected((string) old('request_type_id') === (string) $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
        </div>
        @if($locations->isNotEmpty())
            <div class="col-12">
                <label for="hotel_location_id" class="form-label">Local cadastrado</label>
                <select class="form-select" id="hotel_location_id" name="hotel_location_id">
                    <option value="">Informar local manualmente</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" data-area="{{ $location->area }}" data-name="{{ $location->name }}" @selected((string) old('hotel_location_id') === (string) $location->id)>
                            {{ $location->name }} · {{ \App\Models\HotelLocation::TYPES[$location->type][0] }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
        @foreach(['area' => ['Área', \App\Models\Ticket::AREAS], 'category' => ['Categoria', \App\Models\Ticket::categories()], 'priority' => ['Prioridade', \App\Models\Ticket::PRIORITIES], 'occupancy' => ['Ocupação da suíte', array_intersect_key(\App\Models\Ticket::OCCUPANCY, ['ocupado'=>1, 'livre'=>1])]] as $field => [$label, $options])
            @continue($field === 'priority' && !\App\Services\TicketPriority::canSet(auth()->user()))
            <div class="col-12 col-md-6" id="wrap-{{ $field }}">
                <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                <select class="form-select" id="{{ $field }}" name="{{ $field }}" @if($field !== 'occupancy') required @endif>
                    <option value="">Selecione</option>
                    @foreach($options as $key => $name)
                        <option value="{{ $key }}" @selected(old($field) === $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="col-md-6">
            <label for="location" class="form-label">Local</label>
            <input class="form-control" id="location" name="location" value="{{ old('location') }}" placeholder="Suíte 25" maxlength="100" required>
        </div>
        <div class="col-md-6">
            @include('ticket-attachment-field', ['allowsPhotos' => true, 'titleLabel' => 'Serviço solicitado', 'withSuggestions' => false])
        </div>
        <div class="col-12">
            <label for="description" class="form-label">Descrição</label>
            <textarea class="form-control" id="description" name="description" rows="3" maxlength="2000" required>{{ old('description') }}</textarea>
        </div>
        <div class="col-md-6">
            <label for="due_at" class="form-label">Prazo (opcional)</label>
            <input class="form-control" id="due_at" name="due_at" type="datetime-local" value="{{ old('due_at') }}">
        </div>
        @if(\App\Services\TicketPriority::canSet(auth()->user()))
            <div class="col-12 form-check ms-3">
                <input class="form-check-input" type="checkbox" name="important" id="important" value="1" @checked(old('important'))>
                <label class="form-check-label" for="important">Marcar como prioridade</label>
            </div>
        @endif
    </div>
    <button class="btn btn-primary mt-3">Registrar chamado</button>
</form>
@endsection
@section('scripts')
<script defer src="{{ asset('assets/ticket-photos.js') }}?v=3"></script>
<script src="{{ asset('assets/chamado.js') }}?v=2" defer></script>
@endsection
