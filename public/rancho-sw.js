const scope = self.registration.scope;
const cachePrefix = 'rancho-offline:' + scope + ':';
const cacheName = cachePrefix + '9';
const shell = new URL('offline-app.html', scope).href;
const requiredAssets = [
    shell,
    ...[
        'assets/rancho-app.js',
        'assets/rancho-offline.js',
        'assets/rancho-offline-storage.js',
        'assets/rancho-offline.css',
        'assets/rancho-offline-operations.js',
        'assets/ticket-quick-search.js',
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
        await cache.addAll(requiredAssets);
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

    event.respondWith(fetch(request).catch(async () => {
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
    }));
});
