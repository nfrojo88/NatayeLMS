/*
 * Nataye service worker (Decision #85).
 *
 * Kept small on purpose. School pages hold children's records and phones are
 * often shared, so pages and API answers are NEVER stored: they always come
 * from the network. Only two things are cached:
 *   - the offline page, shown when a page cannot be loaded;
 *   - the built CSS, JS, fonts and icons (their file names change with each
 *     build, so a cached copy is never out of date).
 * Change VERSION to drop every cache on the next visit.
 */
const VERSION = 'nataye-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE = [OFFLINE_URL, '/favicon.svg', '/icons/icon-192.png'];
const MAX_ASSETS = 60;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== VERSION).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

const isStaticAsset = (url) => url.origin === self.location.origin
    && (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname === '/favicon.svg');

async function trim(cache) {
    const keys = await cache.keys();
    const assets = keys.filter((request) => new URL(request.url).pathname.startsWith('/build/'));
    await Promise.all(assets.slice(0, Math.max(0, assets.length - MAX_ASSETS)).map((request) => cache.delete(request)));
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    // Pages: always from the network; the offline page only when that fails.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    const url = new URL(request.url);
    if (!isStaticAsset(url)) return;

    event.respondWith(
        caches.open(VERSION).then(async (cache) => {
            const cached = await cache.match(request);
            if (cached) return cached;
            const response = await fetch(request);
            if (response.ok) {
                await cache.put(request, response.clone());
                trim(cache);
            }
            return response;
        }),
    );
});
