(() => {
    const form = document.querySelector('[data-ticket-note]');
    if (!form) return;
    const note = form.elements.note;
    const control = form.querySelector('[data-note-action]');
    const fallback = form.querySelector('[data-note-fallback]');
    const status = form.querySelector('[data-note-status]');
    const mic = control.querySelector('[data-note-mic]');
    const arrow = control.querySelector('[data-note-arrow]');
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;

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
        const label = filled ? 'Registrar andamento' : 'Ditar relato';
        control.setAttribute('aria-label', label);
        control.title = label;
        mic.hidden = filled;
        arrow.hidden = !filled;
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
            note.setCustomValidity('Digite ou dite o relato do técnico.');
            note.reportValidity();
        }
    });
    note.addEventListener('input', () => { note.setCustomValidity(''); render(); });
    control.hidden = false;
    fallback.hidden = true;
    render();
})();
