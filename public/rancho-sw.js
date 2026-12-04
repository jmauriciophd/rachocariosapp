const scope = self.registration.scope;
const cachePrefix = 'rancho-offline:' + scope + ':';
const cacheName = cachePrefix + '6';
const shell = new URL('offline-app.html', scope).href;
const assets = [
    shell,
    ...[
        'assets/bootstrap.min.css',
        'assets/rancho-app.js',
        'assets/rancho-offline.js',
        'assets/rancho-offline-operations.js',
        'assets/ticket-quick-search.js',
        'assets/rancho-marca-192.png',
        'assets/rancho-marca-512.png',
        'rancho.webmanifest',
    ].map(path => new URL(path, scope).href),
];
const offlineRoutes = ['login', 'cadastro', 'offline-app.html'].map(path => new URL(path, scope).pathname);

self.addEventListener('install', event => {
    event.waitUntil(caches.open(cacheName).then(cache => cache.addAll(assets)));
});

self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(keys
        .filter(key => key.startsWith(cachePrefix) && key !== cacheName)
        .map(key => caches.delete(key)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', event => {
    const {request} = event;
    if (request.method !== 'GET' || !request.url.startsWith(scope)) return;
    if (request.mode !== 'navigate' && !assets.includes(request.url)) return;

    event.respondWith(fetch(request).catch(async () => {
        const cache = await caches.open(cacheName);
        if (request.mode !== 'navigate') return (await cache.match(request)) || Response.error();
        if (offlineRoutes.includes(new URL(request.url).pathname)) {
            const page = await cache.match(shell);
            if (page) return page;
        }

        return new Response(
            '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Sem conexão</title>' +
            '<main><h1>Sem conexão</h1><p>Abra o cadastro offline ou reconecte-se à rede.</p>' +
            '<p><a href="' + new URL('cadastro', scope).href + '">Cadastro offline</a></p></main></html>',
            {status: 503, headers: {'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store'}}
        );
    }));
});
