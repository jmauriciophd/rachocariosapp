(() => {
    const {base, storageKey, readSession, prepareSession, deviceReference} = window.RanchoOfflineStorage;
    if (!window.isSecureContext || !window.crypto?.subtle || !window.indexedDB) return;
    const settings = document.currentScript.dataset;
    const account = Number(settings.account);
    const controls = document.querySelector('[data-rancho-offline-controls]');
    const status = controls.querySelector('[data-rancho-offline-status]');
    const button = controls.querySelector('[data-rancho-offline-prepare]');
    const installed = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    let stopped = false;
    let saving = false;
    const initial = readSession();
    if (initial && initial.user?.id !== account) localStorage.removeItem(storageKey);
    controls.hidden = false;

    async function showReadiness() {
        const registration = await navigator.serviceWorker?.getRegistration(base.href);
        if (stopped) return;
        status.textContent = registration?.active
            ? 'Acesso offline preparado neste aparelho.'
            : 'Conta preparada. Deixe o Rancho aberto até terminar de preparar o app.';
    }

    async function prepare(explicit = false) {
        if (stopped || saving || !navigator.onLine || document.hidden) return;
        const current = readSession();
        if (!explicit && !installed && !current?.token) return;
        const elapsed = Date.now() - current?.syncedWall;
        if (!explicit && current?.user?.id === account && !current.revokedLicense
            && elapsed >= 0 && elapsed < 10 * 60 * 1000) {
            await showReadiness().catch(() => {});
            return;
        }
        saving = true;
        button.disabled = true;
        try {
            const response = await fetch(settings.endpoint, {
                method: 'POST', credentials: 'same-origin', cache: 'no-store',
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': settings.csrf},
                body: JSON.stringify({device_reference: deviceReference()}),
                signal: AbortSignal.timeout(8000),
            });
            if (!response.ok) {
                if (response.status === 401 || response.status === 403 || response.status === 419) {
                    status.textContent = 'Entre novamente no Rancho para renovar o acesso offline.';
                    return;
                }
                throw Error('Offline indisponível');
            }
            const data = await response.json();
            if (data.user?.id !== account || stopped) return;
            const next = await prepareSession(data, data.token);
            const latest = readSession();
            if (stopped || (latest && latest.user?.id !== account)) return;
            localStorage.setItem(storageKey, JSON.stringify(next));
            await showReadiness();
        } catch {
            if (!stopped) status.textContent = 'Não foi possível atualizar o acesso offline. Tente novamente com o Rancho conectado.';
        } finally {
            button.disabled = false;
            saving = false;
        }
    }

    for (const form of document.querySelectorAll('[data-rancho-logout]')) {
        form.addEventListener('submit', () => {
            stopped = true;
            const current = readSession();
            if (current?.user?.id !== account) return;
            localStorage.removeItem(storageKey);
        });
    }
    button.addEventListener('click', () => prepare(true));
    window.addEventListener('appinstalled', () => prepare(true));
    window.addEventListener('online', () => prepare());
    navigator.serviceWorker?.addEventListener('controllerchange', () => prepare());
    document.addEventListener('visibilitychange', () => prepare());
    prepare();
})();
