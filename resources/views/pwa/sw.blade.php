// {{ setting('brand_name') }}: service worker {{ $version }}
// Keeps the app's own files (scripts, styles, fonts, photos, icons) for speed,
// and shows a friendly page when there is no signal. Pages and data always come
// fresh from the server and are never stored, so no tenant details stay on the phone.
const CACHE = 'tyrian-{{ $version }}';
const OFFLINE = @json($offline);
const KEEP = ['/build/assets/', '/media/photos/', '/icons/', '/fonts/'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.add(new Request(OFFLINE, { cache: 'reload' }))));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('tyrian-') && key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)));
        return;
    }

    if (KEEP.some((part) => url.pathname.includes(part))) {
        event.respondWith(
            caches.open(CACHE).then(async (cache) => {
                const kept = await cache.match(request);
                if (kept) return kept;
                const response = await fetch(request);
                if (response.ok && response.type === 'basic') cache.put(request, response.clone());
                return response;
            }),
        );
    }
});
