@extends('layout')
@section('title', 'Novo chamado')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/ticket-photos.css') }}?v=1">
<h1 class="h2 mb-3">Novo chamado</h1>
<form data-ticket-intake method="post" action="{{ route('tickets.intake.store') }}" enctype="multipart/form-data" class="surface p-3 p-md-4">
    @csrf
    @php($intakeAcceptsPhotos = auth()->user()->role !== 'recepcao')
    <div class="mb-3">
        @include('ticket-attachment-field', ['allowsPhotos' => $intakeAcceptsPhotos, 'titleLabel' => 'Título', 'withSuggestions' => true])
    </div>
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
    <button type="submit" class="btn btn-primary" data-note-fallback>Registrar</button>
    <a class="small" data-intake-offline hidden href="{{ route('mobile.create') }}">Sem conexão? Chamados Off-line</a>
    <noscript><a class="small ms-2" href="{{ route('mobile.create') }}">Chamados Off-line</a></noscript>
</form>
<script defer src="{{ asset('assets/ticket-note.js') }}?v=2"></script>
@if(auth()->user()->role !== 'recepcao')
    <script defer src="{{ asset('assets/ticket-photos.js') }}?v=3"></script>
@endif
@endsection
