@extends('layout')
@section('title', 'Novo chamado')
@section('content')
<h1 class="h2 mb-3">Novo chamado</h1>
<div class="d-flex flex-wrap gap-2 mb-3" aria-label="Modo de cadastro">
    <button type="button" class="btn btn-outline-primary" id="mode-ai" aria-pressed="true">Com IA</button>
    <button type="button" class="btn btn-outline-primary" id="mode-manual" aria-pressed="false">Manual</button>
    <a class="btn btn-outline-primary" href="{{ route('mobile.create') }}">Cadastro offline</a>
</div>
<section class="surface p-3 p-md-4 mb-3" id="ai-panel" data-url="{{ route('tickets.ai') }}">
    <label for="ai-input" class="form-label">Relato ou transcrição</label>
    <textarea class="form-control mb-2" id="ai-input" rows="4" maxlength="2000" placeholder="Descreva o problema e indique o local."></textarea>
    <div class="d-flex gap-2 flex-wrap">
        <button type="button" id="record" class="btn btn-outline-dark">@include('icon', ['icon' => 'mic']) Gravar fala</button>
        <button type="button" id="stop" class="btn btn-outline-dark" disabled>Parar</button>
        <button type="button" id="generate-ticket" class="btn btn-primary" disabled>Gerar chamado</button>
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
            <label for="title" class="form-label">Serviço solicitado</label>
            <input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="150" required>
        </div>
        <div class="col-12">
            <label for="description" class="form-label">Descrição</label>
            <textarea class="form-control" id="description" name="description" rows="3" maxlength="2000" required>{{ old('description') }}</textarea>
        </div>
        <div class="col-md-6">
            <label for="due_at" class="form-label">Prazo (opcional)</label>
            <input class="form-control" id="due_at" name="due_at" type="datetime-local" value="{{ old('due_at') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="photo">Foto opcional (até 5 MB)</label>
            <input class="form-control" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="col-12 form-check ms-3">
            <input class="form-check-input" type="checkbox" name="important" id="important" value="1" @checked(old('important'))>
            <label class="form-check-label" for="important">Importante</label>
        </div>
    </div>
    <button class="btn btn-primary mt-3">Registrar chamado</button>
</form>
@endsection
@section('scripts')
<script src="{{ asset('assets/chamado.js') }}" defer></script>
@endsection
