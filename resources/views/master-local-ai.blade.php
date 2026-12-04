@extends('layout')
@section('title', 'Painel Master · IA local')
@section('content')
<h1 class="h2 mb-3">Painel Master · Complemento de IA local</h1>
<section class="surface p-3">
    <p><strong>Status:</strong> {{ $enabled ? 'Ativo' : 'Desativado' }}</p>
    <p><strong>Modelo Ollama:</strong> {{ $model ?: 'Não configurado' }}</p>
    <p>Ative somente após aprovação do cliente e validação do Ollama. A abertura manual e as sugestões fixas continuam disponíveis.</p>
    <form method="post" action="{{ route('master.local-ai.update') }}" class="row g-3">
        @csrf
        <input type="hidden" name="enabled" value="{{ $enabled ? '0' : '1' }}">
        <div class="col-md-6">
            <label class="form-label" for="master-password">Senha de confirmação Master</label>
            <input class="form-control" id="master-password" type="password" name="master_password"
                autocomplete="off" maxlength="200" required>
        </div>
        <div>
            <button class="btn {{ $enabled ? 'btn-outline-danger' : 'btn-primary' }}" @disabled(!$enabled && !$model)>
                {{ $enabled ? 'Desativar complemento' : 'Ativar complemento' }}
            </button>
        </div>
    </form>
</section>
@endsection
