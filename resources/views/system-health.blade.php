<section class="surface overview-card" id="system-health" data-health="{{ route('admin.health') }}" data-test="{{ route('admin.health.test') }}">
    <header class="overview-header mb-3">
        <div>
            <h2 class="h5 mb-1">Saúde do sistema</h2>
            <p class="small text-secondary mb-0" data-health-summary role="status">Verificando serviços…</p>
        </div>
        <button class="btn btn-outline-primary btn-sm" type="button" data-health-refresh>Atualizar</button>
    </header>
    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3"><h3 class="h6">Sistema e banco</h3><p class="small" data-health-database>—</p></div>
        @if(app(\App\Services\LocalAiAccess::class)->enabled())
        <div class="col-12 col-sm-6 col-xl-3">
            <h3 class="h6">Ollama</h3><p class="small" data-health-ollama>—</p>
            <form>@csrf<button class="btn btn-outline-primary btn-sm" type="button" data-health-run-test>Testar geração</button></form>
            <p class="small mt-2 mb-0" data-health-test-result role="status"></p>
        </div>
        @endif
        <div class="col-12 col-sm-6 col-xl-3"><h3 class="h6">Notificações</h3><p class="small" data-health-notifications>—</p></div>
        <div class="col-12 col-sm-6 col-xl-3"><h3 class="h6">Sincronização offline</h3><p class="small" data-health-sync>—</p></div>
    </div>
</section>
<script defer src="{{ asset('assets/system-health.js') }}?v=3"></script>
