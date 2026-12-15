<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#204b42">
    <title>Sua sessão expirou · Rancho dos Canários</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/hotel.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/logo-rancho-completa.css') }}">
</head>
<body class="login-page">
<main class="login-shell" aria-labelledby="session-title">
    <section class="login-scene" aria-label="Rancho dos Canários">
        <div class="scene-caption">
            @include('rancho-mark')
        </div>
    </section>
    <section class="login-form-panel">
        <div class="login-form">
            <h1 id="session-title" class="h2 mb-3">Sua sessão expirou</h1>
            <p class="text-secondary mb-2">Por segurança, volte à tela de login e digite seus dados novamente.</p>
            <p class="text-secondary mb-4">Você não precisa limpar o cache.</p>
            <div class="d-grid">
                <a class="btn btn-primary" href="{{ route('login') }}">Voltar para o login</a>
            </div>
        </div>
    </section>
</main>
</body>
</html>
