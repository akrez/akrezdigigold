/* Minimal service worker required for PWA installability. */
self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', () => {
    // Let the browser handle requests normally; no offline cache is applied.
});
