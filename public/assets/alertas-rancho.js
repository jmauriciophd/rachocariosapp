'use strict';

const bell = document.querySelector('[data-alerts]');
if (bell) {
    const badge = bell.querySelector('[data-alert-count]');
    const summary = bell.querySelector('summary');
    const list = bell.querySelector('[data-alert-list]');
    const message = bell.querySelector('[data-alert-message]');
    const mark = bell.querySelector('[data-alert-read]');
    const storageKey = 'rancho.alertas.' + new URL(bell.dataset.alerts).pathname + '.' + bell.dataset.account;
    let seen = new Set();
    let loading = false;
    let alerts = [];
    let renderedAlerts = null;

    try {
        const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
        if (Array.isArray(saved)) seen = new Set(saved);
    } catch {}

    function render() {
        const unread = alerts.filter(alert => !seen.has(alert.key)).length;
        badge.hidden = unread === 0;
        badge.textContent = String(unread);
        summary.setAttribute('aria-label', unread ? 'Notificações, ' + unread + ' não lidas' : 'Notificações');
        mark.disabled = unread === 0;
        const signature = JSON.stringify(alerts);
        if (signature === renderedAlerts) {
            [...list.children].forEach((item, index) => {
                item.classList.toggle('alert-unread', !seen.has(alerts[index].key));
            });
            return;
        }
        renderedAlerts = signature;
        list.replaceChildren(...alerts.map(alert => {
            const item = document.createElement('li');
            const link = document.createElement('a');
            const label = document.createElement('small');
            const title = document.createElement('strong');
            const details = document.createElement('small');
            link.href = alert.url;
            link.dataset.ticketDialog = '';
            label.textContent = alert.label;
            title.textContent = alert.title;
            details.textContent = [alert.location, alert.date].filter(Boolean).join(' · ');
            item.classList.toggle('alert-unread', !seen.has(alert.key));
            link.append(label, title, details);
            link.addEventListener('click', () => {
                remember([alert.key]);
                render();
            });
            item.append(link);
            return item;
        }));
    }

    function remember(keys) {
        for (const key of keys) {
            seen.delete(key);
            seen.add(key);
        }
        try { localStorage.setItem(storageKey, JSON.stringify([...seen].slice(-100))); } catch {}
    }

    async function refresh() {
        if (loading || document.hidden) return;
        loading = true;
        try {
            const response = await fetch(bell.dataset.alerts, {headers: {Accept: 'application/json'}, cache: 'no-store'});
            if (!response.ok) throw new Error();
            alerts = await response.json();
            message.textContent = alerts.length ? '' : 'Nenhum alerta no momento.';
            // Do not replace an item while it has keyboard focus.
            if (!list.contains(document.activeElement)) render();
        } catch {
            message.textContent = 'Não foi possível atualizar os alertas.';
        } finally {
            loading = false;
        }
    }

    mark.addEventListener('click', () => {
        remember(alerts.map(alert => alert.key));
        render();
    });
    bell.addEventListener('toggle', () => { if (bell.open) refresh(); });
    list.addEventListener('focusout', event => {
        if (!list.contains(event.relatedTarget)) render();
    });
    document.addEventListener('visibilitychange', refresh);
    refresh();
    setInterval(refresh, 30000);
}
