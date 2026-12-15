window.RanchoOfflineStorage = (() => {
    const base = new URL('../', document.currentScript.src);
    const storageKey = 'rancho-offline:' + base.pathname;
    const encoder = new TextEncoder();
    const decoder = new TextDecoder();

    function readSession() {
        try {
            return JSON.parse(localStorage.getItem(storageKey)) || null;
        } catch {
            return null;
        }
    }

    function deviceReference() {
        const key = storageKey + ':device';
        const stored = localStorage.getItem(key);
        if (/^[A-F0-9]{8}$/.test(stored ?? '')) return stored;
        const code = Array.from(crypto.getRandomValues(new Uint8Array(4)),
            value => value.toString(16).padStart(2, '0')).join('').toUpperCase();
        localStorage.setItem(key, code);
        return code;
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

    async function prepareSession(data, token) {
        if (!token || !Number.isSafeInteger(data.user?.id) || !data.catalogs || !data.licenca?.code) {
            throw Error('O servidor enviou uma sessão incompleta.');
        }
        const {operations, ...metadata} = data;
        if (operations) {
            const account = data.user.id;
            const encrypted = await encrypt(account, operations);
            await access('snapshots', 'readwrite', store => store.put({account, ...encrypted}, account));
        }
        const wall = Date.now();
        return {...metadata, token, syncedWall: wall, lastWall: wall};
    }

    return {base, storageKey, readSession, access, encrypt, decrypt, prepareSession, deviceReference};
})();
