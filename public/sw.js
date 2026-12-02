const CACHE_NAME = 'kathua-pos-static-v1';
const STATIC_ASSETS = [
  '/manifest.webmanifest',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/icons/apple-touch-icon.png',
  '/js/html5-qrcode.min.js',
  '/js/qrcode.min.js',
  '/js/JsBarcode.all.min.js'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Cache-first for local static JS/icon/manifest assets only
  if (STATIC_ASSETS.includes(url.pathname)) {
    event.respondWith(
      caches.match(req).then((cached) => cached || fetch(req))
    );
    return;
  }

  // Network-first for HTML pages with clean offline message fallback
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() =>
        new Response(
          '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline - Kathua Fresh POS</title><style>body{font-family:sans-serif;background:#f1f5f9;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;text-align:center}.card{background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:24px;max-width:360px}button{background:#059669;color:#fff;border:none;border-radius:6px;padding:10px 18px;font-weight:bold;margin-top:12px}</style></head><body><div class="card"><h2>Wi-Fi / Internet Disconnected</h2><p>POS server se connection toot gaya hai. Wi-Fi check karke Retry dabayein.</p><button onclick="location.reload()">Retry</button></div></body></html>',
          { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        )
      )
    );
  }
});
