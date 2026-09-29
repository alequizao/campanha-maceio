/* Rádio — service worker (escopo /radio/).
 * Guarda só a "casca" do app (HTML, CSS, JS, ícones) para abrir sem internet.
 * NUNCA guarda a API (/radio/api/) nem o WebSocket (/radio-ws).
 * Suba VERSAO a cada deploy (junto com _app/version.php): a Cloudflare segura
 * estáticos por 4 h, por isso os assets vão com ?v=VERSAO. */
const VERSAO = '1.0.9';
const CACHE = 'radio-casca-' + VERSAO;
const CASCA = [
  './',
  'assets/css/radio.css?v=' + VERSAO,
  'assets/js/radio.js?v=' + VERSAO,
  'assets/js/admin.js?v=' + VERSAO,
  'manifest.webmanifest?v=' + VERSAO,
  'icons/icon-192.png?v=' + VERSAO,
  'icons/icon-512.png',
  'icons/icon-192.png',
  'icons/favicon-32.png?v=' + VERSAO,
  'icons/apple-touch-icon.png?v=' + VERSAO,
];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(CASCA.map((u) => new Request(u, { cache: 'reload' })))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys()
    .then((keys) => Promise.all(keys.filter((k) => k.startsWith('radio-casca-') && k !== CACHE).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;
  const base = new URL('./', self.registration.scope).pathname; // /radio/
  if (!url.pathname.startsWith(base)) return;
  if (url.pathname.startsWith(base + 'api/') || url.pathname.startsWith('/radio-ws')) return; // nunca em cache
  if (url.pathname.endsWith('/sw.js')) return;

  // Páginas: rede primeiro; sem rede, a casca guardada
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).then((res) => {
      if (res.ok && (url.pathname === base || url.pathname === base + 'index.php')) {
        const copy = res.clone();
        caches.open(CACHE).then((c) => c.put('./', copy));
      }
      return res;
    }).catch(async () => {
      const c = await caches.open(CACHE);
      if (/\/admin(\.php)?$/.test(url.pathname)) return new Response('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><body style="font-family:system-ui;padding:24px"><h2>Sem conexão</h2><p>O painel do administrador precisa de internet.</p>', { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
      return (await c.match('./')) || new Response('<h1>Sem conexão</h1>', { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
    }));
    return;
  }

  // Estáticos da casca: cache primeiro, depois rede (e guarda)
  if (/\.(css|js|png|svg|webmanifest)$/.test(url.pathname)) {
    e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
      if (res.ok) { const copy = res.clone(); caches.open(CACHE).then((c) => c.put(req, copy)); }
      return res;
    })));
  }
});

/* Web Push do "Chamar atenção" */
self.addEventListener('push', (e) => {
  let d = {};
  try { d = e.data ? e.data.json() : {}; } catch (_) { d = { title: 'Rádio', body: e.data ? e.data.text() : '' }; }
  e.waitUntil(self.registration.showNotification(d.title || 'Rádio', {
    body: d.body || '',
    tag: d.tag || 'radio',
    renotify: true,
    requireInteraction: d.kind === 'attention',
    icon: 'icons/icon-192.png',
    badge: 'icons/icon-192.png',
    vibrate: [300, 100, 300, 100, 300],
    data: { url: './' },
  }));
});

self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const target = new URL('./', self.registration.scope).href;
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
    for (const c of list) if (c.url.startsWith(target) && 'focus' in c) return c.focus();
    return self.clients.openWindow(target);
  }));
});
