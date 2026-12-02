'use strict';

(() => {
    const get = id => document.getElementById(id);
    const form = get('ticket');
    if (!form) return;
    const panel = get('ai-panel');
    const text = get('ai-input');
    const state = get('ai-status');
    const generate = get('generate-ticket');
    const record = get('record');
    const stop = get('stop');
    const area = get('area');
    const occupancy = get('occupancy');
    const location = get('hotel_location_id');
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    let speech;
    let busy = false;

    function updateLocation() {
        const selected = location?.selectedOptions[0];
        const registered = Boolean(selected?.value);
        if (registered) {
            area.value = selected.dataset.area;
            get('location').value = selected.dataset.name;
        }
        area.disabled = registered;
        get('location').readOnly = registered;
        const suite = area.value === 'suites';
        get('wrap-occupancy').hidden = !suite;
        occupancy.required = suite;
        occupancy.disabled = !suite;
    }

    function ready() {
        generate.disabled = busy || Boolean(speech) || text.value.trim().length < 20;
    }

    function mode(ai) {
        if (!ai) speech?.stop();
        panel.hidden = !ai;
        form.hidden = ai;
        get('mode-ai').setAttribute('aria-pressed', String(ai));
        get('mode-manual').setAttribute('aria-pressed', String(!ai));
    }

    area.addEventListener('change', updateLocation);
    location?.addEventListener('change', updateLocation);
    get('mode-ai').addEventListener('click', () => { mode(true); text.focus(); });
    get('mode-manual').addEventListener('click', () => mode(false));
    text.addEventListener('input', ready);
    updateLocation();
    mode(Boolean(panel && !form.querySelector('#title').value));
    if (!Recognition) {
        record.disabled = true;
        state.textContent = 'Transcrição indisponível neste navegador. Digite o relato.';
    }

    record.addEventListener('click', async () => {
        if (speech) return;
        text.focus();
        if (document.activeElement !== text) {
            state.textContent = 'Toque no campo de relato antes de ativar o microfone.';
            return;
        }
        const recognition = new Recognition();
        if (!('processLocally' in recognition)) {
            state.textContent = 'Este navegador não oferece transcrição local. Digite o relato.';
            return;
        }
        speech = recognition;
        record.disabled = true;
        text.readOnly = true;
        ready();
        recognition.processLocally = true;
        recognition.lang = 'pt-BR';
        recognition.continuous = true;
        recognition.interimResults = true;
        const initial = text.value.trim();
        let failed = false;
        recognition.onresult = event => {
            text.value = [initial, ...Array.from(event.results, result => result[0].transcript)].filter(Boolean).join(' ').slice(0, 2000);
        };
        recognition.onerror = () => {
            failed = true;
            state.textContent = 'Não foi possível transcrever. Confira o microfone e o pacote de idioma português (Brasil).';
        };
        recognition.onend = () => {
            speech = null;
            text.readOnly = false;
            record.disabled = false;
            stop.disabled = true;
            if (!failed) state.textContent = 'Transcrição encerrada. Revise o texto e toque em Gerar chamado.';
            ready();
        };
        try {
            if (Recognition.available) {
                const options = {langs: ['pt-BR'], processLocally: true};
                const availability = await Recognition.available(options);
                if (['downloadable', 'downloading'].includes(availability) && Recognition.install) {
                    state.textContent = 'Preparando o pacote local de português.';
                    if (!await Recognition.install(options)) throw new Error();
                } else if (availability !== 'available') throw new Error();
            }
            if (panel.hidden) throw new Error();
            recognition.start();
            stop.disabled = false;
            state.textContent = 'Ouvindo e transcrevendo neste dispositivo…';
        } catch {
            recognition.onerror();
            recognition.onend();
        }
    });

    stop.addEventListener('click', () => speech?.stop());

    generate.addEventListener('click', async () => {
        if (generate.disabled) return;
        busy = true;
        ready();
        state.textContent = 'Gerando rascunho…';
        try {
            const response = await fetch(panel.dataset.url, {
                method: 'POST',
                headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value},
                body: JSON.stringify({relato: text.value.trim()}),
            });
            if (!response.ok) throw new Error();
            const draft = await response.json();
            if (location) location.value = '';
            for (const name of ['hotel_location_id', 'request_type_id', 'area', 'location', 'category', 'title', 'description', 'priority', 'occupancy']) {
                const input = form.elements[name];
                if (!input) continue;
                const value = typeof draft[name] === 'string' || typeof draft[name] === 'number' ? String(draft[name]) : '';
                input.value = input instanceof HTMLSelectElement ? value : value.slice(0, input.maxLength);
            }
            form.elements.description.value ||= text.value.trim();
            updateLocation();
            mode(false);
            const heading = form.querySelector('h2');
            heading.textContent = 'Revise e confirme o chamado';
            heading.tabIndex = -1;
            heading.focus();
        } catch {
            state.textContent = 'A IA local está indisponível. Seu relato continua aqui. Use o modo manual se necessário.';
        } finally {
            busy = false;
            ready();
        }
    });
})();
