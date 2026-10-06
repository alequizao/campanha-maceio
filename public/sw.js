/* Desenvolvido por @alequizao - WhatsApp 5582988717072 */
/**
 * Service Worker - Pesquisa
 * --------------------------------------------------------------
 * Estrategia:
 *  - Assets estaticos (CSS/JS/icones): cache-first
 *  - HTML / paginas: network-first com fallback offline
 *  - Requisicoes POST e endpoints sensiveis: nunca cacheadas
 *
 * Subpasta-aware: deriva o escopo a partir do proprio location do SW,
 * funciona tanto em raiz quanto em /<subdir>/.
 * --------------------------------------------------------------
 */

const VERSAO       = 'v1.4.0';
const CACHE_STATIC = `campanha-al-static-${VERSAO}`;
const CACHE_PAGES  = `campanha-al-pages-${VERSAO}`;

// Caminho base do app (ex: "/" ou "/projeto-pesquisa-eleitoral/")
const BASE = new URL('./', self.location).pathname;
const u    = (p) => BASE + p.replace(/^\/+/, '');

/** Recursos pre-cacheados na instalacao */
const PRECACHE = [
  u(''),
  u('manifest.json'),
  u('offline.html'),
  u('assets/css/style.css'),
  u('assets/js/app.js'),
  u('icons/icon-192.png'),
  u('icons/icon-512.png'),
  u('icons/apple-touch-icon.png'),
];

/** Sufixos de path (relativos ao BASE) que NUNCA devem ser cacheados */
const NUNCA_CACHEAR = [
  'login',
  'logout',
  'relatorios/csv',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_STATIC).then((cache) =>
      Promise.all(
        PRECACHE.map((url) =>
          cache.add(new Request(url, { cache: 'reload' })).catch(() => null)
        )
      )
    )
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((nomes) =>
      Promise.all(
        nomes
          .filter((n) => n !== CACHE_STATIC && n !== CACHE_PAGES)
          .map((n) => caches.delete(n))
      )
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);

  if (req.method !== 'GET') return;
  if (url.origin !== self.location.origin) return;
  if (!url.pathname.startsWith(BASE)) return;

  // Path relativo ao BASE (sem barra inicial)
  const rel = url.pathname.slice(BASE.length);

  // Caminhos sensiveis - sempre rede
  if (NUNCA_CACHEAR.some((p) => rel === p || rel.startsWith(p + '/') || rel.startsWith(p + '?'))) {
    event.respondWith(fetch(req).catch(() => caches.match(u('offline.html'))));
    return;
  }

  // Assets estaticos -> cache-first
  if (
    rel.startsWith('assets/') ||
    rel.startsWith('icons/') ||
    rel === 'manifest.json' ||
    rel === 'offline.html'
  ) {
    event.respondWith(cacheFirst(req, CACHE_STATIC));
    return;
  }

  // HTML / paginas -> network-first
  if (
    req.mode === 'navigate' ||
    (req.headers.get('accept') || '').includes('text/html')
  ) {
    event.respondWith(networkFirst(req, CACHE_PAGES));
    return;
  }

  event.respondWith(fetch(req).catch(() => caches.match(req)));
});

async function cacheFirst(req, nomeCache) {
  const cache = await caches.open(nomeCache);
  const cached = await cache.match(req);
  if (cached) return cached;
  try {
    const resp = await fetch(req);
    if (resp && resp.ok) cache.put(req, resp.clone());
    return resp;
  } catch (e) {
    return cached || Response.error();
  }
}

async function networkFirst(req, nomeCache) {
  const cache = await caches.open(nomeCache);
  try {
    const resp = await fetch(req);
    if (resp && resp.ok) cache.put(req, resp.clone());
    return resp;
  } catch (e) {
    const cached = await cache.match(req);
    if (cached) return cached;
    return caches.match(u('offline.html'));
  }
}

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') self.skipWaiting();
});
