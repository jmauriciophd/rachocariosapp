(() => {
    const settings = document.currentScript.dataset;
    const synced = document.querySelector('[data-rancho-sync-confirmed]');
    const account = document.querySelector('[data-rancho-queue]')?.dataset.account;
    const storageKey = window.RanchoOfflineStorage?.storageKey;
    if (synced && account && storageKey) {
        const key = storageKey + ':synced-account';
        try {
            if (sessionStorage.getItem(key) === account) synced.hidden = false;
            sessionStorage.removeItem(key);
        } catch {}
    }
    const installed = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const canSwitchOffline = window.isSecureContext && navigator.serviceWorker &&
        (installed || Object.hasOwn(settings, 'ticketScreen'));

    const notice = document.querySelector('[data-rancho-connection-notice]');
    const message = notice.querySelector('[data-rancho-connection-message]');
    const dirtyForms = new Set();
    let missedProbes = 0;
    let probing = false;
    let switching = false;

    function formEdited(event) {
        const field = event.target;
        if (!event.isTrusted || !field.matches('input:not([type="hidden"]), textarea, select')) return;
        const form = field.form;
        if (form?.closest('main, dialog') && form.method.toLowerCase() === 'post') dirtyForms.add(form);
    }
    document.addEventListener('input', formEdited);
    document.addEventListener('change', formEdited);
    document.addEventListener('submit', event => {
        if (canSwitchOffline && (!navigator.onLine || missedProbes >= 2) && (dirtyForms.has(event.target) || event.target.hasAttribute('data-ticket-photo-pending')) &&
            !event.target.matches('#ticket')) {
            event.preventDefault();
            event.stopImmediatePropagation();
            useOffline();
        }
    }, true);
    document.addEventListener('reset', event => {
        dirtyForms.delete(event.target);
        if (!navigator.onLine || missedProbes >= 2) setTimeout(useOffline, 0);
    });

    function hasUnsavedFields() {
        return [...dirtyForms].some(form => form.isConnected && !form.hidden) ||
            Boolean(document.querySelector('form[data-ticket-photo-pending]'));
    }

    function useOffline() {
        if (!canSwitchOffline || switching || document.hidden) return;
        if (hasUnsavedFields()) {
            message.textContent = 'Sem conexão com o Rancho. Mantive esta tela aberta para preservar o que você está preenchendo.';
            notice.hidden = false;
            return;
        }
        // Only switch automatically if this browser has prepared the current account.
        const prepared = window.RanchoOfflineStorage?.readSession();
        if (!navigator.serviceWorker.controller || !prepared?.token || String(prepared.user?.id) !== account) {
            message.textContent = 'Sem conexão com o Rancho. Reconecte-se para terminar de preparar o app neste aparelho.';
            notice.hidden = false;
            return;
        }
        switching = true;
        const offline = new URL(settings.offline);
        offline.searchParams.set('sem-rede', '1');
        location.replace(offline.href);
    }

    async function check() {
        if (switching || probing || document.hidden) return;
        if (!navigator.onLine) {
            useOffline();
            return;
        }
        probing = true;
        try {
            const response = await fetch(settings.probe, {
                headers: {'Accept': 'application/json'},
                credentials: 'same-origin',
                cache: 'no-store', redirect: 'manual',
                signal: AbortSignal.timeout(3500),
            });
            // Authorization, license and rate-limit responses still prove the server is reachable.
            if ([502, 503, 504].includes(response.status)) throw Error('Rancho indisponível');
            missedProbes = 0;
            if (response.status === 401 && typeof (await response.json().catch(() => null))?.message === 'string') {
                if (switching || document.hidden || !navigator.onLine) return;
                if (hasUnsavedFields()) {
                    message.textContent = 'Sua sessão expirou. Mantive esta tela aberta. Copie o que você preencheu antes de entrar novamente.';
                    notice.hidden = false;
                    return;
                }
                switching = true;
                location.replace(settings.login);
                return;
            }
            notice.hidden = true;
        } catch {
            missedProbes++;
            if (missedProbes >= 2) useOffline();
            else setTimeout(check, 1500);
        } finally {
            probing = false;
        }
    }

    window.addEventListener('offline', useOffline);
    window.addEventListener('online', check);
    window.addEventListener('pageshow', check);
    navigator.serviceWorker?.addEventListener('controllerchange', () => { if (!navigator.onLine) useOffline(); });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
    setInterval(check, 15000);
    check();
})();
