// sw.js - Service Worker pour WeBuy
const CACHE_NAME = 'webuy-cache-v1';
const urlsToCache = [
  '/',
  '/index.html',
  '/css/style.css',
  '/css/my-order-list.css',
  '/pages/dashboard/my-order-list.php',
  '/pages/dashboard/my-account-without-order.php',
  '/pages/dashboard/account-settings.php',
  '/pages/dashboard/wallet-history.php',
  '/pages/dashboard/order-details.php',
  '/pages/dashboard/my-order-list.js',
  '/images/Photos/Group 5.png',
  '/images/icons/client-192.png',
  '/manifest.json'
];

// Installation
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Cache ouvert');
        return cache.addAll(urlsToCache);
      })
  );
});

// Activation
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheName !== CACHE_NAME) {
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
});

// Fetch
self.addEventListener('fetch', event => {
  // Ne pas mettre en cache les requêtes API
  if (event.request.url.includes('/api/') || 
      event.request.url.includes('/php/') && 
      !event.request.url.includes('.css') && 
      !event.request.url.includes('.js')) {
    return fetch(event.request);
  }

  event.respondWith(
    caches.match(event.request)
      .then(response => {
        if (response) {
          return response;
        }
        return fetch(event.request).then(
          response => {
            if (!response || response.status !== 200 || response.type !== 'basic') {
              return response;
            }
            const responseToCache = response.clone();
            caches.open(CACHE_NAME)
              .then(cache => {
                cache.put(event.request, responseToCache);
              });
            return response;
          }
        );
      })
  );
});