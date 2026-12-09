'use strict';

const dialog = document.getElementById('ticket-dialog');
if (dialog?.showModal) {
    const frame = dialog.querySelector('iframe');
    const loading = dialog.querySelector('[data-ticket-dialog-loading]');
    const setLoading = active => {
        loading.hidden = !active;
        dialog.toggleAttribute('data-ticket-frame-ready', dialog.open && !active);
        frame.setAttribute('aria-busy', String(active));
        frame.inert = active;
    };
    let opener;
    let updated;
    let requestedUrl;
    frame.addEventListener('load', () => {
        if (!dialog.open || !requestedUrl || frame.contentDocument?.URL === 'about:blank') return;
        const body = frame.contentDocument?.body;
        if (!body?.hasAttribute('data-ticket-details')) {
            const fallbackUrl = requestedUrl;
            dialog.close();
            location.assign(fallbackUrl);
            return;
        }
        if (body.hasAttribute('data-ticket-updated')) updated = true;
        setLoading(false);
    });
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-ticket-dialog]');
        if (!link || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin) return;
        event.preventDefault();
        opener = link;
        updated = false;
        requestedUrl = url.href;
        url.searchParams.set('modal', '1');
        setLoading(true);
        dialog.showModal();
        frame.src = url.href;
    });
    dialog.addEventListener('close', () => {
        requestedUrl = undefined;
        dialog.removeAttribute('data-ticket-frame-ready');
        frame.removeAttribute('src');
        setLoading(false);
        if (updated) location.reload();
        else opener?.focus();
    });
}
