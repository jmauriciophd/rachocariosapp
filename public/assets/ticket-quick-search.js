(() => {
    for (const box of document.querySelectorAll('[data-quick-search]')) {
        const input = box.querySelector('[data-quick-query]');
        const panel = box.querySelector('[data-quick-suggestions]');
        if (!input || !panel) continue;
        const form = input.form || box.closest('form');
        const choices = [...panel.querySelectorAll('[data-quick-term], [data-quick-link]')];
        let inputTimer;
        const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const keys = choices.map(choice => normalize(choice.textContent + ' ' + (choice.dataset.quickTerm || '')));
        const setOpen = open => {
            panel.hidden = !open;
            input.setAttribute('aria-expanded', String(open));
        };
        const show = () => {
            const term = normalize(input.value.trim());
            choices.forEach((choice, index) => {
                choice.hidden = Boolean(term) && !keys[index].includes(term);
            });
            setOpen(choices.some(choice => !choice.hidden));
        };
        input.addEventListener('focus', show);
        input.addEventListener('click', show);
        const queue = event => {
            if (event.isComposing) return;
            clearTimeout(inputTimer);
            inputTimer = setTimeout(show, 120);
        };
        input.addEventListener('input', queue);
        input.addEventListener('compositionend', queue);
        box.addEventListener('focusout', event => {
            if (!box.contains(event.relatedTarget)) {
                clearTimeout(inputTimer);
                setOpen(false);
            }
        });
        box.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !panel.hidden) {
                event.preventDefault();
                input.focus();
                clearTimeout(inputTimer);
                setOpen(false);
            } else if (event.key === 'ArrowDown' && event.target === input && !panel.hidden) {
                event.preventDefault();
                choices.find(choice => !choice.hidden)?.focus();
            }
        });
        for (const choice of choices.filter(item => item.hasAttribute('data-quick-term'))) {
            choice.addEventListener('click', () => {
                input.value = choice.dataset.quickTerm;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.focus();
                clearTimeout(inputTimer);
                setOpen(false);
            });
        }
        form?.addEventListener('submit', event => {
            clearTimeout(inputTimer);
            setOpen(false);
            if (form.dataset.quickSubmitting) {
                event.preventDefault();
                return;
            }
            form.dataset.quickSubmitting = '1';
            form.setAttribute('aria-busy', 'true');
        });
        if (form) window.addEventListener('pageshow', () => {
            delete form.dataset.quickSubmitting;
            form.removeAttribute('aria-busy');
        });
        const localSubmit = box.querySelector('[data-quick-local-submit]');
        const searchLocally = () => {
            input.dispatchEvent(new Event('rancho:quick-search', { bubbles: true }));
            clearTimeout(inputTimer);
            setOpen(false);
        };
        localSubmit?.addEventListener('click', searchLocally);
        if (localSubmit) input.addEventListener('keydown', event => {
            if (event.key !== 'Enter' || event.isComposing) return;
            event.preventDefault();
            searchLocally();
        });
    }
})();
