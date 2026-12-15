(() => {
    'use strict';
    const mobile = matchMedia('(max-width: 767px), (pointer: coarse)');
    const initialized = new WeakSet();
    const registered = new Map();
    const manifest = document.querySelector('link[rel="manifest"]');
    const scope = manifest ? new URL('.', manifest.href).pathname : '/';
    const prefix = 'rancho:first-access:v1:' + scope + ':';

    function connect(dialog) {
        if (initialized.has(dialog) || typeof dialog.showModal !== 'function') return;
        const steps = [...dialog.querySelectorAll('[data-guide-step]')];
        if (!steps.length) return;
        initialized.add(dialog);
        const id = dialog.dataset.ranchoGuide;
        const launch = document.querySelector('[data-rancho-guide-open="' + id + '"]');
        const count = dialog.querySelector('[data-guide-count]');
        const progress = dialog.querySelector('[data-guide-progress]');
        const next = dialog.querySelector('[data-guide-next]');
        const back = dialog.querySelector('[data-guide-back]');
        const key = () => prefix + id + ':' + dialog.dataset.guideAccount;
        let index = 0;
        const fallback = new Map();
        let manualFocus = null;

        function state() {
            try { return JSON.parse(localStorage.getItem(key())) || fallback.get(key()); } catch { return fallback.get(key()); }
        }
        function save(status, position = index) {
            const entry = {status, index: position};
            fallback.set(key(), entry);
            try { localStorage.setItem(key(), JSON.stringify(entry)); } catch { /* Tour is optional. */ }
        }
        function paint(position) {
            index = Math.max(0, Math.min(steps.length - 1, position));
            steps.forEach((step, i) => { step.hidden = i !== index; });
            count.textContent = 'Etapa ' + (index + 1) + ' de ' + steps.length;
            progress.max = steps.length;
            progress.value = index + 1;
            back.disabled = index === 0;
            next.textContent = index === steps.length - 1 ? 'Concluir' : 'Avançar';
            if (dialog.open) steps[index].querySelector('h3').focus();
        }
        function open() {
            if (dialog.open) return;
            const previous = state();
            manualFocus = document.activeElement;
            paint(previous?.status === 'paused' && Number.isInteger(previous.index) ? previous.index : 0);
            dialog.showModal();
            steps[index].querySelector('h3').focus();
        }
        function dismiss() {
            save('paused');
            dialog.close();
        }
        launch?.removeAttribute('hidden');
        launch?.addEventListener('click', open);
        back.addEventListener('click', () => paint(index - 1));
        next.addEventListener('click', () => {
            if (index < steps.length - 1) paint(index + 1);
            else {
                save('done', 0);
                dialog.close();
            }
        });
        dialog.querySelectorAll('[data-guide-dismiss]').forEach(button => button.addEventListener('click', dismiss));
        dialog.querySelectorAll('[data-guide-destination]').forEach(link => link.addEventListener('click', () => {
            save(index === steps.length - 1 ? 'done' : 'paused', index + 1);
            dialog.close();
        }));
        dialog.addEventListener('cancel', e => { e.preventDefault(); dismiss(); });
        dialog.addEventListener('close', () => {
            if (manualFocus instanceof HTMLElement && manualFocus !== document.body) manualFocus.focus();
            else launch?.focus();
            manualFocus = null;
        });
        registered.set(dialog, () => {
            if (dialog.dataset.guideAccount && mobile.matches && !state() && !document.querySelector('dialog[open]')) open();
        });
    }

    document.querySelectorAll('[data-rancho-guide]').forEach(dialog => {
        connect(dialog);
        if (!dialog.hasAttribute('data-guide-wait')) registered.get(dialog)?.();
    });
    document.addEventListener('rancho:guide-ready', event => {
        const dialog = document.querySelector('[data-rancho-guide="offline"]');
        if (!dialog || !Number.isSafeInteger(event.detail?.account)) return;
        dialog.dataset.guideAccount = String(event.detail.account);
        registered.get(dialog)?.();
    });
})();
