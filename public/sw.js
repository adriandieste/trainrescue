// Service worker de Train & Rescue.
// - Los recursos compilados de Vite (/build/*) llevan hash en el nombre: se sirven desde caché.
// - Iconos, imágenes y fuentes: caché con actualización en segundo plano.
// - Las páginas y las peticiones de Inertia van siempre a la red (los datos dependen de la sesión);
//   si no hay conexión, se muestra la página offline.

const VERSION = 'v1';
const STATIC_CACHE = `trainrescue-static-${VERSION}`;
const RUNTIME_CACHE = `trainrescue-runtime-${VERSION}`;
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(STATIC_CACHE)
            .then((cache) => cache.addAll([OFFLINE_URL, '/icons/icon-192.png']))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key.startsWith('trainrescue-') && ![STATIC_CACHE, RUNTIME_CACHE].includes(key))
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    const sameOrigin = url.origin === self.location.origin;

    // Navegaciones completas: red primero, página offline si falla.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // Peticiones de Inertia, API y servidor de desarrollo de Vite: nunca se cachean.
    if (request.headers.has('X-Inertia') || (sameOrigin && url.pathname.startsWith('/api/'))) return;
    if (url.port === '5173') return;

    // Recursos compilados con hash: caché primero.
    if (sameOrigin && url.pathname.startsWith('/build/')) {
        event.respondWith(cacheFirst(request));
        return;
    }

    // Imágenes, iconos y fuentes: devolver la caché y actualizar en segundo plano.
    if (
        (sameOrigin && (url.pathname.startsWith('/imagenes/') || url.pathname.startsWith('/icons/'))) ||
        url.hostname === 'fonts.googleapis.com' ||
        url.hostname === 'fonts.gstatic.com' ||
        url.hostname === 'fonts.bunny.net'
    ) {
        event.respondWith(staleWhileRevalidate(request));
    }
});

async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) return cached;

    const response = await fetch(request);
    if (response.ok) {
        const cache = await caches.open(STATIC_CACHE);
        cache.put(request, response.clone());
    }
    return response;
}

async function staleWhileRevalidate(request) {
    const cache = await caches.open(RUNTIME_CACHE);
    const cached = await cache.match(request);
    const network = fetch(request)
        .then((response) => {
            if (response.ok || response.type === 'opaque') cache.put(request, response.clone());
            return response;
        })
        .catch(() => cached);

    return cached || network;
}
