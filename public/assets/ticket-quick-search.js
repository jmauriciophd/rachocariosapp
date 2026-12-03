(() => {
    for (const box of document.querySelectorAll('[data-quick-search]')) {
        const form = box.closest('form');
        const input = box.querySelector('[data-quick-query]');
        const panel = box.querySelector('[data-quick-suggestions]');
        const choices = [...panel.querySelectorAll('[data-quick-term]')];
        const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const setOpen = open => {
            panel.hidden = !open;
            input.setAttribute('aria-expanded', String(open));
        };
        const show = () => {
            const term = normalize(input.value.trim());
            for (const choice of choices) {
                choice.hidden = Boolean(term) && !normalize(choice.textContent).includes(term);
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
        for (const choice of choices) {
            choice.addEventListener('click', () => {
                input.value = choice.dataset.quickTerm;
                input.focus();
                setOpen(false);
            });
        }
        form.addEventListener('submit', () => setOpen(false));
    }
})();
