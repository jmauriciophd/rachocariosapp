<!doctype html>
<html lang="pt-BR"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · Rancho dos Canários</title>
<link rel="stylesheet" href="{{ asset('assets/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/hotel.css') }}?v={{ filemtime(public_path('assets/hotel.css')) }}">
<link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=marca-completa">
<link rel="stylesheet" href="{{ asset('assets/logo-rancho-completa.css') }}">
</head><body data-ticket-details @if(session('success')) data-ticket-updated @endif><main class="p-3">@include('feedback') @yield('content')</main></body></html>
