const CACHE_NAME = 'asc-pwa-shell-v2';
const OFFLINE_URL = '/sistema/offline.html';
const APP_PREFIX = '/sistema/';
const STATIC_FILES = [
    OFFLINE_URL,
    '/sistema/icons/asc-app-brand-192.png',
    '/sistema/icons/asc-app-brand-512.png',
    '/sistema/icons/asc-app-brand-maskable-512.png'
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_FILES)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key.startsWith('asc-pwa-shell-') && key !== CACHE_NAME)
                .map((key) => caches.delete(key))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    // Não armazena páginas autenticadas, formulários, documentos nem dados dos clientes.
    if (request.mode === 'navigate' && url.pathname.startsWith(APP_PREFIX)) {
        event.respondWith(fetch(request).catch(async () => {
            const offline = await caches.match(OFFLINE_URL);
            return offline || Response.error();
        }));
    }
});
