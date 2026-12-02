@extends('layout')
@section('title', 'Novo chamado')
@section('content')
<h1 class="h2 mb-3">Novo chamado</h1>
<form method="post" action="{{ route('tickets.intake.store') }}" class="surface p-3 p-md-4">
    @csrf
    <label class="form-label" for="title">Título</label>
    <input class="form-control mb-3" id="title" name="title" value="{{ old('title') }}" maxlength="150" required>
    <label class="form-label" for="description">Descrição</label>
    <textarea class="form-control mb-3" id="description" name="description" maxlength="2000" rows="5" required>{{ old('description') }}</textarea>
    <button class="btn btn-primary">Enviar para triagem</button>
    <a class="btn btn-outline-primary" href="{{ route('mobile.create') }}">Cadastro offline</a>
</form>
@endsection
