'use strict';

(() => {
    const root = document.querySelector('[data-rancho-queue]');
    if (!root || !window.indexedDB || !window.crypto?.subtle) return;
    const status = root.querySelector('[role="status"]');
    if (!status) return;
    const form = document.getElementById('ticket');
    const account = String(root.dataset.account);
    let syncing = false;
    const restore = root.querySelector('[data-restore-rejected]');
    let editing;

    async function rejected() {
        return (await access('drafts', 'readonly', store => store.getAll()))
            .find(entry => entry.account === account && entry.rejected);
    }

    if (restore) {
        rejected().then(entry => { restore.hidden = !entry; }).catch(() => {});
        restore.addEventListener('click', async () => {
            try {
                const entry = await rejected();
                if (!entry) return;
                const bytes = await crypto.subtle.decrypt({name: 'AES-GCM', iv: entry.iv}, await encryptionKey(), entry.encrypted);
                document.getElementById('mode-manual').click();
                form.reset();
                for (const [name, value] of Object.entries(JSON.parse(new TextDecoder().decode(bytes)))) {
                    const field = form.elements[name];
                    if (!field) continue;
                    if (field.type === 'checkbox') field.checked = true;
                    else field.value = value;
                }
                form.querySelector('#area').dispatchEvent(new Event('change'));
                editing = entry.id;
                status.textContent = 'Revise os campos e registre novamente.';
                form.scrollIntoView();
            } catch {
                status.textContent = 'Não foi possível restaurar este rascunho.';
            }
        });
    }

    const database = new Promise((resolve, reject) => {
        const request = indexedDB.open('rancho-queue:' + root.dataset.sync, 1);
        request.onupgradeneeded = () => {
            request.result.createObjectStore('drafts', {keyPath: 'id'});
            request.result.createObjectStore('keys');
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });

    async function access(store, mode, operation) {
        const db = await database;
        return new Promise((resolve, reject) => {
            const transaction = db.transaction(store, mode);
            const result = operation(transaction.objectStore(store));
            transaction.oncomplete = () => resolve(result.result);
            transaction.onabort = () => reject(transaction.error);
        });
    }

    async function encryptionKey() {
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

    async function flush() {
        if (syncing || !navigator.onLine) return;
        syncing = true;
        try {
            const entries = (await access('drafts', 'readonly', store => store.getAll()))
                .filter(entry => entry.account === account && !entry.rejected);
            if (!entries.length) return;
            const session = await fetch(root.dataset.sync, {headers: {Accept: 'application/json'}, cache: 'no-store'});
            if (!session.ok) {
                status.textContent = 'Envios pendentes. Entre novamente para sincronizar.';
                return;
            }
            const {user, token} = await session.json();
            if (String(user) !== account) return;
            const key = await encryptionKey();
            let latest;
            for (const entry of entries) {
                const bytes = await crypto.subtle.decrypt({name: 'AES-GCM', iv: entry.iv}, key, entry.encrypted);
                const fields = JSON.parse(new TextDecoder().decode(bytes));
                const payload = new FormData();
                Object.entries(fields).forEach(([name, value]) => payload.set(name, value));
                payload.set('submission_key', entry.id);
                payload.set('queue_user', account);
                const response = await fetch(root.dataset.store, {
                    method: 'POST',
                    body: payload,
                    headers: {Accept: 'application/json', 'X-CSRF-TOKEN': token},
                });
                if (response.status === 422) {
                    const result = await response.json();
                    if (restore) restore.hidden = false;
                    entry.rejected = true;
                    await access('drafts', 'readwrite', store => store.put(entry));
                    status.textContent = 'Envio rejeitado: ' + Object.values(result.errors || {}).flat().join(' ');
                    continue;
                }
                if (!response.ok) {
                    status.textContent = 'Envio pendente. Confira a conexão ou renove a sessão.';
                    return;
                }
                latest = await response.json();
                if (!latest?.id) throw new Error();
                await access('drafts', 'readwrite', store => store.delete(entry.id));
            }
            if (latest && !status.textContent.startsWith('Envio rejeitado')) {
                status.textContent = 'Chamado sincronizado. Protocolo #' + latest.id + '.';
            }
        } catch {
            status.textContent = 'Sincronização pendente. O navegador tentará novamente.';
        } finally {
            syncing = false;
        }
    }

    form?.addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.submitter;
        if (form.dataset.queuing) return;
        const fields = new FormData(form);
        const hasPhotos = fields.get('photo')?.size || fields.getAll('photos[]').some(file => file.size > 0);
        if (hasPhotos) {
            if (navigator.onLine && !editing) HTMLFormElement.prototype.submit.call(form);
            else status.textContent = 'Remova as fotos para registrar pela fila. Os demais campos continuam preenchidos.';
            return;
        }
        form.dataset.queuing = '1';
        if (button) button.disabled = true;
        try {
            const data = Object.fromEntries([...fields].filter(([name]) => !['_token', 'photo', 'photos[]'].includes(name)));
            const key = await encryptionKey();
            const iv = crypto.getRandomValues(new Uint8Array(12));
            const encrypted = await crypto.subtle.encrypt({name: 'AES-GCM', iv}, key, new TextEncoder().encode(JSON.stringify(data)));
            await access('drafts', 'readwrite', store => store.put({id: editing || crypto.randomUUID(), account, iv, encrypted}));
            status.textContent = 'Salvo neste aparelho. Aguardando confirmação do servidor.';
            editing = undefined;
            if (restore) restore.hidden = !(await rejected());
            form.reset();
            form.querySelector('#hotel_location_id')?.dispatchEvent(new Event('change'));
            await flush();
        } catch {
            status.textContent = 'Falha ao salvar neste aparelho. Seus campos continuam preenchidos.';
        } finally {
            delete form.dataset.queuing;
            if (button) button.disabled = false;
        }
    });
    window.addEventListener('online', flush);
    setInterval(flush, 30000);
    flush();
})();
