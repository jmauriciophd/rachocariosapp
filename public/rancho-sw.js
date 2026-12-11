const scope = self.registration.scope;
const cachePrefix = 'rancho-offline:' + scope + ':';
const cacheName = cachePrefix + '18';
const shell = new URL('offline-app.html', scope).href;
const requiredAssets = [
    shell,
    ...[
        'assets/rancho-app.js',
        'assets/rancho-offline.js',
        'assets/rancho-offline-storage.js',
        'assets/rancho-offline.css',
        'assets/ticket-photos.css',
        'assets/ticket-photos.js',
        'assets/rancho-guide.css',
        'assets/rancho-guide.js',
        'assets/rancho-offline-operations.js',
        'assets/ticket-quick-search.js',
        'assets/logo-rancho-completa.png',
        'assets/rancho-marca-192.png',
        'assets/rancho-marca-512.png',
        'rancho.webmanifest',
    ].map(path => new URL(path, scope).href),
];
const optionalAssets = [new URL('assets/bootstrap.min.css', scope).href];
const assets = [...requiredAssets, ...optionalAssets];
const scopePath = new URL(scope).pathname;
const offlineRoutes = ['login', 'cadastro', 'offline-app.html'].map(path => new URL(path, scope).pathname);

self.addEventListener('install', event => {
    event.waitUntil((async () => {
        const cache = await caches.open(cacheName);
        await cache.addAll(requiredAssets.map(url => new Request(url, {cache: 'reload'})));
        await Promise.allSettled(optionalAssets.map(url => cache.add(url)));
    })());
});

self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(keys
        .filter(key => key.startsWith(cachePrefix) && key !== cacheName)
        .map(key => caches.delete(key)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', event => {
    const {request} = event;
    if (request.method !== 'GET' || !request.url.startsWith(scope)) return;
    const resource = new URL(request.url);
    resource.search = '';
    if (request.mode !== 'navigate' && !assets.includes(resource.href)) return;

    async function fallback() {
        const cache = await caches.open(cacheName);
        if (request.mode !== 'navigate') return (await cache.match(resource.href)) || Response.error();
        if (offlineRoutes.includes(new URL(request.url).pathname)) {
            const page = await cache.match(shell);
            return page || Response.error();
        }

        const path = resource.pathname.slice(scopePath.length).replace(/\/$/, '');
        if (/^(?:hospede|licenca|api)(?:\/|$)/.test(path)) {
            return new Response('Esta página precisa de conexão com o Rancho.', {
                status: 503, headers: {'Content-Type': 'text/plain; charset=utf-8', 'Cache-Control': 'no-store'},
            });
        }
        return Response.redirect(new URL('cadastro?sem-rede=1', scope).href, 302);
    }

    const forceOffline = request.mode === 'navigate' && offlineRoutes.includes(resource.pathname) &&
        new URL(request.url).searchParams.get('sem-rede') === '1';
    if (forceOffline) {
        event.respondWith(fallback());
        return;
    }
    // A new login needs the server's current CSRF token, never a cached form.
    const freshLogin = request.mode === 'navigate' &&
        resource.pathname.replace(/\/$/, '') === new URL('entrar', scope).pathname;
    const online = freshLogin ? fetch(request, {cache: 'no-store'}) : fetch(request);

    event.respondWith(online.then(response =>
        request.mode === 'navigate' && [502, 503, 504].includes(response.status)
            ? fallback() : response
    ).catch(fallback));
});
