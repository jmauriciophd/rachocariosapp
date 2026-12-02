(() => {
    const base = new URL('../', document.currentScript.src);
    const storageKey = 'rancho-offline:' + base.pathname;
    const app = id => document.getElementById(id);
    const message = app('mensagem');
    const login = app('form-login');
    const form = app('novo-chamado');
    const licenseBanner = app('aviso-licenca');
    const operational = window.RanchoOfflineOperations;
    const encoder = new TextEncoder();
    const decoder = new TextDecoder();
    const formatter = new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'America/Sao_Paulo', year: 'numeric', month: '2-digit', day: '2-digit',
    });
    let session = readSession();
    let onlineOperation = false;
    let signingOut = false;
    let screenVersion = 0;
    let editing = null;

    function readSession() {
        try {
            return JSON.parse(localStorage.getItem(storageKey)) || null;
        } catch {
            return null;
        }
    }

    function saveSession(next) {
        localStorage.setItem(storageKey, JSON.stringify(next));
        session = next;
    }

    function show(section, text = '') {
        for (const id of ['acesso', 'cadastro', 'bloqueio']) app(id).hidden = id !== section;
        message.textContent = text;
        message.hidden = !text;
        if (section !== 'cadastro') licenseBanner.hidden = true;
    }

    function navigate(path) {
        const url = new URL(path, base);
        if (location.pathname !== url.pathname) history.replaceState(null, '', url);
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
            ...options, headers, credentials: 'omit', cache: 'no-store',
        });
        return {response, data: await response.json().catch(() => ({}))};
    }

    async function applySession(data, token) {
        if (!token || !Number.isSafeInteger(data.user?.id) || !data.catalogs || !data.licenca?.code) {
            throw Error('O servidor enviou uma sessão incompleta.');
        }
        const {operations, ...metadata} = data;
        if (operations) {
            const account = data.user.id;
            const encrypted = await encrypt(account, operations);
            await access('snapshots', 'readwrite', store => store.put({account, ...encrypted}, account));
        }
        if (signingOut) return;
        const wall = Date.now();
        saveSession({...metadata, token, syncedWall: wall, lastWall: wall});
    }

    const db = new Promise((resolve, reject) => {
        const request = indexedDB.open(storageKey, 2);
        request.onupgradeneeded = event => {
            if (event.oldVersion < 1) {
                request.result.createObjectStore('drafts', {keyPath: 'id'});
                request.result.createObjectStore('keys');
            }
            if (event.oldVersion < 2) request.result.createObjectStore('snapshots');
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
    db.catch(() => {});

    async function access(store, mode, action) {
        const database = await db;
        return new Promise((resolve, reject) => {
            const transaction = database.transaction(store, mode);
            const result = action(transaction.objectStore(store));
            transaction.oncomplete = () => resolve(result.result);
            transaction.onabort = () => reject(transaction.error);
        });
    }

    async function accountKey(account) {
        const existing = await access('keys', 'readonly', store => store.get(account));
        if (existing) return existing;
        const candidate = await crypto.subtle.generateKey({name: 'AES-GCM', length: 256}, false, ['encrypt', 'decrypt']);
        try {
            await access('keys', 'readwrite', store => store.add(candidate, account));
            return candidate;
        } catch (error) {
            const winner = await access('keys', 'readonly', store => store.get(account));
            if (winner) return winner;
            throw error;
        }
    }

    async function entries(account) {
        return (await access('drafts', 'readonly', store => store.getAll())).filter(draft => draft.account === account);
    }

    async function decrypt(draft) {
        return JSON.parse(decoder.decode(await crypto.subtle.decrypt(
            {name: 'AES-GCM', iv: draft.iv}, await accountKey(draft.account), draft.encrypted
        )));
    }

    async function encrypt(account, value) {
        const iv = crypto.getRandomValues(new Uint8Array(12));
        const encrypted = await crypto.subtle.encrypt({name: 'AES-GCM', iv},
            await accountKey(account), encoder.encode(JSON.stringify(value)));
        return {iv, encrypted};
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

    function multipart(fields, fieldName, record) {
        const data = new FormData();
        for (const [key, value] of Object.entries(fields)) data.append(key, value);
        if (record) {
            const bytes = Uint8Array.from(atob(record.data), char => char.charCodeAt(0));
            data.append(fieldName, new Blob([bytes], {type: record.type}), record.name);
        }
        return data;
    }

    async function saveDraft(snapshot, data, file, kind = 'create', protocol = null) {
        const attachment = await fileRecord(file);
        const encrypted = await encrypt(snapshot.user.id, {fields: data, attachment});
        if (!await check(snapshot)) return false;
        await access('drafts', 'readwrite', store => store.put({
            id: editing?.kind === kind && editing?.protocol === protocol ? editing.id : crypto.randomUUID(), account: snapshot.user.id, kind, protocol, ...encrypted,
        }));
        editing = null;
        return true;
    }

    function options(field, values, empty = 'Selecione') {
        const selected = field.value;
        field.replaceChildren(new Option(empty, ''), ...values.map(([value, label]) => new Option(label, value)));
        if ([...field.options].some(option => option.value === selected)) field.value = selected;
    }

    function syncLocation() {
        const fields = form.elements;
        if (session?.access?.intake) return;
        const location = session?.catalogs.locations.find(item => String(item.id) === fields.hotel_location_id.value);
        if (location) {
            fields.area.value = location.area;
            fields.location.value = location.name;
        }
        fields.area.disabled = !!location;
        fields.location.readOnly = !!location;
        const suite = fields.area.value === 'suites';
        app('ocupacao').hidden = !suite;
        fields.occupancy.required = suite;
        fields.occupancy.disabled = !suite;
    }

    function catalogs(snapshot) {
        const data = snapshot.catalogs;
        const intake = snapshot.access?.intake === true;
        app('offline-advanced').hidden = intake;
        app('offline-advanced').disabled = intake;
        app('offline-photo').hidden = intake;
        form.elements.photo.disabled = intake;
        form.hidden = snapshot.access?.create === false;
        const fields = form.elements;
        options(fields.hotel_location_id, data.locations.map(item => [item.id, item.name]), 'Informar local manualmente');
        options(fields.area, Object.entries(data.areas));
        options(fields.category, Object.entries(data.categories));
        options(fields.request_type_id, data.types.map(item => [item.id, item.name]));
        options(fields.priority, Object.entries(data.priorities));
        syncLocation();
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
                        editing = {id: draft.id, kind: draft.kind || 'create', protocol: draft.protocol ?? null};
                        if (draft.kind === 'note') {
                            operational.openNote(draft.protocol, fields.note);
                        } else {
                            for (const [name, value] of Object.entries(fields)) {
                                if (form.elements[name]) form.elements[name].value = value;
                            }
                            syncLocation();
                            form.elements.title.focus();
                        }
                        if (decoded.attachment) show('cadastro', 'Selecione novamente o anexo, se necessário.');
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
        catalogs(snapshot);
        app('usuario').textContent = snapshot.user.name;
        navigate('cadastro');
        show('cadastro', text);
        const cached = await access('snapshots', 'readonly', store => store.get(snapshot.user.id));
        const localData = cached ? await decrypt(cached) : {};
        if (session === snapshot && !signingOut) operational.render(localData);
        await list(snapshot);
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
            localStorage.removeItem(storageKey);
            form.reset();
            app('pendentes').replaceChildren();
            operational.clear();
            app('usuario').textContent = '';
            editing = null;
            navigate('login');
            show('acesso', 'O acesso deste aparelho expirou. Entre novamente.');
            return true;
        }
        return false;
    }

    async function synchronize() {
        if (!session || !navigator.onLine || onlineOperation || signingOut) return;
        onlineOperation = true;
        operational.sync('Sincronizando…', 'primary');
        const token = session.token;
        try {
            const {response, data} = await api('offline/session', {}, token);
            if (session?.token !== token || signingOut) return;
            if (handleDenial(response, data)) return;
            if (!response.ok) {
                operational.connectivity(false);
                operational.sync('Envio pendente', 'warning');
                return;
            }
            operational.connectivity(true);
            await applySession(data, token);
            const snapshot = session;
            if (!await openCadastro(snapshot)) return;
            let protocol;
            for (const draft of await entries(snapshot.user.id)) {
                if (draft.error) continue;
                if (session !== snapshot || signingOut || !await check(snapshot)) return;
                const decoded = await decrypt(draft);
                if (session !== snapshot || signingOut) return;
                const fields = {...(decoded.fields ?? decoded), submission_key: draft.id, queue_user: snapshot.user.id};
                const note = draft.kind === 'note';
                if (note) fields.action = 'anotar';
                const path = note ? 'offline/chamados/' + draft.protocol + '/andamento' : 'offline/chamados';
                const result = await api(path, {method: 'POST',
                    body: multipart(fields, note ? 'attachment' : 'photo', decoded.attachment),
                }, token);
                if (session !== snapshot || signingOut) return;
                if (handleDenial(result.response, result.data)) return;
                if ([403, 404, 409, 413, 422].includes(result.response.status)) {
                    draft.error = Object.values(result.data.errors || {}).flat().join(' ') ||
                        result.data.message || 'O servidor não aceitou este registro. Revise antes de reenviar.';
                    await access('drafts', 'readwrite', store => store.put(draft));
                } else if (result.response.ok && result.data.id) {
                    protocol = result.data.id;
                    await access('drafts', 'readwrite', store => store.delete(draft.id));
                } else {
                    show('cadastro', 'Envio pendente. O sistema tentará novamente.');
                    break;
                }
            }
            if (session === snapshot && !signingOut) {
                if (protocol) {
                    show('cadastro', 'Dados sincronizados com sucesso. Protocolo #' + protocol + '.');
                    const refreshed = await api('offline/session', {}, token);
                    if (refreshed.response.ok && session === snapshot && !signingOut) {
                        await applySession(refreshed.data, token);
                        await openCadastro(session, 'Dados sincronizados com sucesso. Protocolo #' + protocol + '.');
                    }
                }
                await list(session);
                if (!(await entries(session.user.id)).length) operational.sync('Sincronizado', 'success');
            }
        } catch {
            operational.connectivity(false);
            operational.sync('Envio pendente', 'warning');
            if (session?.token === token && !app('cadastro').hidden) {
                show('cadastro', 'Sem comunicação com o servidor. Os rascunhos continuam neste aparelho.');
            }
        } finally {
            onlineOperation = false;
        }
    }

    login.addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.submitter;
        if (signingOut || button.disabled) return;
        button.disabled = true;
        try {
            const body = Object.fromEntries(new FormData(login));
            body.device_name = (navigator.userAgent || 'Navegador').slice(0, 255);
            const {response, data} = await api('login-token', {
                method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body),
            }, null);
            if (data.code === 'license_inactive') {
                block(data.message);
            } else if (response.ok) {
                await applySession(data, data.token);
                login.reset();
                app('otp-field').hidden = true;
                if (await openCadastro(session)) await synchronize();
            } else {
                app('otp-field').hidden = data.code !== 'totp_required';
                show('acesso', data.message || 'Não foi possível entrar.');
            }
        } catch {
            show('acesso', 'O primeiro acesso precisa de conexão com o servidor do Rancho e armazenamento disponível.');
        } finally {
            button.disabled = false;
        }
    });

    form.elements.area.addEventListener('change', syncLocation);
    form.elements.hotel_location_id.addEventListener('change', syncLocation);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.submitter;
        const snapshot = session;
        if (!snapshot || signingOut || button.disabled) return;
        button.disabled = true;
        try {
            if (!await check(snapshot)) return;
            const body = new FormData(form);
            const photo = body.get('photo');
            body.delete('photo');
            if (!await saveDraft(snapshot, Object.fromEntries(body), photo)) return;
            if (session !== snapshot || signingOut) return;
            form.reset();
            syncLocation();
            show('cadastro', 'Salvo neste aparelho. Aguardando protocolo do servidor.');
            await list(snapshot);
            await synchronize();
        } catch (error) {
            if (session === snapshot && !signingOut) show('cadastro',
                error.message?.includes('5 MB') ? error.message : 'Não foi possível salvar. Os campos continuam preenchidos.');
        } finally {
            button.disabled = false;
        }
    });

    operational.note(async (event, protocol, body) => {
        const snapshot = session;
        const button = event.submitter;
        if (!snapshot || signingOut || !Number.isSafeInteger(protocol) || button.disabled) return;
        button.disabled = true;
        try {
            if (!await check(snapshot)) return;
            if (!await saveDraft(snapshot, {note: body.get('note')}, body.get('attachment'), 'note', protocol)) return;
            operational.closeNote();
            show('cadastro', 'Andamento guardado neste aparelho.');
            await list(snapshot);
            await synchronize();
        } catch (error) {
            if (session === snapshot) show('cadastro', error.message?.includes('5 MB') ? error.message : 'Não foi possível guardar o andamento.');
        } finally {
            button.disabled = false;
        }
    });

    async function logout() {
        if (signingOut) return;
        signingOut = true;
        screenVersion++;
        const token = session?.token;
        const account = session?.user.id;
        let revoked = !token;
        session = null;
        localStorage.removeItem(storageKey);
        form.reset();
        login.reset();
        app('pendentes').replaceChildren();
        operational.clear();
        app('usuario').textContent = '';
        editing = null;
        navigate('login');
        show('acesso', 'Acesso removido deste aparelho.');
        if (account) await access('snapshots', 'readwrite', store => store.delete(account)).catch(() => {});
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
    }

    app('sair').addEventListener('click', logout);
    app('sair-bloqueio').addEventListener('click', logout);
    window.addEventListener('online', () => { operational.connectivity(true); synchronize(); });
    window.addEventListener('offline', () => operational.connectivity(false));
    window.addEventListener('storage', event => {
        if (event.key !== storageKey) return;
        const latest = readSession();
        if (latest?.token !== session?.token || latest?.revokedLicense !== session?.revokedLicense) location.reload();
    });

    async function start() {
        operational.connectivity(navigator.onLine);
        if (!isSecureContext || !crypto.subtle) {
            show('bloqueio', 'Abra o endereço HTTPS do Rancho para habilitar o cadastro offline.');
            return;
        }
        if (session?.token) {
            if (navigator.onLine) await synchronize();
            if (session?.token && app('cadastro').hidden && app('bloqueio').hidden) await openCadastro(session);
        } else {
            navigate('login');
            show('acesso', navigator.onLine ? '' : 'Conecte-se ao Rancho para entrar neste aparelho pela primeira vez.');
        }
        setInterval(() => { if (session && !app('cadastro').hidden) check(session); }, 15000);
        setInterval(synchronize, 60000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && session) {
                if (!app('cadastro').hidden) check(session);
                synchronize();
            }
        });
    }

    start().catch(() => block('Não foi possível abrir o armazenamento offline deste aparelho.'));
})();
