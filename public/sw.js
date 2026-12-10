/* Service worker minimal. HTML/POST tidak pernah di-cache (sesi + CSRF + data absensi harus selalu segar). */
const CACHE = 'absensi-static-v2';
const OFFLINE_HTML = '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline</title><style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0b1120;color:#f1f5f9;font-family:system-ui,sans-serif;text-align:center;padding:24px}button{margin-top:16px;padding:10px 20px;border:0;border-radius:12px;background:#4a90e2;color:#fff;font-size:16px}</style></head><body><div><h1>Tidak ada koneksi</h1><p>Absensi butuh internet. Cek sinyal lalu coba lagi.</p><button onclick="location.reload()">Coba lagi</button></div></body></html>';

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Aset build (hash di nama file) + ikon: cache-first
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(req).then((hit) => hit || fetch(req).then((res) => {
                if (res.ok) { const copy = res.clone(); caches.open(CACHE).then((c) => c.put(req, copy)); }
                return res;
            }))
        );
        return;
    }

    // Halaman: selalu jaringan; offline -> halaman info
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => new Response(OFFLINE_HTML, { headers: { 'Content-Type': 'text/html; charset=utf-8' } }))
        );
    }
});
