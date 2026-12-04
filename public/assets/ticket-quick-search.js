(() => {
    for (const box of document.querySelectorAll('[data-quick-search]')) {
        const form = box.closest('form');
        const input = box.querySelector('[data-quick-query]');
        const panel = box.querySelector('[data-quick-suggestions]');
        const choices = [...panel.querySelectorAll('[data-quick-term], [data-quick-link]')];
        const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const setOpen = open => {
            panel.hidden = !open;
            input.setAttribute('aria-expanded', String(open));
        };
        const show = () => {
            const term = normalize(input.value.trim());
            for (const choice of choices) {
                choice.hidden = Boolean(term) && !normalize(choice.textContent + ' ' + (choice.dataset.quickTerm || '')).includes(term);
            }
            setOpen(choices.some(choice => !choice.hidden));
        };
        input.addEventListener('focus', show);
        input.addEventListener('click', show);
        input.addEventListener('input', show);
        box.addEventListener('focusout', event => {
            if (!box.contains(event.relatedTarget)) setOpen(false);
        });
        box.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !panel.hidden) {
                event.preventDefault();
                input.focus();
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
                setOpen(false);
            });
        }
        form?.addEventListener('submit', () => setOpen(false));
        const localSubmit = box.querySelector('[data-quick-local-submit]');
        const searchLocally = () => {
            input.dispatchEvent(new Event('input', { bubbles: true }));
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
