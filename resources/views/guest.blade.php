@extends('layout')
@section('title', 'Solicitar atendimento')
@section('bodyClass', 'guest-page')
@section('public')
<main class="guest-shell">
    <div class="guest-brand">@include('rancho-mark')</div>
    <section class="surface p-4">
        <span class="tag">@include('icon', ['icon' => 'room']) {{ $location->name }}</span>
        <h1 class="h2 mt-3">Solicitar atendimento</h1>
        <p class="small text-secondary">Os pedidos de hóspedes são registrados com prioridade alta.</p>
        @include('feedback')
        @if(session('guest_protocol.location_id') === $location->id)
            <div class="alert alert-success mt-3" role="status">
                <strong>Solicitação recebida.</strong> Seu protocolo é #{{ session('guest_protocol.id') }}.
            </div>
            <a href="{{ request()->fullUrl() }}" class="btn btn-outline-primary">Fazer outra solicitação</a>
        @else
            <div class="alert alert-success mt-3" role="status" id="guest-confirmation" tabindex="-1" hidden>
                <p id="guest-protocol" class="mb-2"></p>
                <a href="{{ request()->fullUrl() }}" class="btn btn-outline-primary">Fazer outra solicitação</a>
            </div>
            <form id="guest-form" method="post" action="{{ $formUrl }}" enctype="multipart/form-data" class="d-grid gap-3 mt-3">
                @csrf
                <div><label class="form-label" for="guest_name">Seu nome</label>
                    <input id="guest_name" class="form-control" name="guest_name" value="{{ old('guest_name') }}" maxlength="100" autocomplete="name" required></div>
                <div><label class="form-label" for="request_type_id">O que você precisa?</label>
                    <select id="request_type_id" class="form-select" name="request_type_id" required>
                        <option value="">Selecione</option>
                        @foreach($types as $type)<option value="{{ $type->id }}" @selected((string) old('request_type_id') === (string) $type->id)>{{ $type->name }}</option>@endforeach
                    </select></div>
                <div><label class="form-label" for="description">Descreva o pedido</label>
                    <textarea id="description" class="form-control" name="description" rows="4" maxlength="2000" required>{{ old('description') }}</textarea></div>
                <div><label class="form-label" for="photo">Foto opcional <small>(até 5 MB)</small></label>
                    <input id="photo" class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></div>
                <button class="btn btn-primary">Enviar solicitação</button>
                <div role="alert" id="guest-error" class="text-danger"></div>
                <p class="small text-secondary mb-0">Aguarde a confirmação com o número do protocolo.</p>
            </form>
        @endif
    </section>
</main>
@endsection
@section('scripts')
<script src="{{ asset('assets/hospede.js') }}" defer></script>
@endsection
