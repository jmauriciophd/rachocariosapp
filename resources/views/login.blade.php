@extends('layout')
@section('title', 'Entrar')
@section('bodyClass', 'login-page')
@section('public')
<main class="login-shell">
    <section class="login-scene">
        <div class="scene-caption">
            @include('rancho-mark')
        </div>
    </section>
    <section class="login-form-panel">
        <div class="login-form">
            <h1 class="h2 mb-2">Acesso da equipe</h1>
            <p class="text-secondary mb-4">Entre com a sua conta para acompanhar os chamados.</p>
            @include('feedback')
            @include('license-warning')
            <form method="post" action="{{ route('login.store') }}" class="d-grid gap-3">
                @csrf
                <div><label for="email" class="form-label">E-mail</label>
                    <input id="email" name="email" type="email" class="form-control" value="{{ old('email') }}" autocomplete="username" required></div>
                <div><label for="password" class="form-label">Senha</label>
                    <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required></div>
                <button class="btn btn-primary mt-2">Entrar</button>
                <a class="btn btn-outline-primary" href="{{ route('mobile.login') }}">Cadastro offline</a>
            </form>
        </div>
    </section>
</main>
@endsection
