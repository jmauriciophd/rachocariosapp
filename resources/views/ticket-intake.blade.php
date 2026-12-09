@extends('layout')
@section('title', 'Novo chamado')
@section('content')
<h1 class="h2 mb-3">Novo chamado</h1>
<form data-ticket-intake method="post" action="{{ route('tickets.intake.store') }}" enctype="multipart/form-data" class="surface p-3 p-md-4">
    @csrf
    <label class="form-label" for="title">Título</label>
    <input class="form-control mb-3" id="title" name="title" value="{{ old('title') }}" maxlength="150" aria-controls="intake-title-suggestions" aria-expanded="false" autocomplete="off" required>
    <div id="intake-title-suggestions" data-intake-suggestions hidden class="mb-3">
        <p class="small text-secondary mb-1">Sugestões de título</p>
        @foreach([
            'Ar-condicionado não gela' => 'O ar-condicionado não está resfriando.',
            'Vazamento de água' => 'Foi identificado um vazamento de água.',
            'Lâmpada não acende' => 'A lâmpada não acende.',
            'Tomada sem energia' => 'A tomada está sem energia.',
            'Porta com dificuldade para fechar' => 'A porta está com dificuldade para fechar.',
        ] as $suggestionTitle => $suggestionDescription)
            <button type="button" class="btn btn-sm btn-outline-secondary me-1 mb-1" data-intake-title="{{ $suggestionTitle }}" data-intake-description="{{ $suggestionDescription }}">{{ $suggestionTitle }}</button>
        @endforeach
    </div>
    <label class="form-label" for="description">Descrição</label>
    <div class="position-relative mb-2">
        <textarea class="form-control pe-5" id="description" name="description" maxlength="2000" rows="5" placeholder="Conte onde aconteceu e descreva o problema." required>{{ old('description') }}</textarea>
        <button @if(!app(\App\Services\LocalAiAccess::class)->enabled()) data-manual-only @endif class="btn btn-outline-secondary rounded-circle position-absolute bottom-0 end-0 m-1 p-2 lh-1" type="button" data-note-action data-note-submit="Registrar" aria-label="Ditar relato" hidden>
            <span data-note-mic><svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15a3 3 0 0 0 3-3V6a3 3 0 0 0-6 0v6a3 3 0 0 0 3 3z M5 11v1a7 7 0 0 0 14 0v-1 M12 19v3 M8 22h8"/></svg></span>
            <span data-note-arrow hidden><svg width="24" height="24" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5 M5 12l7-7 7 7"/></svg></span>
        </button>
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary mb-2" data-intake-description hidden>Usar sugestão de descrição</button>
    <p class="small text-secondary mb-2" data-note-status role="status"></p>
    @if(auth()->user()->role !== 'recepcao')
        <fieldset class="mb-3" data-ticket-photos>
            <legend class="form-label fs-6">Fotos <span class="text-secondary fw-normal">(opcional)</span></legend>
            <p id="intake-photo-rules" class="form-text mt-0">Até 5 fotos em JPG, PNG ou WebP, de até 5 MB cada.</p>
            <div data-photo-native>
                <label class="form-label" for="intake-photos">Selecionar fotos</label>
                <input class="form-control" type="file" id="intake-photos" name="photos[]" accept="image/jpeg,image/png,image/webp" aria-describedby="intake-photo-rules" multiple>
            </div>
            <div data-photo-tools hidden>
                <input type="file" data-photo-camera accept="image/jpeg,image/png,image/webp" capture="environment" hidden>
                <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2" data-photo-toggle aria-expanded="false" aria-controls="intake-photo-options">
                    <svg width="20" height="20" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21.4 11.6 12 21a5.2 5.2 0 0 1-7.4-7.4L15 3.2a3.5 3.5 0 0 1 5 5L9.6 18.6a1.8 1.8 0 0 1-2.5-2.5l9.5-9.5"/></svg>
                    Anexar fotos
                </button>
                <div id="intake-photo-options" class="mt-2" data-photo-options hidden>
                    <button type="button" class="btn btn-outline-primary mb-1" data-photo-source="camera">Tirar foto</button>
                    <button type="button" class="btn btn-outline-primary mb-1" data-photo-source="gallery">Abrir galeria</button>
                </div>
                <p class="form-text mt-2 mb-1" data-photo-status role="status">0 de 5 fotos selecionadas.</p>
                <p class="small text-danger mb-1" data-photo-error role="alert" hidden></p>
                <ul class="row g-2 list-unstyled mt-1" data-photo-previews aria-label="Prévia das fotos selecionadas" hidden></ul>
            </div>
        </fieldset>
    @endif
    <button type="submit" class="btn btn-primary" data-note-fallback>Registrar</button>
    <a class="small" data-intake-offline hidden href="{{ route('mobile.create') }}">Sem conexão? Abrir cadastro offline</a>
    <noscript><a class="small ms-2" href="{{ route('mobile.create') }}">Cadastro offline</a></noscript>
</form>
<script defer src="{{ asset('assets/ticket-note.js') }}?v=2"></script>
@if(auth()->user()->role !== 'recepcao')
    <script defer src="{{ asset('assets/ticket-photos.js') }}?v=1"></script>
@endif
@endsection
