/*
 * Service worker de Mercadi-yos.
 *
 * Estrategias:
 *  - /build/* (archivos con hash de Vite) → caché primero.
 *  - Imágenes (/storage, /icons, logos)    → stale-while-revalidate, con límite.
 *  - Navegación a páginas PÚBLICAS         → red primero; sin red, copia guardada
 *                                            o /offline.html.
 *  - Todo lo demás (POST, peticiones Inertia/JSON, /dashboard, /perfil,
 *    /pedidos, /login, /broadcasting…) → siempre red, nunca se guarda.
 *
 * Para publicar una versión nueva basta con cambiar VERSION.
 */
const VERSION = 'v1-2026-11-26';
const STATIC_CACHE = `mercadiyos-static-${VERSION}`;
const IMAGE_CACHE = `mercadiyos-images-${VERSION}`;
const PAGE_CACHE = `mercadiyos-pages-${VERSION}`;
const OFFLINE_URL = '/offline.html';
const MAX_IMAGES = 80;
const MAX_PAGES = 30;

const PRECACHE = [
    OFFLINE_URL,
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/favicon-32.png',
    '/logo.png',
];

// Páginas que se pueden guardar para consulta sin conexión (solo lectura pública).
const PUBLIC_PAGES = [
    /^\/$/,
    /^\/home$/,
    /^\/hoy$/,
    /^\/visita$/,
    /^\/cultura$/,
    /^\/tablon$/,
    /^\/guia\/[^/]+$/,
    /^\/negocios\/[^/]+$/,
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const keep = [STATIC_CACHE, IMAGE_CACHE, PAGE_CACHE];
            const keys = await caches.keys();
            await Promise.all(
                keys
                    .filter((key) => key.startsWith('mercadiyos-') && !keep.includes(key))
                    .map((key) => caches.delete(key)),
            );
            await self.clients.claim();
        })(),
    );
});

self.addEventListener('message', (event) => {
    const type = event.data && event.data.type;

    if (type === 'SKIP_WAITING') {
        self.skipWaiting();
    }

    if (type === 'CLEAR_PAGES') {
        event.waitUntil(caches.delete(PAGE_CACHE));
    }
});

async function trim(cacheName, max) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();

    if (keys.length > max) {
        await Promise.all(keys.slice(0, keys.length - max).map((key) => cache.delete(key)));
    }
}

async function cacheFirst(request) {
    const cached = await caches.match(request);

    if (cached) {
        return cached;
    }

    const response = await fetch(request);

    if (response.ok) {
        const cache = await caches.open(STATIC_CACHE);
        cache.put(request, response.clone());
    }

    return response;
}

async function staleWhileRevalidate(request, event) {
    const cache = await caches.open(IMAGE_CACHE);
    const cached = await cache.match(request);
    const network = fetch(request)
        .then((response) => {
            if (response.ok) {
                cache.put(request, response.clone());
                event.waitUntil(trim(IMAGE_CACHE, MAX_IMAGES));
            }

            return response;
        })
        .catch(() => cached);

    return cached || network;
}

async function networkFirstPage(request, event, cacheable) {
    try {
        const response = await fetch(request);

        // Solo se guardan respuestas completas, no redirecciones (p. ej. al login).
        if (cacheable && response.ok && !response.redirected) {
            const cache = await caches.open(PAGE_CACHE);
            cache.put(request, response.clone());
            event.waitUntil(trim(PAGE_CACHE, MAX_PAGES));
        }

        return response;
    } catch (error) {
        if (cacheable) {
            const cached = await caches.match(request, { cacheName: PAGE_CACHE });

            if (cached) {
                return cached;
            }
        }

        return (await caches.match(OFFLINE_URL)) || Response.error();
    }
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    // Peticiones de Inertia (JSON entre pantallas): siempre a la red.
    if (request.headers.has('X-Inertia')) {
        return;
    }

    if (request.mode === 'navigate') {
        const cacheable = PUBLIC_PAGES.some((pattern) => pattern.test(url.pathname));
        event.respondWith(networkFirstPage(request, event, cacheable));

        return;
    }

    if (url.pathname.startsWith('/build/')) {
        event.respondWith(cacheFirst(request));

        return;
    }

    if (
        request.destination === 'image' &&
        (url.pathname.startsWith('/storage/') ||
            url.pathname.startsWith('/icons/') ||
            url.pathname.startsWith('/logo'))
    ) {
        event.respondWith(staleWhileRevalidate(request, event));
    }
});
