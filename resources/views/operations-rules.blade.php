@extends('layout')
@section('title', 'Regras operacionais')
@section('content')
<h1 class="h2">Regras operacionais</h1>
@foreach(['categories' => 'Rótulos de categorias', 'status' => 'Rótulos de status', 'sla' => 'SLA por prioridade (horas)'] as $type => $title)
    @continue(!auth()->user()->allows('settings.'.$type))
    <section class="surface p-3 mb-3">
        <h2 class="h5">{{ $title }}</h2>
        <form method="post" action="{{ route('operations.rules.save', $type) }}" class="row g-2">
            @csrf
            @php($current = \App\Services\Operations::rules($type))
            @foreach($defaults[$type] as $key => $label)
                <label class="col-sm-6">
                    {{ $type === 'sla' ? \App\Models\Ticket::PRIORITIES[$key] : $label }}
                    <input class="form-control" name="settings[{{ $key }}]" type="{{ $type === 'sla' ? 'number' : 'text' }}"
                           value="{{ $current[$key] ?? $label }}" @if($type === 'sla') min="1" max="8760" @else maxlength="70" required @endif>
                </label>
            @endforeach
            <div><button class="btn btn-primary">Salvar</button></div>
        </form>
    </section>
@endforeach
@endsection
