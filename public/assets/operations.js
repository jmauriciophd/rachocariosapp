(() => {
    const bar = document.getElementById('operations-bar');
    if (!bar) return;
    const system = document.getElementById('system-status');
    const ai = document.getElementById('ai-status-badge');
    const unread = document.getElementById('operations-unread');
    const sync = document.getElementById('sync-status-badge');
    const warning = document.getElementById('assistant-contingency');
    let legacyAvailable;
    let inFlight = false;

    function badge(element, label, variant) {
        element.textContent = label;
        element.className = 'badge text-bg-' + variant;
    }

    function state(online, available, legacy) {
        badge(system, online ? 'Sistema · online' : 'Sistema · offline', online ? 'success' : 'warning');
        if (ai) badge(ai, available ? 'Atendente IA disponível' : 'Atendente IA indisponível', available ? 'success' : 'danger');
        if (warning) warning.hidden = available;
        const aiMode = document.getElementById('mode-ai');
        if (aiMode && legacyAvailable !== legacy) {
            aiMode.hidden = !legacy;
            if (!legacy && aiMode.getAttribute('aria-pressed') === 'true') document.getElementById('mode-manual').click();
            legacyAvailable = legacy;
        }
    }

    async function check() {
        if (inFlight || document.hidden) return;
        inFlight = true;
        try {
            if (!navigator.onLine) return state(false, false, false);
            const options = {headers: {Accept: 'application/json'}, cache: 'no-store', signal: AbortSignal.timeout(7000)};
            const notices = await fetch(bar.dataset.notices, options);
            if (notices.status === 429) return;
            let info = {};
            if (bar.dataset.status) {
                try {
                    const response = await fetch(bar.dataset.status, options);
                    if (response.ok) info = await response.json();
                } catch {
                    // Falhas do assistente não afetam as notificações.
                }
            }
            state(notices.ok || notices.status === 401 || notices.status === 403, info.available === true, info.legacy_available === true);
            if (notices.ok) {
                const {count} = await notices.json();
                unread.textContent = count ? '(' + count + ')' : '';
                unread.hidden = !count;
            }
        } catch {
            state(false, false, false);
        } finally {
            inFlight = false;
        }
    }

    const queue = document.querySelector('.queue-notice [role="status"]');
    if (queue) {
        new MutationObserver(() => {
            const text = queue.textContent.trim();
            if (text) badge(sync, text, text.includes('Protocolo') ? 'success' : 'secondary');
        }).observe(queue, {childList: true, characterData: true, subtree: true});
    }
    window.addEventListener('offline', () => state(false, false, false));
    window.addEventListener('online', check);
    document.addEventListener('visibilitychange', check);
    setInterval(check, 45000);
    check();
})();
