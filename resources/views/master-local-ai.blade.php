@extends('layout')
@section('title', 'Painel Master · IA local')
@section('content')
<h1 class="h2 mb-3">Painel Master · Complemento de IA local</h1>
<section class="surface p-3">
    <p><strong>Status:</strong> {{ $aiLicense['label'] }}</p>
    <p><strong>Modelo Ollama:</strong> {{ $model ?: 'Não configurado' }}</p>
    @if($aiLicense['problem'] === 'legacy')
        <p class="alert alert-warning">A instalação usava a ativação antiga. Selecione avaliação ou contratação para liberar novamente a IA.</p>
    @endif
    @if($aiLicense['trial_started_at'])
        <p><strong>Avaliação:</strong> {{ $aiLicense['trial_started_at'] }} a {{ $aiLicense['trial_expires_at'] }} (horário de Brasília) · {{ $aiLicense['trial_days_left'] }} dia(s) restante(s).</p>
    @endif
    <p>Ative somente após aprovação do cliente e teste do Ollama. A avaliação é única por instalação e termina após 30 dias, mesmo se a IA for desligada nesse intervalo. A opção contratada depende da licença ativa do Rancho.</p>
    @unless($model)
        <p class="text-secondary">Sem um modelo configurado, só é possível manter a IA desativada.</p>
    @endunless
    <form method="post" action="{{ route('master.local-ai.update') }}" class="row g-3">
        @csrf
        <div class="col-md-6">
            <label class="form-label" for="ai-license-mode">Modalidade da IA</label>
            <select class="form-select" id="ai-license-mode" name="mode" required>
                @foreach(\App\Services\LocalAiAccess::MODES as $mode => $label)
                    @php($unavailable = ($mode !== 'off' && !$model) || ($mode === 'trial' && $aiLicense['trial_exhausted']))
                    <option value="{{ $mode }}" @selected($mode === $aiLicense['mode'] && !$unavailable) @disabled($unavailable)>{{ $label }}{{ $mode === 'trial' && $aiLicense['trial_exhausted'] ? ' · encerrada' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="master-password">Senha de confirmação Master</label>
            <input class="form-control" id="master-password" type="password" name="master_password"
                autocomplete="off" maxlength="200" required>
        </div>
        <div><button class="btn btn-primary">Salvar modalidade</button></div>
    </form>
</section>
@endsection
