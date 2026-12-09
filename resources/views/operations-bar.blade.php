@php($localAi = app(\App\Services\LocalAiAccess::class)->enabled())
<div class="d-flex flex-wrap align-items-center gap-2 mb-3 small" id="operations-bar"
     @if($localAi) data-status="{{ route('assistant.status') }}" @endif data-notices="{{ route('operations.notices.count') }}">
    <span class="badge text-bg-secondary" id="system-status">Sistema · verificando</span>
    @if($localAi)<span class="badge text-bg-secondary" id="ai-status-badge">IA · verificando</span>@endif
    <span class="badge text-bg-secondary" id="sync-status-badge">Sincronização · painel</span>
    <a href="{{ route('operations.notices') }}" class="ms-1">Notificações <strong id="operations-unread" hidden></strong></a>
    <a href="{{ route('mobile.create') }}" class="ms-1">Chamados Off-line</a>
    <button type="button" class="btn btn-sm btn-outline-primary" data-install-app>Instalar aplicativo</button>
</div>
<script defer src="{{ asset('assets/operations.js') }}?v=3"></script>
