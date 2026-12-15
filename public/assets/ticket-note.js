(() => {
    const form = document.querySelector('[data-ticket-note], [data-ticket-intake], #assistant-chat');
    if (!form) return;
    const note = form.elements.note || form.elements.description || form.elements.message;
    const control = form.querySelector('[data-note-action]');
    const fallback = form.querySelector('[data-note-fallback]');
    const status = form.querySelector('[data-note-status]');
    const mic = control.querySelector('[data-note-mic]');
    const arrow = control.querySelector('[data-note-arrow]');
    const manualOnly = control.hasAttribute('data-manual-only');
    const Recognition = !manualOnly && (window.SpeechRecognition || window.webkitSpeechRecognition);

    let speech;
    try {
        const instance = Recognition && new Recognition();
        if (instance && 'processLocally' in instance) {
            instance.processLocally = true;
            instance.lang = 'pt-BR';
            speech = instance;
        }
    } catch {
        // Manual input remains available.
    }

    let listening = false;
    const render = () => {
        const filled = Boolean(note.value.trim());
        control.type = filled ? 'submit' : 'button';
        control.disabled = listening;
        control.classList.toggle('btn-primary', filled);
        control.classList.toggle('btn-outline-secondary', !filled);
        const label = filled ? (control.dataset.noteSubmit || 'Registrar andamento') : 'Ditar relato';
        control.setAttribute('aria-label', label);
        control.title = label;
        mic.hidden = filled || manualOnly;
        arrow.hidden = !filled;
        control.hidden = manualOnly && !filled;
        fallback.hidden = !manualOnly || filled;
    };

    const unavailable = () => {
        status.textContent = 'Ditado local indisponível. Você pode digitar o relato.';
    };
    const release = () => { listening = false; render(); };

    if (speech) {
        speech.onstart = () => { status.textContent = 'Ouvindo…'; };
        speech.onend = () => {
            if (status.textContent === 'Ouvindo…') status.textContent = '';
            release();
        };
        speech.onerror = () => { unavailable(); release(); };
        speech.onresult = event => {
            const text = event.results[event.resultIndex]?.[0]?.transcript?.trim();
            if (!text) return;
            note.value = [note.value.trim(), text].filter(Boolean).join(' ').slice(0, note.maxLength);
            note.setCustomValidity('');
            status.textContent = 'Ditado inserido. Use a seta para registrar.';
            note.focus();
            render();
        };
    }

    control.addEventListener('click', async event => {
        if (note.value.trim()) return;
        event.preventDefault();
        if (listening) return;
        if (!speech) { unavailable(); note.focus(); return; }
        listening = true;
        status.textContent = 'Preparando o ditado…';
        render();
        try {
            const settings = { langs: ['pt-BR'], processLocally: true };
            if (typeof Recognition.available === 'function' && await Recognition.available(settings) !== 'available') {
                if (typeof Recognition.install !== 'function' || !await Recognition.install(settings)) {
                    unavailable();
                    release();
                    return;
                }
            }
            speech.start();
        } catch {
            unavailable();
            release();
        }
    });

    form.addEventListener('submit', event => {
        if (!note.value.trim()) {
            event.preventDefault();
            note.setCustomValidity('Digite ou dite a descrição antes de registrar.');
            note.reportValidity();
        }
    });
    note.addEventListener('input', () => { note.setCustomValidity(''); render(); });
    const title = form.elements.title;
    const suggestions = form.querySelector('[data-intake-suggestions]');
    if (title && suggestions) {
        const normalize = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const choices = [...suggestions.querySelectorAll('[data-intake-title]')];
        const help = form.querySelector('[data-intake-description]');
        const offline = form.querySelector('[data-intake-offline]');
        const renderOffline = () => { offline.hidden = navigator.onLine; };
        const example = () => {
            const selected = choices.find(choice => normalize(choice.dataset.intakeTitle) === normalize(title.value.trim()));
            help.dataset.example = selected?.dataset.intakeDescription || '';
            help.hidden = !help.dataset.example || Boolean(note.value.trim());
        };
        const renderSuggestions = () => {
            const term = normalize(title.value.trim());
            for (const choice of choices) choice.hidden = !normalize(choice.dataset.intakeTitle).includes(term);
            suggestions.hidden = choices.every(choice => choice.hidden);
            title.setAttribute('aria-expanded', String(!suggestions.hidden));
            example();
        };
        title.addEventListener('focus', renderSuggestions);
        title.addEventListener('input', renderSuggestions);
        title.addEventListener('click', renderSuggestions);
        title.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            suggestions.hidden = true;
            title.setAttribute('aria-expanded', 'false');
        });
        form.addEventListener('focusout', event => {
            if (event.relatedTarget === title || suggestions.contains(event.relatedTarget)) return;
            suggestions.hidden = true;
            title.setAttribute('aria-expanded', 'false');
        });
        for (const choice of choices) {
            choice.addEventListener('click', () => {
                title.value = choice.dataset.intakeTitle;
                suggestions.hidden = true;
                title.setAttribute('aria-expanded', 'false');
                example();
                note.focus();
            });
        }
        help.addEventListener('click', () => {
            if (!note.value.trim() && help.dataset.example) {
                note.value = help.dataset.example;
                note.dispatchEvent(new Event('input', { bubbles: true }));
                note.focus();
            }
        });
        note.addEventListener('input', example);
        window.addEventListener('online', renderOffline);
        window.addEventListener('offline', renderOffline);
        renderOffline();
        example();
    }
    if (form.id === 'assistant-chat') {
        for (const button of form.querySelectorAll('[data-suggestion]')) {
            button.addEventListener('click', () => {
                note.value = button.dataset.suggestion;
                note.dispatchEvent(new Event('input', { bubbles: true }));
                note.focus();
            });
        }

        note.addEventListener('keydown', event => {
            if (event.key !== 'Enter' || event.shiftKey || event.isComposing) return;
            event.preventDefault();
            if (note.value.trim() && !listening) form.requestSubmit(control);
        });
    }
    control.hidden = false;
    fallback.hidden = true;
    render();
})();
