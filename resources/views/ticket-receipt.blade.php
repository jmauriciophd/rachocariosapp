@extends('layout')
@section('title', 'Protocolo do chamado')
@section('content')
<h1 class="h2">Protocolo #{{ $ticket->id }}</h1>
<section class="surface p-3">
    <p class="fw-semibold">{{ $ticket->title }}</p>
    <p>Solicitação registrada em {{ $ticket->created_at->format('d/m/Y H:i') }}.</p>
    <a class="btn btn-primary" href="{{ route('assistant.index') }}">Voltar ao Atendente IA</a>
</section>
@endsection
