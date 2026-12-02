'use strict';

const dialog = document.getElementById('ticket-dialog');
if (dialog?.showModal) {
    const frame = dialog.querySelector('iframe');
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
        frame.src = url.href;
        dialog.showModal();
    });
    dialog.addEventListener('close', () => {
        requestedUrl = undefined;
        frame.removeAttribute('src');
        if (updated) location.reload();
        else opener?.focus();
    });
}
