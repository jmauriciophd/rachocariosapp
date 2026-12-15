(() => {
    'use strict';
    const root = document.querySelector('[data-canario-pilot]');
    if (!root || window.top !== window.self) {
        if (root) root.hidden = true;
        return;
    }
    const button = root.querySelector('.canario-launcher');
    const panel = root.querySelector('.canario-panel');
    const form = root.querySelector('.canario-form');
    const input = form?.querySelector('input');
    const send = form?.querySelector('button');
    const state = root.querySelector('[data-canario-state]');
    const close = root.querySelector('[data-canario-close]');
    const log = root.querySelector('.canario-log');
    const storageKey = 'rancho.canario.position.' + root.dataset.account;
    const idle = state.textContent;
    const initial = log.firstElementChild.textContent;
    let pending, drag, skipClick = false, anchor = null;
    const mascot = root.querySelector('[data-canario-mascot]');
    const soundButton = root.querySelector('[data-canario-sound]');
    const Sound = window.AudioContext || window.webkitAudioContext;
    let audio, sound = false, animation;

    function sing() {
        if (!mascot || panel.hidden || !navigator.onLine) return;
        mascot.classList.remove('is-singing');
        void mascot.offsetWidth;
        mascot.classList.add('is-singing');
        clearTimeout(animation);
        animation = setTimeout(() => mascot.classList.remove('is-singing'), 1450);
        if (!sound || audio?.state !== 'running') return;
        const now = audio.currentTime;
        for (const [i, delay] of [0, .145, .32].entries()) {
            const start = now + delay;
            const oscillator = audio.createOscillator();
            const volume = audio.createGain();
            oscillator.frequency.setValueAtTime(1580 + 210 * i, start);
            oscillator.frequency.exponentialRampToValueAtTime(2650 + 140 * i, start + .046);
            oscillator.frequency.exponentialRampToValueAtTime(1850 + 150 * i, start + .105);
            volume.gain.setValueAtTime(.001, start);
            volume.gain.exponentialRampToValueAtTime(.024, start + .02);
            volume.gain.exponentialRampToValueAtTime(.001, start + .112);
            oscillator.connect(volume);
            volume.connect(audio.destination);
            oscillator.start(start);
            oscillator.stop(start + .12);
            oscillator.onended = () => { oscillator.disconnect(); volume.disconnect(); };
        }
    }
    if (Sound && soundButton) {
        soundButton.hidden = false;
        soundButton.addEventListener('click', async () => {
            soundButton.disabled = true;
            try {
                if (sound) {
                    sound = false;
                    await audio.suspend();
                } else {
                    audio ??= new Sound();
                    await audio.resume();
                    sound = audio.state === 'running';
                }
            } catch {
                sound = false;
            } finally {
                soundButton.setAttribute('aria-pressed', String(sound));
                soundButton.textContent = sound ? 'Som ligado' : 'Som desligado';
                soundButton.disabled = false;
            }
            if (sound) sing();
        });
    }


    function area() {
        const viewport = window.visualViewport;
        return {x: viewport?.offsetLeft || 0, y: viewport?.offsetTop || 0,
            w: viewport?.width || window.innerWidth, h: viewport?.height || window.innerHeight};
    }
    const clamp = (v, min, max) => Math.min(Math.max(min, max), Math.max(min, v));
    function place(x, y, remember = false) {
        const {x: l, y: t, w, h} = area();
        const rect = root.getBoundingClientRect();
        const left = clamp(x, l + 10, l + w - rect.width - 10);
        const top = clamp(y, t + 10, t + h - rect.height - (w < 720 ? 72 : 10));
        Object.assign(root.style, {left: left + 'px', top: top + 'px', right: 'auto', bottom: 'auto'});
        if (remember) {
            anchor = [(left - l) / w, (top - t) / h];
            try { localStorage.setItem(storageKey, JSON.stringify(anchor)); } catch {}
        }
        fitPanel();
    }
    function fitPanel() {
        if (panel.hidden) return;
        const {x, y, w, h} = area();
        panel.style.maxHeight = Math.max(50, h - 24) + 'px';
        const r = root.getBoundingClientRect();
        const p = panel.getBoundingClientRect();
        const above = r.top - p.height - 8;
        const below = r.bottom + 8;
        const roomBelow = y + h - below;
        const nextY = above >= y + 10 ? above : roomBelow >= p.height + 10 ? below : y + 10;
        panel.style.left = clamp(r.right - p.width, x + 10, x + w - p.width - 10) + 'px';
        panel.style.top = clamp(nextY, y + 10, y + h - p.height - 10) + 'px';
    }
    function restore() {
        if (anchor) {
            const a = area();
            place(a.x + anchor[0] * a.w, a.y + anchor[1] * a.h);
        } else fitPanel();
    }
    try {
        const saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
        if (Array.isArray(saved) && saved.length === 2 &&
            saved.every(n => Number.isFinite(n) && n >= 0 && n <= 1)) anchor = saved;
    } catch {}
    restore();

    function expanded(value, focus = true) {
        const opening = value && panel.hidden;
        panel.hidden = !value;
        button.setAttribute('aria-expanded', String(value));
        if (value) {
            fitPanel();
            if (opening) sing();
            if (focus) close.focus({preventScroll: true});
        } else if (focus) button.focus({preventScroll: true});
    }
    button.addEventListener('click', e => {
        if (skipClick && e.detail !== 0) { skipClick = false; return; }
        expanded(panel.hidden);
    });
    close.addEventListener('click', () => expanded(false));
    root.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !panel.hidden) { e.stopPropagation(); expanded(false); }
    });
    button.addEventListener('keydown', e => {
        const step = {ArrowLeft: [-22, 0], ArrowRight: [22, 0], ArrowUp: [0, -22], ArrowDown: [0, 22]}[e.key];
        if (!e.altKey || !step) return;
        e.preventDefault();
        const r = root.getBoundingClientRect();
        place(r.left + step[0], r.top + step[1], true);
    });
    button.addEventListener('pointerdown', e => {
        if (!e.isPrimary || e.button !== 0) return;
        const r = root.getBoundingClientRect();
        skipClick = false;
        drag = {id: e.pointerId, x: e.clientX, y: e.clientY, dx: e.clientX - r.left, dy: e.clientY - r.top};
        button.setPointerCapture(e.pointerId);
    });
    button.addEventListener('pointermove', e => {
        if (drag?.id !== e.pointerId) return;
        if (skipClick || Math.hypot(drag.x - e.clientX, drag.y - e.clientY) > 7) {
            skipClick = true;
            place(e.clientX - drag.dx, e.clientY - drag.dy);
        }
    });
    function endDrag(e) {
        if (drag?.id !== e.pointerId) return;
        if (skipClick) {
            const r = root.getBoundingClientRect();
            place(r.left, r.top, true);
        }
        drag = null;
    }
    button.addEventListener('pointerup', endDrag);
    button.addEventListener('pointercancel', endDrag);
    window.addEventListener('resize', restore);
    window.visualViewport?.addEventListener('resize', restore);
    window.visualViewport?.addEventListener('scroll', restore);
    new ResizeObserver(fitPanel).observe(panel);

    function add(tag, msg, parent = log) {
        const el = document.createElement(tag);
        el.textContent = msg;
        parent.append(el);
        return el;
    }
    function link(parent, url, name) {
        try {
            const safe = new URL(url, location.href);
            if (safe.origin !== location.origin) return;
            const a = add('a', name, parent);
            a.href = safe.href;
        } catch {}
    }
    function pruneAndScroll() {
        while (log.childElementCount > 36) log.firstElementChild.remove();
        log.scrollTop = log.scrollHeight;
        fitPanel();
    }
    function render(result) {
        add('p', result.message || 'Não consegui concluir a consulta.');
        if (result.tickets?.length) {
            const list = add('ul', '');
            for (const t of result.tickets) link(add('li', '', list), t.url, '#' + t.id + ' · ' + t.title + ' · ' + t.status);
        }
        for (const group of result.groups || []) {
            add('h3', group.label);
            const list = add('ul', '');
            for (const item of group.items) {
                const li = add('li', item.url ? '' : item.title, list);
                if (item.url) link(li, item.url, item.title);
            }
        }
        for (const item of result.links || []) link(add('p', ''), item.url, item.title);
        if (result.report) {
            const list = add('ul', '');
            for (const [metric, value] of Object.entries(result.report)) add('li', metric + ': ' + value, list);
            link(add('p', ''), result.url, 'Abrir relatório com o mesmo filtro');
        }
        pruneAndScroll();
    }
    function offline() {
        state.textContent = 'Sem conexão · use Chamados off-line';
        pending?.abort();
    }
    window.addEventListener('offline', offline);
    window.addEventListener('online', () => { state.textContent = root.dataset.endpoint ? 'Conexão voltou · tente a consulta' : idle; });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        pending?.abort();
        log.replaceChildren();
        add('p', initial);
        if (input) input.value = '';
        expanded(false, false);
    });
    if (!navigator.onLine) offline();
    if (!form || !root.dataset.endpoint) return;
    for (const suggestion of root.querySelectorAll('[data-query]')) {
        suggestion.addEventListener('click', () => {
            if (pending) return;
            input.value = suggestion.dataset.query;
            form.requestSubmit();
        });
    }
    form.addEventListener('submit', e => {
        e.preventDefault();
        query(input.value);
    });

    function startFrom(field) {
        const current = field.value.trim();
        expanded(true, false);
        if (!current) { input.focus({preventScroll: true}); return; }
        query(current);
    }
    for (const box of document.querySelectorAll('[data-quick-search]')) {
        const controls = box.querySelector('[data-canario-search-controls]');
        const field = box.querySelector('[data-quick-query]');
        const defaultButton = box.querySelector('.rancho-search-submit');
        const searchForm = field?.form;
        if (!controls || !field || !defaultButton || !searchForm) continue;
        const standard = controls.querySelector('[data-canario-search="standard"]');
        controls.hidden = false;
        controls.querySelector('[data-canario-search="ask"]').addEventListener('click', () => startFrom(field));
        let allowStandard = false;
        standard.addEventListener('click', () => {
            allowStandard = true;
            try { searchForm.requestSubmit(defaultButton); } finally { allowStandard = false; }
        });
        searchForm.addEventListener('submit', e => {
            // Keep normal filter buttons, browser fallback and backup folder validation intact.
            if (allowStandard || root.dataset.context === 'backup' ||
                e.submitter !== defaultButton || !field.value.trim() || !navigator.onLine) return;
            e.preventDefault();
            e.stopImmediatePropagation();
            box.querySelector('[data-quick-suggestions]')?.setAttribute('hidden', '');
            if (field.hasAttribute('aria-expanded')) field.setAttribute('aria-expanded', 'false');
            startFrom(field);
        }, true);
    }

    async function query(value) {
        if (pending || !value.trim()) return;
        if (!navigator.onLine) { offline(); return; }
        const text = value.trim();
        add('p', text).className = 'canario-user';
        input.value = '';
        send.disabled = true;
        state.textContent = 'Consultando o Rancho…';
        pruneAndScroll();
        const controller = new AbortController();
        pending = controller;
        const timer = setTimeout(() => controller.abort(), 9000);
        try {
            const response = await fetch(root.dataset.endpoint, {
                method: 'POST', credentials: 'same-origin', cache: 'no-store', redirect: 'manual',
                signal: controller.signal,
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf},
                body: JSON.stringify({message: text, context: root.dataset.context})
            });
            if (!response.ok) {
                const errors = {
                    401: 'Entre novamente para consultar.', 419: 'Sua sessão expirou. Entre novamente.',
                    403: 'Seu perfil não permite essa consulta.', 404: 'O complemento está desativado ou indisponível.',
                    422: 'Digite uma consulta de até 180 caracteres.', 429: 'Muitas consultas. Aguarde um instante.',
                    503: 'O servidor do Rancho não está disponível.'
                };
                state.textContent = errors[response.status] || 'Consulta indisponível. Use os atalhos abaixo.';
                return;
            }
            render(await response.json());
            state.textContent = idle;
            sing();
        } catch {
            if (!navigator.onLine) offline();
            else state.textContent = 'Sem resposta do servidor. Tente novamente ou use os atalhos.';
        } finally {
            clearTimeout(timer);
            pending = null;
            send.disabled = false;
        }
    }
})();
