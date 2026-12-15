<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistema indisponível · Rancho dos Canários</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap.min.css') }}">
</head>
<body>
    <main class="container py-5">
        <h1>{{ $message ? 'Sistema bloqueado' : 'Licença do sistema' }}</h1>
        @if($message)<p class="alert alert-danger">{{ $message }}</p>@endif
        @include('feedback')
        <form action="{{ route('licenca.renovar') }}" method="post">
            @csrf
            <h2 class="h4">Renovar licença</h2>
            <label class="form-label" for="codigo-licenca">Código enviado pelo fornecedor</label>
            <textarea class="form-control mb-3" id="codigo-licenca" name="codigo_licenca" rows="3" maxlength="8192" required></textarea>
            <button class="btn btn-primary">Ativar licença</button>
        </form>
        <p class="mt-3"><a href="{{ route('mobile.login') }}">Chamados Off-line</a> · <a href="{{ route('login') }}">Acesso da equipe</a> · <a href="{{ route('mobile.setup') }}">Guia e certificado</a></p>
    </main>
</body>
</html>
