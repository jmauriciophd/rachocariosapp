'use strict';

(() => {
    const get = id => document.getElementById(id);
    const form = get('ticket');
    if (!form) return;
    const panel = get('ai-panel');
    const text = get('ai-input');
    const state = get('ai-status');
    const action = get('generate-ticket');
    const micIcon = get('ai-mic-icon');
    const stopIcon = get('ai-stop-icon');
    const sendIcon = get('ai-send-icon');
    const area = get('area');
    const occupancy = get('occupancy');
    const location = get('hotel_location_id');
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    let speech = null;
    let recording = false;
    let stopping = false;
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

    const minimumHint = 'Informe pelo menos 20 caracteres.';
    const unavailableHint = 'Transcrição indisponível neste navegador. Digite o relato.';
    const readyHint = 'Toque na seta para gerar o rascunho do chamado.';

    function updateAction() {
        const length = text.value.trim().length;
        const label = speech ? 'Parar gravação' : length ? 'Gerar chamado' : 'Gravar fala';
        micIcon.hidden = Boolean(speech) || length > 0;
        stopIcon.hidden = !speech;
        sendIcon.hidden = Boolean(speech) || length === 0;
        action.setAttribute('aria-label', label);
        action.title = label;
        action.disabled = busy || (speech ? !recording || stopping : length ? length < 20 : !Recognition);
    }

    function stopSpeech() {
        if (!speech || !recording || stopping) return;
        stopping = true;
        state.textContent = 'Finalizando a transcrição…';
        updateAction();
        try {
            speech.stop();
        } catch {
            speech.onend();
        }
    }

    function mode(ai) {
        if (!ai && speech) {
            if (recording) stopSpeech();
            else speech.onend();
        }
        panel.hidden = !ai;
        form.hidden = ai;
        get('mode-ai').setAttribute('aria-pressed', String(ai));
        get('mode-manual').setAttribute('aria-pressed', String(!ai));
    }

    area.addEventListener('change', updateLocation);
    location?.addEventListener('change', updateLocation);
    get('mode-ai').addEventListener('click', () => { mode(true); text.focus(); });
    get('mode-manual').addEventListener('click', () => mode(false));
    text.addEventListener('input', () => {
        if (!speech && !busy) {
            const length = text.value.trim().length;
            state.textContent = length >= 20 ? readyHint : !length && !Recognition ? unavailableHint : minimumHint;
        }
        updateAction();
    });
    updateLocation();
    mode(Boolean(panel && !form.querySelector('#title').value));
    if (!Recognition) state.textContent = unavailableHint;
    updateAction();

    async function startSpeech() {
        if (!Recognition || speech || busy) return;
        text.focus();
        const recognition = new Recognition();
        if (!('processLocally' in recognition)) {
            state.textContent = 'Este navegador não oferece transcrição local. Digite o relato.';
            return;
        }
        speech = recognition;
        text.readOnly = true;
        updateAction();
        recognition.processLocally = true;
        recognition.lang = 'pt-BR';
        recognition.continuous = true;
        recognition.interimResults = true;
        let failed = false;
        recognition.onresult = event => {
            if (speech !== recognition) return;
            text.value = Array.from(event.results, result => result[0].transcript).join(' ').trim().slice(0, 2000);
        };
        recognition.onerror = () => {
            if (speech !== recognition) return;
            failed = true;
            state.textContent = 'Não foi possível transcrever. Confira o microfone e o pacote de idioma português (Brasil).';
        };
        recognition.onend = () => {
            if (speech !== recognition) return;
            speech = null;
            recording = false;
            stopping = false;
            text.readOnly = false;
            const length = text.value.trim().length;
            if (!failed) state.textContent = length >= 20 ? readyHint : length ? minimumHint : 'Nenhuma fala captada. Tente novamente ou digite o relato.';
            updateAction();
        };
        try {
            if (Recognition.available) {
                const options = {langs: ['pt-BR'], processLocally: true};
                const availability = await Recognition.available(options);
                if (speech !== recognition) return;
                if (['downloadable', 'downloading'].includes(availability) && Recognition.install) {
                    state.textContent = 'Preparando o pacote local de português.';
                    if (!await Recognition.install(options)) throw new Error();
                } else if (availability !== 'available') throw new Error();
            }
            if (speech !== recognition) return;
            if (panel.hidden) throw new Error();
            recognition.start();
            recording = true;
            state.textContent = 'Ouvindo e transcrevendo neste dispositivo…';
            updateAction();
        } catch {
            recognition.onerror();
            recognition.onend();
        }
    }

    action.addEventListener('click', () => {
        if (action.disabled || busy) return;
        if (speech) stopSpeech();
        else if (text.value.trim()) generateDraft();
        else startSpeech();
    });

    async function generateDraft() {
        if (text.value.trim().length < 20 || speech || busy) return;
        busy = true;
        updateAction();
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
            updateAction();
        }
    }
})();
