(() => {
    const {base, storageKey, readSession, access, encrypt, decrypt, prepareSession, deviceReference} = window.RanchoOfflineStorage;
    const app = id => document.getElementById(id);
    const message = app('mensagem');
    const login = app('form-login');
    const form = app('novo-chamado');
    const gallery = app('intake-photos');
    const photoWidget = gallery.closest('[data-ticket-photos]');
    const imageTypes = new Set(['image/jpeg', 'image/png', 'image/webp']);
    const photosOf = draft => draft.photos ?? (draft.attachment ? [draft.attachment] : []);
    const attachmentFile = record => new File(
        [Uint8Array.from(atob(record.data), char => char.charCodeAt(0))],
        record.name, {type: record.type}
    );
    const licenseBanner = app('aviso-licenca');
    const operational = window.RanchoOfflineOperations;
    const decoder = new TextDecoder();
    const formatter = new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'America/Sao_Paulo', year: 'numeric', month: '2-digit', day: '2-digit',
    });
    let session = readSession();
    let fallbackUrl = new URL(location.href).searchParams.has('sem-rede');
    let serverReachable = null;
    let probeTimer;
    let retryAfter = 0;
    let checkingAccess = false;
    let loginPending = false;
    let accessLicenseBlocked = false;
    let expiredAccess = false;
    let connectionVersion = 0;
    let savingDraft = false;
    let openingOnline = false;
    let sentSinceOpening = false;
    let syncNoticeUntil = 0;
    let onlineOperation = false;
    let signingOut = false;
    let screenVersion = 0;
    let editing = null;

    function saveSession(next) {
        localStorage.setItem(storageKey, JSON.stringify(next));
        session = next;
    }

    function show(section, text = '') {
        for (const id of ['acesso', 'cadastro', 'bloqueio']) app(id).hidden = id !== section;
        message.textContent = text;
        message.hidden = !text;
        if (section !== 'cadastro') licenseBanner.hidden = true;
        app('offline-sync').hidden = section !== 'cadastro';
    }

    function navigate(path) {
        const url = new URL(path, base);
        if (location.pathname !== url.pathname || (fallbackUrl && location.search)) history.replaceState(null, '', url);
        fallbackUrl = false;
    }

    function block(text) {
        screenVersion++;
        form.reset();
        login.reset();
        app('pendentes').replaceChildren();
        operational.clear();
        app('usuario').textContent = '';
        editing = null;
        navigate('login');
        show('bloqueio', text);
    }

    function hex(value) {
        if (!/^(?:[a-f0-9]{2})+$/.test(value)) throw Error('Assinatura inválida.');
        return Uint8Array.from(value.match(/../g), pair => Number.parseInt(pair, 16));
    }

    async function validateLicense(snapshot) {
        const {licenca: license} = snapshot;
        try {
            const [payload, signature, extra] = license.code.split('.');
            if (extra !== undefined || license.code.length > 8192) return null;
            const pem = license.public_key.replace(/-----BEGIN PUBLIC KEY-----|-----END PUBLIC KEY-----|\s/g, '');
            const key = await crypto.subtle.importKey(
                'spki', Uint8Array.from(atob(pem), char => char.charCodeAt(0)),
                {name: 'RSASSA-PKCS1-v1_5', hash: 'SHA-256'}, false, ['verify']
            );
            const bytes = hex(payload);
            if (!await crypto.subtle.verify('RSASSA-PKCS1-v1_5', key, hex(signature), bytes)) return null;
            const claims = JSON.parse(decoder.decode(bytes));
            if (claims.version !== 1 || claims.installation !== license.installation ||
                !Number.isSafeInteger(claims.expires_at)) return null;

            return claims.expires_at;
        } catch {
            return null;
        }
    }

    async function check(snapshot) {
        const expires = await validateLicense(snapshot);
        if (session !== snapshot || signingOut) return false;
        const wall = Date.now();
        if (!Number.isFinite(snapshot.lastWall) || !Number.isFinite(snapshot.syncedWall)
            || !Number.isSafeInteger(snapshot.server_time) || !Number.isSafeInteger(snapshot.offline_until)
            || wall < snapshot.lastWall - 60000 || wall < snapshot.syncedWall - 60000) {
            block('O horário do aparelho mudou. Conecte-se para validar o acesso.');
            return false;
        }

        const now = snapshot.server_time + Math.max(wall, snapshot.lastWall, snapshot.syncedWall) / 1000
            - snapshot.syncedWall / 1000;
        if (!expires || now >= expires || snapshot.revokedLicense) {
            block('Licença indisponível ou vencida. Conecte-se para consultar a renovação.');
            return false;
        }
        if (now >= Math.min(snapshot.offline_until, snapshot.server_time + 72 * 3600)) {
            block('O prazo de uso offline terminou. Conecte-se para validar o acesso neste aparelho.');
            return false;
        }

        snapshot.lastWall = Math.max(wall, snapshot.lastWall);
        localStorage.setItem(storageKey, JSON.stringify(snapshot));

        const today = Date.parse(formatter.format(new Date(now * 1000)));
        const endDay = Date.parse(formatter.format(new Date(expires * 1000 - 1)));
        const days = (endDay - today) / 86400000;
        licenseBanner.hidden = days <= 0 || days > 30 || new Date(today).getUTCDay() !== 1;
        if (!licenseBanner.hidden) {
            licenseBanner.textContent = 'A licença vence em ' + days + ' dia(s). Entre em contato com o fornecedor para renovar.';
        }
        return true;
    }

    async function api(path, options = {}, token = session?.token) {
        const headers = {'Accept': 'application/json', ...options.headers};
        if (token) headers.Authorization = 'Bearer ' + token;
        const response = await fetch(new URL('api/' + path, base), {
            signal: AbortSignal.timeout(options.method === 'POST' ? 25000 : 4500),
            ...options, headers, credentials: 'omit', cache: 'no-store',
        });
        if (response.status === 429) {
            const seconds = Number(response.headers.get('Retry-After')) || 60;
            retryAfter = Date.now() + Math.max(5, seconds) * 1000;
        }
        return {response, data: await response.json().catch(() => ({}))};
    }

    async function applySession(data, token, refresh = false) {
        const next = await prepareSession(data, token);
        if (signingOut || (refresh && savingDraft) || readSession()?.token !== session?.token) return false;
        saveSession(next);
        return true;
    }

    async function entries(account) {
        return (await access('drafts', 'readonly', store => store.getAll())).filter(draft => draft.account === account);
    }

    async function fileRecord(file) {
        if (!(file instanceof File) || !file.size) return null;
        if (file.size > 5 * 1024 * 1024) throw Error('O anexo deve ter até 5 MB.');
        const bytes = new Uint8Array(await file.arrayBuffer());
        let binary = '';
        for (let offset = 0; offset < bytes.length; offset += 8192) {
            binary += String.fromCharCode(...bytes.subarray(offset, offset + 8192));
        }
        return {data: btoa(binary), name: file.name, type: file.type};
    }

    function multipart(fields, note, decoded) {
        const data = new FormData();
        for (const [key, value] of Object.entries(fields)) data.append(key, value);
        if (note) {
            if (decoded.attachment) data.append('attachment', attachmentFile(decoded.attachment));
        } else if (decoded.photos) {
            data.append('offline_photo_count', String(decoded.photos.length));
            for (const photo of decoded.photos) data.append('photos[]', attachmentFile(photo));
        } else if (decoded.attachment) {
            // Older cached app versions saved a single attachment under this key.
            data.append('photo', attachmentFile(decoded.attachment));
        }
        return data;
    }

    async function saveDraft(snapshot, data, files, kind = 'create', protocol = null) {
        const revision = editing?.kind === kind && editing?.protocol === protocol ? editing : null;
        let payload;
        if (kind === 'note') {
            payload = {fields: data, attachment: await fileRecord(files) ?? revision?.attachment ?? null};
        } else {
            const photos = [];
            if (snapshot.access?.intake !== true) {
                if (files.length > 5) throw Error('Selecione até 5 fotos.');
                for (const file of files) {
                    if (!imageTypes.has(file.type) && (file.type || !/\.(?:jpe?g|png|webp)$/i.test(file.name))) {
                        throw Error('Escolha fotos em JPG, PNG ou WebP.');
                    }
                    const photo = await fileRecord(file);
                    if (photo) photos.push(photo);
                }
                if (revision?.unrestoredPhotos && !photos.length) photos.push(...revision.unrestoredPhotos);
            }
            payload = {fields: data, photos};
        }
        const encrypted = await encrypt(snapshot.user.id, payload);
        if (!await check(snapshot)) return false;
        await access('drafts', 'readwrite', store => store.put({
            id: revision?.id ?? crypto.randomUUID(), account: snapshot.user.id, kind, protocol, ...encrypted,
        }));
        editing = null;
        return true;
    }

    async function list(snapshot) {
        const version = screenVersion;
        const drafts = await entries(snapshot.user.id);
        const rows = drafts.map(draft => {
            const row = document.createElement('li');
            row.className = 'list-group-item';
            row.textContent = (draft.kind === 'note' ? 'Andamento #' + draft.protocol + ' · ' : '') + (draft.error || 'Aguardando envio');
            if (draft.error) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-outline-secondary ms-2';
                button.textContent = 'Revisar';
                button.addEventListener('click', async () => {
                    if (!session || session.user.id !== draft.account || !await check(session)) return;
                    try {
                        const decoded = await decrypt(draft);
                        const fields = decoded.fields ?? decoded;
                        if (!session || session.user.id !== draft.account || app('cadastro').hidden) return;
                        editing = {id: draft.id, kind: draft.kind || 'create', protocol: draft.protocol ?? null, attachment: decoded.attachment};
                        if (draft.kind === 'note') {
                            operational.openNote(draft.protocol, fields.note);
                            if (decoded.attachment) show('cadastro', 'O anexo salvo será mantido se você não selecionar outro.');
                        } else {
                            form.reset();
                            form.elements.title.value = fields.title ?? '';
                            form.elements.description.value = fields.description ?? '';
                            if (!gallery.disabled) {
                                const photos = photosOf(decoded);
                                if (photoWidget.dataset.photosEnhanced === 'true') {
                                    photoWidget.dispatchEvent(new CustomEvent('rancho:photos-restore', {detail: photos.map(attachmentFile)}));
                                } else if (photos.length) {
                                    editing.unrestoredPhotos = photos;
                                    show('cadastro', 'As fotos salvas serão mantidas se você não selecionar outras.');
                                }
                            }
                            form.elements.title.focus();
                        }
                    } catch {
                        show('cadastro', 'Não foi possível recuperar o rascunho.');
                    }
                });
                row.append(button);
            }
            return row;
        });
        if (session?.user.id === snapshot.user.id && !app('cadastro').hidden && version === screenVersion) {
            app('pendentes').replaceChildren(...rows);
            if (!onlineOperation || drafts.length) {
                operational.sync(drafts.length ? drafts.length + ' pendência(s)' : 'Sincronizado', drafts.length ? 'warning' : 'success');
            }
        }
    }

    async function openCadastro(snapshot, text = '') {
        if (!await check(snapshot)) return false;
        const hidePhoto = !snapshot.access?.create || snapshot.access?.intake === true;
        if (gallery.disabled !== hidePhoto) {
            gallery.disabled = hidePhoto;
            if (hidePhoto) gallery.value = '';
            photoWidget.querySelector('[data-photo-tools]').hidden = hidePhoto || photoWidget.dataset.photosEnhanced !== 'true';
            photoWidget.querySelector('[data-photo-native]').hidden = hidePhoto || photoWidget.dataset.photosEnhanced === 'true';
            photoWidget.dispatchEvent(new Event('rancho:photo-permission'));
        }
        app('usuario').textContent = snapshot.user.name;
        navigate('cadastro');
        show('cadastro', text);
        app('offline-new-link').hidden = !snapshot.access?.create;
        app('novo-chamado').hidden = !snapshot.access?.create;
        app('novo-chamado').classList.toggle('d-grid', Boolean(snapshot.access?.create));
        await list(snapshot);
        if (session === snapshot && !signingOut) {
            document.dispatchEvent(new CustomEvent('rancho:guide-ready', {detail: {account: snapshot.user.id}}));
        }
        return true;
    }

    function handleDenial(response, data) {
        if (data.code === 'license_inactive' && session) {
            saveSession({...session, revokedLicense: true});
            block(data.message);
            return true;
        }
        if (response.status === 401) {
            screenVersion++;
            session = null;
            sentSinceOpening = false;
            syncNoticeUntil = 0;
            localStorage.removeItem(storageKey);
            form.reset();
            app('pendentes').replaceChildren();
            operational.clear();
            app('usuario').textContent = '';
            editing = null;
            navigate('login');
            expiredAccess = true;
            show('acesso', 'O acesso deste aparelho expirou. Entre novamente.');
            updateLoginAvailability();
            return true;
        }
        return false;
    }

    function updateLoginAvailability() {
        const ready = serverReachable === true && navigator.onLine;
        login.querySelector('button[type="submit"]').disabled = !ready || loginPending;
        app('offline-online-login').hidden = !ready;
        app('offline-setup-link').hidden = !ready;
    }

    function connected() {
        serverReachable = true;
        operational.connectivity('online');
        updateLoginAvailability();
    }

    function unavailable() {
        serverReachable = false;
        operational.connectivity('offline');
        updateLoginAvailability();
    }

    function reconnecting() {
        if (serverReachable !== true) operational.connectivity('reconnecting');
    }

    function scheduleProbe() {
        clearTimeout(probeTimer);
        if (!openingOnline && !document.hidden) {
            probeTimer = setTimeout(refreshConnection, Math.max(5000, retryAfter - Date.now()));
        }
    }

    async function probeAccess() {
        if (checkingAccess || onlineOperation || loginPending) return;
        checkingAccess = true;
        const version = connectionVersion;
        reconnecting();
        try {
            // A 401 from Laravel proves the server is reachable; it does not sign the device in.
            const response = await fetch(new URL('sincronizacao', base), {
                headers: {'Accept': 'application/json'}, credentials: 'same-origin', redirect: 'manual',
                cache: 'no-store', signal: AbortSignal.timeout(4000),
            });
            if (version !== connectionVersion || session || signingOut || !navigator.onLine) return;
            const data = await response.json().catch(() => null);
            if (version !== connectionVersion || session || signingOut || !navigator.onLine) return;
            if (response.status === 403 && data?.code === 'license_inactive') {
                connected();
                accessLicenseBlocked = true;
                block(data.message);
            } else if ((response.ok && Number.isSafeInteger(data?.user)) ||
                ([401, 403].includes(response.status) && typeof data?.message === 'string')) {
                connected();
                if (expiredAccess && !document.hidden && !login.elements.login.value && !login.elements.password.value &&
                    (response.ok || response.status === 401)) {
                    openingOnline = true;
                    location.replace(new URL('entrar', base).href);
                    return;
                }
                if (accessLicenseBlocked) {
                    accessLicenseBlocked = false;
                    show('acesso');
                }
            } else {
                unavailable();
            }
        } catch {
            if (version === connectionVersion && !session) unavailable();
        } finally {
            checkingAccess = false;
            scheduleProbe();
        }
    }

    function refreshConnection() {
        if (openingOnline || signingOut || document.hidden) return;
        if (!navigator.onLine) {
            unavailable();
            scheduleProbe();
            return;
        }
        if (Date.now() < retryAfter) {
            scheduleProbe();
            return;
        }
        if (session) synchronize();
        else probeAccess();
    }

    function hasUnsavedFields() {
        const note = app('offline-note');
        return savingDraft || Boolean(editing) || (!form.hidden &&
            Boolean(form.elements.title.value || form.elements.description.value || gallery.files.length)) ||
            (!note.hidden && Boolean(note.elements.note.value || note.elements.attachment.files.length));
    }

    function mayReturnOnline(snapshot) {
        return serverReachable && session === snapshot && !signingOut &&
            navigator.onLine && !document.hidden && !hasUnsavedFields() && !document.querySelector('dialog[open]');
    }

    async function returnToOnline(snapshot) {
        if (!mayReturnOnline(snapshot)) return;
        // Use the existing web session; a device token must never start a browser session.
        const web = await fetch(new URL('sincronizacao', base), {
            headers: {'Accept': 'application/json'}, credentials: 'same-origin', redirect: 'manual',
            cache: 'no-store', signal: AbortSignal.timeout(4500),
        });
        if (web.status >= 500) {
            unavailable();
            return;
        }
        const account = web.ok ? (await web.json())?.user : null;
        if ((web.ok && account !== snapshot.user.id) || (!web.ok && web.status !== 401)) return;
        if (syncNoticeUntil > Date.now()) {
            await new Promise(resolve => setTimeout(resolve, syncNoticeUntil - Date.now()));
        }
        const drafts = await entries(snapshot.user.id);
        if (drafts.length || !mayReturnOnline(snapshot)) return;

        if (sentSinceOpening) {
            try { sessionStorage.setItem(storageKey + ':synced-account', String(snapshot.user.id)); } catch {}
        }
        openingOnline = true;
        location.replace(web.status === 401 ? new URL('entrar', base).href : base.href);
    }

    async function synchronize() {
        if (!session || !navigator.onLine || onlineOperation || signingOut || savingDraft ||
            openingOnline || Date.now() < retryAfter) return;
        onlineOperation = true;
        const token = session.token;
        const version = connectionVersion;
        reconnecting();
        try {
            const {response, data} = await api('offline/session', {}, token);
            if (session?.token !== token || signingOut || version !== connectionVersion || !navigator.onLine) return;
            if (response.ok || [401, 403, 429].includes(response.status)) connected();
            if (handleDenial(response, data)) return;
            if (!response.ok) {
                if (response.status >= 500) unavailable();
                operational.sync('Envio pendente', 'warning');
                return;
            }
            if (!await applySession(data, token, true)) return;
            const snapshot = session;
            if (!await openCadastro(snapshot, message.textContent)) return;
            let sent = false;
            for (const draft of await entries(snapshot.user.id)) {
                if (draft.error || draft.id === editing?.id) continue;
                if (session !== snapshot || signingOut || !await check(snapshot)) return;
                const decoded = await decrypt(draft);
                if (session !== snapshot || signingOut) return;
                const fields = {...(decoded.fields ?? decoded), submission_key: draft.id, queue_user: snapshot.user.id};
                const note = draft.kind === 'note';
                if (note) fields.action = 'anotar';
                const path = note ? 'offline/chamados/' + draft.protocol + '/andamento' : 'offline/chamados';
                operational.sync('Sincronizando…', 'primary');
                const result = await api(path, {method: 'POST',
                    body: multipart(fields, note, decoded),
                }, token);
                if (session !== snapshot || signingOut) return;
                if (handleDenial(result.response, result.data)) return;
                if ([403, 404, 409, 413, 422].includes(result.response.status)) {
                    draft.error = result.response.status === 413
                        ? 'O servidor não aceitou o tamanho total das fotos. Remova algumas e tente novamente.'
                        : Object.values(result.data.errors || {}).flat().join(' ') ||
                            result.data.message || 'O servidor não aceitou este registro. Revise antes de reenviar.';
                    await access('drafts', 'readwrite', store => store.put(draft));
                } else if (result.response.ok && result.data.id) {
                    await access('drafts', 'readwrite', store => store.delete(draft.id));
                    sent = sentSinceOpening = true;
                } else {
                    if (result.response.status >= 500) unavailable();
                    show('cadastro', 'Envio pendente. O sistema tentará novamente.');
                    break;
                }
            }
            if (session !== snapshot || signingOut) return;
            const remaining = await entries(snapshot.user.id);
            if (sent) {
                if (!remaining.length) syncNoticeUntil = Date.now() + 900;
                show('cadastro', remaining.length ? 'Parte dos dados foi enviada. Confira os envios pendentes.'
                    : 'Dados sincronizados com o servidor.');
            }
            await list(snapshot);
            if (!remaining.length) {
                operational.sync('Sincronizado', 'success');
                if (serverReachable) await returnToOnline(snapshot);
            }
        } catch {
            unavailable();
            operational.sync('Envio pendente', 'warning');
        } finally {
            onlineOperation = false;
            scheduleProbe();
        }
    }

    login.addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.submitter;
        if (signingOut || button.disabled || !serverReachable || loginPending) return;
        loginPending = true;
        updateLoginAvailability();
        try {
            const body = Object.fromEntries(new FormData(login));
            body.device_name = 'Aplicativo Rancho';
            body.device_reference = deviceReference();
            const {response, data} = await api('login-token', {
                method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body),
            }, null);
            if (data.code === 'license_inactive') {
                accessLicenseBlocked = true;
                block(data.message);
            } else if (response.ok) {
                await applySession(data, data.token);
                login.reset();
                app('otp-field').hidden = true;
                if (await openCadastro(session)) await synchronize();
            } else {
                if (response.status >= 500) unavailable();
                app('otp-field').hidden = data.code !== 'totp_required';
                show('acesso', data.message || 'Não foi possível entrar.');
            }
        } catch {
            unavailable();
            show('acesso', 'Não foi possível entrar. Tente novamente quando o Rancho estiver conectado.');
        } finally {
            loginPending = false;
            updateLoginAvailability();
            scheduleProbe();
        }
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.submitter;
        const snapshot = session;
        if (!snapshot?.access?.create || signingOut || button.disabled || savingDraft) return;
        savingDraft = true;
        button.disabled = true;
        try {
            if (!await check(snapshot)) return;
            const body = new FormData(form);
            const photos = body.getAll('photos[]').filter(file => file instanceof File && file.size);
            const fields = {title: body.get('title'), description: body.get('description'), offline_intake: '1'};
            if (!await saveDraft(snapshot, fields, photos)) return;
            if (session !== snapshot || signingOut) return;
            form.reset();
            show('cadastro', 'Salvo neste aparelho. Aguardando protocolo do servidor.');
            await list(snapshot);
        } catch (error) {
            if (session === snapshot && !signingOut) show('cadastro',
                /5 MB|5 fotos|JPG/.test(error.message || '') ? error.message : 'Não foi possível salvar. Os campos continuam preenchidos.');
        } finally {
            savingDraft = false;
            button.disabled = false;
            synchronize();
        }
    });

    app('offline-note-close').addEventListener('click', () => {
        if (editing?.kind === 'note') editing = null;
    });

    operational.note(async (event, protocol, body) => {
        const snapshot = session;
        const button = event.submitter;
        if (!snapshot || signingOut || !Number.isSafeInteger(protocol) || button.disabled || savingDraft) return;
        savingDraft = true;
        button.disabled = true;
        try {
            if (!await check(snapshot)) return;
            if (!await saveDraft(snapshot, {note: body.get('note')}, body.get('attachment'), 'note', protocol)) return;
            operational.closeNote();
            show('cadastro', 'Andamento guardado neste aparelho.');
            await list(snapshot);
        } catch (error) {
            if (session === snapshot) show('cadastro', error.message?.includes('5 MB') ? error.message : 'Não foi possível guardar o andamento.');
        } finally {
            savingDraft = false;
            button.disabled = false;
            synchronize();
        }
    });

    async function logout() {
        if (signingOut) return;
        signingOut = true;
        screenVersion++;
        const token = session?.token;
        let revoked = !token;
        session = null;
        sentSinceOpening = false;
        syncNoticeUntil = 0;
        localStorage.removeItem(storageKey);
        form.reset();
        login.reset();
        app('pendentes').replaceChildren();
        operational.clear();
        app('usuario').textContent = '';
        editing = null;
        navigate('login');
        show('acesso', 'Acesso removido deste aparelho.');
        try {
            if (token && navigator.onLine) {
                const result = await api('logout-token', {
                    method: 'POST', signal: AbortSignal.timeout(5000),
                }, token);
                revoked = result.response.ok || result.response.status === 401;
            }
        } catch {
            // Local logout also works without a connection.
        } finally {
            signingOut = false;
        }
        if (!session && !revoked) show('acesso', 'Acesso removido deste aparelho. A revogação no servidor depende de conexão.');
        refreshConnection();
    }

    app('sair').addEventListener('click', logout);
    app('sair-bloqueio').addEventListener('click', logout);
    app('offline-online-login').addEventListener('click', event => {
        if (!navigator.onLine || !serverReachable) event.preventDefault();
    });
    window.addEventListener('online', refreshConnection);
    window.addEventListener('offline', () => {
        connectionVersion++;
        unavailable();
        scheduleProbe();
    });
    window.addEventListener('storage', event => {
        if (event.key !== storageKey) return;
        const latest = readSession();
        if (latest?.token !== session?.token || latest?.revokedLicense !== session?.revokedLicense) location.reload();
    });

    async function start() {
        updateLoginAvailability();
        if (!navigator.onLine || fallbackUrl) unavailable();
        if (!isSecureContext || !crypto.subtle) {
            show('bloqueio', 'Abra o endereço HTTPS do Rancho para habilitar Chamados Off-line.');
            return;
        }
        if (session?.token) {
            await openCadastro(session);
        } else {
            navigate('login');
            show('acesso');
        }
        refreshConnection();
        setInterval(() => { if (session && !app('cadastro').hidden) check(session); }, 15000);
        window.addEventListener('focus', refreshConnection);
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) clearTimeout(probeTimer);
            else {
                if (session && !app('cadastro').hidden) check(session);
                refreshConnection();
            }
        });
    }

    start().catch(() => block('Não foi possível abrir o armazenamento offline deste aparelho.'));
})();
