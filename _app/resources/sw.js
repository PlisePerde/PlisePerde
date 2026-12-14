// Service worker (docs/05-storefront/mobile-pwa.md PWA-33…PWA-39). It keeps an allow-list, not a path list: only build
// assets, the app icons and versioned pictures are cached, HTML is never stored, and every other request goes straight to
// the network.
// The three placeholders are written by the server when the worker is delivered (a worker cannot read the page). A new build
// changes the worker's bytes, so the browser installs it and the old build assets are dropped (PWA-39).
const CACHE = 'static-__BUILD_ID__';
const IMAGE_CACHE = 'images-v1';
const OFFLINE_CACHE = 'offline-v3';
const BUILD_PREFIX = '/build/';
// Their file names change with their content, so the first copy stays right.
const ASSET_PREFIXES = [BUILD_PREFIX, '/storage/pwa/icons/', '/storage/branding/'];
// Library pictures carry the version of the file in the query (?v=…); an address without it is not cached.
const MEDIA_PREFIX = '/media/';
const IMAGE_CACHE_MAX_ENTRIES = Number('__IMAGE_CACHE_MAX_ENTRIES__');
const OFFLINE_PATH = '__OFFLINE_PATH__';

self.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            // The worker always has the root scope, so the default page is stored here; the page of another language is stored the
            // first time that language is opened online (see the navigate handler), because only then is its prefix known.
            await storeOffline(OFFLINE_PATH);
        })(),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const names = await caches.keys();

            const current = [CACHE, IMAGE_CACHE, OFFLINE_CACHE];

            await Promise.all(names.filter((name) => !current.includes(name)).map((name) => caches.delete(name)));
            // The request for a page starts while the worker is still waking up.
            await self.registration.navigationPreload?.enable();
            await self.clients.claim();
        })(),
    );
});

self.addEventListener('message', (event) => {
    if (event.data === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (ASSET_PREFIXES.some((prefix) => url.pathname.startsWith(prefix))) {
        event.respondWith(cacheFirst(CACHE, request, null));

        return;
    }

    // The shades of the brand colour; the version in the query changes with the colour.
    if (url.pathname === '/theme.css' && url.searchParams.has('v')) {
        event.respondWith(cacheFirst(CACHE, request, null));

        return;
    }

    if (request.destination === 'image' && url.pathname.startsWith(MEDIA_PREFIX) && url.searchParams.has('v')) {
        event.respondWith(cacheFirst(IMAGE_CACHE, request, IMAGE_CACHE_MAX_ENTRIES));

        return;
    }

    if (request.mode === 'navigate') {
        const prefix = url.pathname.match(/^\/([a-z]{2})\//);
        const offlineUrl = prefix ? '/' + prefix[1] + OFFLINE_PATH : OFFLINE_PATH;

        event.respondWith(
            Promise.resolve(event.preloadResponse).then((early) => early ?? fetch(request)).then(
                (response) => {
                    if (response.ok && prefix) {
                        event.waitUntil(rememberOffline(offlineUrl));
                    }

                    return response;
                },
                async () => {
                    const cache = await caches.open(OFFLINE_CACHE);

                    return (await cache.match(offlineUrl)) ?? (await cache.match(OFFLINE_PATH)) ?? Response.error();
                },
            ),
        );
    }
});

const rememberOffline = async (offlineUrl) => {
    const cache = await caches.open(OFFLINE_CACHE);

    if (!(await cache.match(offlineUrl))) {
        await storeOffline(offlineUrl);
    }
};

// The offline page is useless without its stylesheet and scripts, so they are stored with it under the current build.
const isCacheableAsset = (url) =>
    url.origin === self.location.origin &&
    (ASSET_PREFIXES.some((prefix) => url.pathname.startsWith(prefix)) || (url.pathname === '/theme.css' && url.searchParams.has('v')));

const storeOffline = async (offlineUrl) => {
    try {
        const response = await fetch(offlineUrl);

        if (!response.ok) {
            return;
        }

        const html = await response.clone().text();
        const assets = new Set();

        for (const [, href] of html.matchAll(/(?:href|src)="([^"]+)"/g)) {
            const url = new URL(href.replaceAll('&amp;', '&'), self.location.origin);

            if (isCacheableAsset(url)) {
                assets.add(url.href);
            }
        }

        const staticCache = await caches.open(CACHE);

        await Promise.all([...assets].map((asset) => staticCache.add(asset).catch(() => undefined)));
        await (await caches.open(OFFLINE_CACHE)).put(offlineUrl, response);
    } catch {
        // No network now: the page is stored the next time the worker or the language is opened online.
    }
};

// With a limit the cache is least-recently-used: keys() lists entries in the order they were written, so a hit is written
// again and the oldest entries are the ones that go.
const cacheFirst = async (name, request, limit) => {
    const cache = await caches.open(name);
    const hit = await cache.match(request);

    if (hit && limit === null) {
        return hit;
    }

    const response = hit ?? (await fetch(request));

    if (response.ok) {
        await store(cache, request, response.clone(), limit);
    }

    return response;
};

const store = async (cache, request, response, limit) => {
    try {
        if (limit !== null) {
            await cache.delete(request);
        }

        await cache.put(request, response);

        if (limit !== null) {
            const keys = await cache.keys();

            await Promise.all(keys.slice(0, Math.max(0, keys.length - limit)).map((key) => cache.delete(key)));
        }
    } catch {
        // A full or unavailable store never costs the visitor the file.
    }
};
