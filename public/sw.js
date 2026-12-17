const CACHE_NAME = 'dompetcerdas-v9';
const STATIC_ASSETS = [
  './manifest.json',
  './assets/css/app.css',
  './assets/js/app.js',
  './assets/icons/icon-192x192.png',
  './assets/icons/icon-512x512.png',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
  'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
  'https://cdn.jsdelivr.net/npm/chart.js'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(STATIC_ASSETS);
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((cache) => {
          if (cache !== CACHE_NAME) {
            return caches.delete(cache);
          }
        })
      );
    })
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  // Hanya proses method GET
  if (event.request.method !== 'GET') {
    return;
  }

  const url = new URL(event.request.url);

  // KEAMANAN & PRIVASI: JANGAN PERNAH simpan rute privat, dinamis, atau API ke cache offline!
  const isPrivateOrDynamic = 
    url.pathname.includes('/api/') ||
    url.pathname.includes('/dashboard') ||
    url.pathname.includes('/transactions') ||
    url.pathname.includes('/reports') ||
    url.pathname.includes('/debts') ||
    url.pathname.includes('/savings') ||
    url.pathname.includes('/bills') ||
    url.pathname.includes('/recurring') ||
    url.pathname.includes('/accounts') ||
    url.pathname.includes('/notifications') ||
    url.pathname.includes('/profile') ||
    url.pathname.includes('/security') ||
    url.pathname.includes('/privacy');

  if (isPrivateOrDynamic) {
    // Network only untuk seluruh data transaksi dan akun privat
    event.respondWith(fetch(event.request));
    return;
  }

  // Cache-first untuk aset statis (CSS, JS, Fonts, Icons)
  event.respondWith(
    caches.match(event.request).then((cachedResponse) => {
      if (cachedResponse) {
        return cachedResponse;
      }
      return fetch(event.request);
    })
  );
});
