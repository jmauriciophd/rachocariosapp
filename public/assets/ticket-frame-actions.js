'use strict';

(() => {
    const link = document.querySelector('[data-ticket-frame-close]');
    if (!link) return;
    const dialog = window.frameElement?.closest('#ticket-dialog');
    if (!dialog) return;
    link.addEventListener('click', event => {
        if (!dialog.open || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        dialog.close();
    });
})();
