@extends('layout')

@section('title', 'Backup e restauração')

@section('content')
<div class="page-header mb-3">
    <div>
        <h1>Backup e restauração</h1>
        <p>Faça cópias do banco do Rancho e teste a recuperação sem substituir o banco em uso.</p>
    </div>
</div>

<section class="panel p-3 mb-3" aria-labelledby="backup-now">
    <h2 id="backup-now" class="h5">@include('icon', ['icon' => 'backup']) Criar backup agora</h2>
    <p>O arquivo é salvo no servidor, na pasta <strong>{{ $settings['folder'] === '' ? 'padrão do Rancho' : $settings['folder'] }}</strong>. Não inclui fotos, anexos nem as configurações do servidor.</p>
    <form method="post" action="{{ route('backups.create') }}">
        @csrf
        <button class="btn btn-primary">Criar backup agora</button>
    </form>
</section>

<section class="panel p-3 mb-3" aria-labelledby="backup-routine">
    <h2 id="backup-routine" class="h5">@include('icon', ['icon' => 'clock']) Rotina automática</h2>
    <p>Para executar diariamente, o agendador do servidor precisa estar ativo. O horário segue Brasília.</p>
    <form method="post" action="{{ route('backups.settings') }}" class="row g-3 align-items-end">
        @csrf
        <label class="col-md-4 form-label" for="backup-automatic">Cópia diária
            <select class="form-select" name="automatic" id="backup-automatic">
                <option value="0" @selected((string) old('automatic', (int) $settings['automatic']) === '0')>Desativada</option>
                <option value="1" @selected((string) old('automatic', (int) $settings['automatic']) === '1')>Ativada</option>
            </select>
        </label>
        <label class="col-md-3 form-label" for="backup-time">Horário
            <input class="form-control" type="time" name="time" id="backup-time" value="{{ old('time', $settings['time']) }}" required>
        </label>
        <label class="col-md-5 form-label" for="backup-folder">Subpasta (opcional)
            <input class="form-control" name="folder" id="backup-folder" maxlength="48" pattern="[a-zA-Z0-9][a-zA-Z0-9_\-]*" value="{{ old('folder', $settings['folder']) }}" aria-describedby="backup-folder-help">
        </label>
        <div class="col-12">
            <p class="small" id="backup-folder-help">Deixe vazio para usar a pasta padrão. Use letras sem acento, números, hífen ou sublinhado. O Rancho cria a subpasta no servidor quando ela for usada.</p>
            <button class="btn btn-primary">Salvar configuração</button>
        </div>
    </form>
    <p class="mt-3 mb-0">
        Último backup automático:
        {{ $settings['last_auto_success'] ? \Carbon\CarbonImmutable::parse($settings['last_auto_success'])->format('d/m/Y') : 'ainda não executado com sucesso' }}.
        @if ($settings['last_auto_failed']) A última tentativa falhou. Verifique o banco e o agendador do servidor. @endif
    </p>
</section>

<section class="panel p-3 mb-3" aria-labelledby="backup-restore">
    <header class="rancho-query-header mb-3">
        <h2 id="backup-restore" class="h5 mb-0 rancho-query-title">Cópias salvas e restauração</h2>
        <form method="get" action="{{ route('backups.index') }}" class="rancho-query-search">
            @include('search-composer', [
                'searchId' => 'backup-browse',
                'searchName' => 'pasta',
                'searchLabel' => 'Consultar pasta',
                'searchPlaceholder' => 'Subpasta de backup',
                'searchMax' => 48,
                'searchPattern' => '[a-zA-Z0-9][a-zA-Z0-9_\-]*',
                'searchValue' => $folder,
                'searchCompact' => true,
            ])
        </form>
    </header>
    @if ($error)
        <p class="alert alert-warning" role="status">{{ $error }}</p>
    @elseif (!$copies)
        <p class="mb-0">Ainda não há backups nessa pasta.</p>
    @else
        <ul class="list-group mb-3">
            @foreach (array_slice($copies, 0, 25) as $copy)
                <li class="list-group-item text-break">
                    <strong>{{ $copy['file'] }}</strong><br>
                    <small>{{ \Carbon\CarbonImmutable::parse($copy['created_at'])->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }} · {{ number_format($copy['size'] / 1024, 1, ',', '.') }} KB</small>
                </li>
            @endforeach
        </ul>
        @if (count($copies) > 25)<p class="small">Mostrando as 25 cópias mais recentes desta pasta.</p>@endif
        @if ($restoreReady)
            <form method="post" action="{{ route('backups.restore') }}">
                @csrf
                <input type="hidden" name="folder" value="{{ $folder }}">
                <p>Destino autorizado: <strong>{{ $restoreTarget }}</strong>. Deve estar vazio. O banco atual não é alterado e o sistema não muda para o banco recuperado.</p>
                <div class="row g-3 mb-3">
                    <label class="col-md-5 form-label" for="backup-copy">Cópia a restaurar
                        <select class="form-select" id="backup-copy" name="file" required>
                            <option value="">Escolha o arquivo</option>
                            @foreach (array_slice($copies, 0, 25) as $copy)<option value="{{ $copy['file'] }}">{{ $copy['file'] }}</option>@endforeach
                        </select>
                    </label>
                    <label class="col-md-4 form-label" for="backup-confirm">Digite o nome do banco de destino
                        <input class="form-control" name="target_confirmation" id="backup-confirm" maxlength="64" autocomplete="off" required>
                    </label>
                    <label class="col-md-3 form-label" for="backup-password">Sua senha
                        <input class="form-control" type="password" name="password" id="backup-password" maxlength="255" autocomplete="current-password" required>
                    </label>
                </div>
                <button class="btn btn-outline-primary">Restaurar no banco separado</button>
            </form>
        @else
            <p class="mb-0">Para liberar a restauração, configure no servidor um banco vazio e uma conta exclusiva para ele.</p>
        @endif
    @endif
</section>
@endsection
