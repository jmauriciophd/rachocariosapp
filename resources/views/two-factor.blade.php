@extends('layout')
@section('title', 'Verificação em duas etapas')
@section('public')
<main class="guest-shell surface p-4">
    <h1 class="h3">Verificação em duas etapas</h1>
    @include('feedback')
    @if($secret)
        <p>Cadastre esta chave no aplicativo autenticador como código baseado em tempo.</p>
        <p class="text-break"><code>{{ $secret }}</code></p>
    @endif
    <form method="post" action="{{ route('rancho.2fa.verify') }}">
        @csrf
        <label for="code">Código de 6 dígitos</label>
        <input id="code" name="code" class="form-control mb-3" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" required>
        <button class="btn btn-primary">Confirmar</button>
    </form>
    <form method="post" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn btn-outline-primary">Sair</button></form>
</main>
@endsection
