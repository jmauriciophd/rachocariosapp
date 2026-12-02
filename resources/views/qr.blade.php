@extends('layout')
@section('title', 'QR da suíte')
@section('content')
<section class="surface qr-card p-4">
    <a class="no-print" href="{{ route('registries.index') }}">Voltar aos cadastros</a>
    <div class="guest-brand qr-brand mt-3">@include('rancho-mark')</div>
    <h1 class="h2 mt-3">{{ $location->name }}</h1>
    <p>Aponte a câmera para solicitar atendimento.</p>
    <div class="qr-image"><img src="{{ $qrImage }}" width="320" height="320" alt="QR code para solicitar atendimento na {{ $location->name }}"></div>
    <a href="{{ $url }}" class="btn btn-outline-primary no-print" target="_blank" rel="noopener noreferrer">Testar formulário</a>
    <p class="small text-break mt-3 no-print">{{ $url }}</p>
</section>
@endsection
