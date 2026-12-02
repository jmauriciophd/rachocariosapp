@extends('layout')
@section('title', 'Notificações')
@section('content')
<h1 class="h2">Notificações</h1>
<form method="post" action="{{ route('operations.notices.read') }}" class="mb-3">@csrf
    <button class="btn btn-outline-primary">Marcar todas como lidas</button>
</form>
<ul class="list-group mb-3">
    @forelse($notices as $notice)
        <li class="list-group-item">
            @if(!$notice->read_at)<span class="badge text-bg-primary">Nova</span>@endif
            <a href="{{ route('tickets.show', $notice->ticket_id) }}">#{{ $notice->ticket_id }} · {{ $notice->message }}</a>
            <small class="text-secondary">{{ \Illuminate\Support\Carbon::parse($notice->created_at)->format('d/m/Y H:i') }}</small>
        </li>
    @empty
        <li class="list-group-item">Nenhuma notificação.</li>
    @endforelse
</ul>
{{ $notices->links('pagination::bootstrap-5') }}
@endsection
