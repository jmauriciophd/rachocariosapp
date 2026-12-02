@extends('layout')
@section('title', 'Indicadores do Atendente IA')
@section('content')
<h1 class="h2">Indicadores do Atendente IA</h1>
<div class="row g-3 mb-3">
@foreach($counts as $label => $value)
    <div class="col-6 col-lg-4"><div class="surface p-3 h-100"><div>{{ $label }}</div><strong class="fs-4">{{ $value }}</strong></div></div>
@endforeach
</div>
@if($popular)
    <section class="surface p-3 mb-3"><h2 class="h5">Procedimentos mais encontrados</h2>
    <ul class="mb-0">@foreach($popular as $id => $total)
        @if($popularTitles->has($id))<li>{{ $popularTitles[$id] }} · {{ $total }}</li>@endif
    @endforeach</ul></section>
@endif
<p class="small text-secondary">Estimativa baseada em 3 minutos por chamado aberto e 1 minuto por consulta.</p>
<section class="surface p-3">
    <h2 class="h5">Provedor</h2>
    @if($lastTest)<p role="status">{{ $lastTest }}</p>@endif
    <form method="post" action="{{ route('assistant.settings') }}" class="row g-3 mb-3">@csrf
        <label class="col-md-4">Provedor
            <select class="form-select" name="provider">
                @foreach(\App\Services\AssistantProvider::PROVIDERS as $key => $name)
                    <option value="{{ $key }}" @selected($settings->provider === $key)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label class="col-md-4">Modelo<input class="form-control" name="model" value="{{ $settings->model }}" maxlength="100"></label>
        <label class="col-md-4">Chave do provedor externo<input class="form-control" name="secret" type="password" autocomplete="new-password" maxlength="500"></label>
        <div><button class="btn btn-primary">Salvar configuração</button></div>
    </form>
    <form method="post" action="{{ route('assistant.test') }}">@csrf<button class="btn btn-outline-primary">Testar provedor atual</button></form>
</section>
@endsection
