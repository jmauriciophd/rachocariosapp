<details class="admin-bell" data-alerts="{{ route('admin.alerts') }}" data-account="{{ auth()->id() }}">
    <summary title="Notificações" aria-label="Notificações">
        @include('icon', ['icon' => 'bell'])
        <span data-alert-count hidden></span>
    </summary>
    <section class="alert-tray" aria-label="Central de notificações">
        <div class="alert-tray-head">
            <strong>Notificações</strong>
            <button type="button" class="btn btn-sm btn-outline-primary" data-alert-read disabled>Marcar como lidas</button>
        </div>
        <p class="alert-tray-message mb-0" data-alert-message role="status">Carregando alertas…</p>
        <ul class="alert-tray-list" data-alert-list></ul>
    </section>
</details>
