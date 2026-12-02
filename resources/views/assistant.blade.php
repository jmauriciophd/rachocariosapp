@extends('layout')
@section('title', 'Atendente IA')
@section('content')
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div><h1 class="h2 mb-1">Atendente IA</h1><p class="mb-0 text-secondary">Abra e consulte chamados, registre andamentos e busque procedimentos.</p></div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('assistant.index') }}">Nova conversa</a>
        <a class="btn btn-outline-primary" href="{{ route('knowledge.index') }}">Procedimentos</a>
        @if(auth()->user()->isAdmin() && auth()->user()->allows('reports.dashboard'))
            <a class="btn btn-outline-primary" href="{{ route('assistant.dashboard') }}">Indicadores e provedores</a>
        @endif
    </div>
</div>
<div class="row g-3">
    <aside class="col-lg-3">
        <div class="surface p-3">
            <h2 class="h6">Conversas recentes</h2>
            <ul class="list-unstyled mb-0">
                @forelse($conversations as $item)
                    <li class="mb-2"><a href="{{ route('assistant.index', ['conversation' => $item->conversation_id]) }}"
                        @if($conversation === $item->conversation_id) aria-current="page" @endif>
                        {{ \Illuminate\Support\Carbon::parse($item->last_message)->format('d/m/Y H:i') }}</a></li>
                @empty<li class="text-secondary">Nenhuma conversa.</li>@endforelse
            </ul>
        </div>
    </aside>
    <div class="col-lg-9">
        <p class="alert alert-warning" id="assistant-contingency" hidden>O assistente inteligente está temporariamente indisponível. Utilize o modo manual para continuar suas atividades.</p>
        @foreach($turns as $turn)
            <article class="surface p-3 mb-3" id="turno-{{ $turn->id }}">
                <p class="mb-1 small text-secondary">{{ $turn->created_at->format('d/m/Y H:i') }}</p>
                <p class="fw-semibold notes">{{ $turn->question }}</p>
                <p class="notes">{{ $turn->answer }}</p>
                @foreach($turn->results ?? [] as $item)
                    @if(isset($item['protocol']) && $visible->has($item['protocol']))
                        <div class="border rounded p-2 mb-2">
                            <a href="{{ route('tickets.show', $item['protocol']) }}">#{{ $item['protocol'] }} · {{ $item['title'] }}</a>
                            <div>{{ $item['status'] }} · {{ $item['priority'] }} · {{ $item['assignee'] ?: 'Sem responsável' }}</div>
                            <small>Aberto em {{ $item['opened'] }} · Prazo {{ $item['deadline'] ?: 'a definir' }} · Atualizado em {{ $item['updated'] }}</small>
                        </div>
                    @elseif(isset($item['id']) && $published->has($item['id']))
                        <div class="border rounded p-2 mb-2">
                            <a href="{{ route('knowledge.index', ['q' => $item['title']]) }}">{{ $item['title'] }}</a>
                            <div class="notes">{{ $item['excerpt'] }}</div>
                        </div>
                    @endif
                @endforeach
                @if($turn->outcome === 'pending' && $turn->created_at->gt(now()->subHour()) && (!$turn->ticket_id || $visible->has($turn->ticket_id)))
                    <form method="post" action="{{ route('assistant.confirm', $turn) }}" class="border rounded p-3">@csrf
                        @php($draft = $turn->pending_action)
                        @if($draft['action'] === 'open')
                            <details open class="mb-2"><summary>Editar rascunho</summary>
                            <label class="d-block mb-2">Título<input class="form-control" name="title" maxlength="150" value="{{ $draft['title'] }}" required></label>
                            <label class="d-block mb-2">Descrição<textarea class="form-control" name="description" maxlength="2000" required>{{ $draft['description'] }}</textarea></label></details>
                        @elseif($draft['action'] === 'anotar')
                            <label class="d-block mb-2">Andamento<textarea class="form-control" name="note" maxlength="2000" required>{{ $draft['note'] }}</textarea></label>
                        @endif
                        <button class="btn btn-primary" name="choice" value="confirm">Confirmar</button>
                        <button class="btn btn-outline-secondary" name="choice" value="cancel" formnovalidate>Cancelar</button>
                    </form>
                @elseif($turn->outcome === 'executed' && $turn->ticket_id && ($visible->has($turn->ticket_id) || $turn->tool === 'open_ticket'))
                    <a class="btn btn-outline-primary" href="{{ route($visible->has($turn->ticket_id) ? 'tickets.show' : 'tickets.receipt', $turn->ticket_id) }}">Ver protocolo #{{ $turn->ticket_id }}</a>
                @endif
                <form method="post" action="{{ route('assistant.rate', $turn) }}" class="d-flex flex-wrap gap-2 align-items-end mt-3">@csrf
                    <label>Seu atendimento
                        <select class="form-select form-select-sm" name="rating">
                            @for($number = 1; $number <= 5; $number++)<option @selected(($turn->rating ?? 5) === $number)>{{ $number }}</option>@endfor
                        </select>
                    </label>
                    <button class="btn btn-sm btn-outline-secondary">Avaliar</button>
                </form>
            </article>
        @endforeach
        <form method="post" enctype="multipart/form-data" action="{{ route('assistant.message') }}" class="surface p-3" id="assistant-chat">
            @csrf
            <input type="hidden" name="conversation" value="{{ $conversation }}">
            @if(!in_array($settings->provider, ['manual','ollama']))<p class="small text-secondary">A descrição de uma nova solicitação pode ser enviada ao provedor externo selecionado para gerar o rascunho.</p>@endif
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach(['Abrir um chamado', 'Mostre meus chamados abertos', 'Qual a situação do protocolo ', 'Como solicitar manutenção?'] as $suggestion)
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-suggestion="{{ $suggestion }}">{{ $suggestion }}</button>
                @endforeach
            </div>
            <div class="row g-2 mb-3">
                <label class="col-sm-6">Ação
                    <select class="form-select" name="intent">
                        @foreach(['auto' => 'Detectar automaticamente', 'open' => 'Abrir chamado', 'lookup' => 'Consultar protocolo', 'mine' => 'Meus chamados', 'note' => 'Registrar andamento', 'close' => 'Encerrar', 'knowledge' => 'Buscar procedimentos'] as $key => $label)
                            <option value="{{ $key }}" @selected(old('intent') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="col-sm-6">Protocolo, se aplicável<input class="form-control" type="number" name="protocol" min="1" value="{{ old('protocol') }}"></label>
            </div>
            <label class="d-block mb-3">Mensagem<textarea class="form-control" name="message" id="assistant-message" maxlength="2000" rows="4" required>{{ old('message') }}</textarea></label>
            <div class="row g-2 mb-3">
                @if(auth()->user()->role !== 'recepcao')
                    <label class="col-sm-6">Foto do novo chamado<input class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                @endif
                <label class="col-sm-6">Documento para leitura<input class="form-control" type="file" name="document" accept=".pdf,.docx,.xlsx,.txt,.csv"></label>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-primary">Enviar</button>
                <button type="button" class="btn btn-outline-primary" id="assistant-record" hidden>Ditado por voz</button>
                <a class="btn btn-outline-primary" href="{{ route('tickets.intake') }}">Abrir manualmente</a>
            </div>
            <p class="small mt-2 mb-0 text-secondary" id="assistant-voice-status" role="status"></p>
        </form>
    </div>
</div>
@endsection
@section('scripts')
<script defer src="{{ asset('assets/assistant.js') }}"></script>
@endsection
