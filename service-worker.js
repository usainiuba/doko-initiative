/* =====================================================
   DOKO INA MAFITA — Service worker
   -----------------------------------------------------
   Safety rules (do not relax without a security review):
   * Only GET requests to THIS origin, inside the SW scope, are handled.
   * Only static files (css/js/images/fonts, offline page) are cached.
   * HTML/PHP pages, API/JSON responses, uploads, media/voice
     endpoints and anything with Set-Cookie are NEVER cached,
     so no private member data can leak through the cache.
   * Paths are built from the SW scope, so it works in the
     domain root or in a sub-folder (e.g. /doko_initiative/).
   Bump CACHE_VERSION whenever precached files change.
===================================================== */
const CACHE_VERSION = 'v1.2.0';
const STATIC_CACHE  = 'doko-static-' + CACHE_VERSION;
const SCOPE         = self.registration.scope;               // ends with "/"
const url           = (p) => new URL(p, SCOPE).href;

const PRECACHE = [
  'offline.html',
  'manifest.json',
  'assets/pwa/icon-192.png',
  'assets/pwa/icon-512.png',
  'assets/pwa/favicon-32.png',
  'assets/css/pwa.css'
].map(url);

// Paths (relative to scope) that must never touch the cache.
const NEVER_CACHE = [
  'assets/uploads/', 'media', 'voice', 'call', 'api', 'push', 'realtime',
  'login', 'logout', 'reset_password', 'forgot_password', 'setup_chairman',
  'dashboard', 'chairman', 'notifications', 'faq_manage'
];

self.addEventListener('install', (event) => {
  // No skipWaiting() here: a new version waits until the user taps "Update now".
  event.waitUntil(
    caches.open(STATIC_CACHE).then((cache) =>
      Promise.all(PRECACHE.map((u) =>
        fetch(u, { cache: 'reload', credentials: 'omit' })
          .then((r) => (r.ok ? cache.put(u, r) : null))
          .catch(() => null)          // a missing file must not block install
      ))
    )
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys
      .filter((k) => k.startsWith('doko-') && k !== STATIC_CACHE)
      .map((k) => caches.delete(k)));
    await self.clients.claim();
  })());
});

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') self.skipWaiting();
});

function relPath(reqUrl) {
  return reqUrl.pathname.slice(new URL(SCOPE).pathname.length);
}

function isCacheableStatic(reqUrl) {
  const rel = relPath(reqUrl);
  if (NEVER_CACHE.some((p) => rel.startsWith(p))) return false;
  if (reqUrl.search.includes('token') || reqUrl.search.includes('csrf')) return false;
  return /^assets\/(css|js|pwa|images|fonts)\//.test(rel) &&
         /\.(css|js|png|jpe?g|webp|gif|svg|ico|woff2?)$/i.test(rel);
}

async function networkFirst(request, timeoutMs) {
  const cache = await caches.open(STATIC_CACHE);
  try {
    const fresh = await Promise.race([
      fetch(request, { cache: 'no-cache' }),
      new Promise((_, rej) => setTimeout(() => rej(new Error('timeout')), timeoutMs))
    ]);
    if (fresh && fresh.ok && !fresh.headers.get('set-cookie')) cache.put(request, fresh.clone());
    return fresh;
  } catch (err) {
    const cached = await cache.match(request);
    if (cached) return cached;
    throw err;
  }
}

async function cacheFirst(request) {
  const cache = await caches.open(STATIC_CACHE);
  const cached = await cache.match(request);
  if (cached) return cached;
  const fresh = await fetch(request);
  if (fresh && fresh.ok) cache.put(request, fresh.clone());
  return fresh;
}

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET') return;

  const reqUrl = new URL(request.url);
  if (reqUrl.origin !== self.location.origin) return;           // never touch 3rd parties
  if (!reqUrl.href.startsWith(SCOPE)) return;

  // Page navigations: always the network (fresh, per-user HTML). Offline -> branded fallback.
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(async () => {
        const cache = await caches.open(STATIC_CACHE);
        return (await cache.match(url('offline.html'))) ||
               new Response('You are offline.', { status: 503, headers: { 'Content-Type': 'text/plain' } });
      })
    );
    return;
  }

  if (!isCacheableStatic(reqUrl)) return;                       // let the browser handle it normally

  // CSS/JS: network-first (short timeout) => no stale-code problems after a deploy.
  if (/\.(css|js)$/i.test(reqUrl.pathname)) {
    event.respondWith(networkFirst(request, 4000));
    return;
  }
  // Images/fonts: cache-first.
  event.respondWith(cacheFirst(request));
});
/* =====================================================
   PUSH NOTIFICATIONS (empty push: the app asks the server for the count)
   No message text ever goes through the push service.
===================================================== */
self.addEventListener('push', (event) => {
  event.waitUntil((async () => {
    const wins = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    const visible = wins.find((c) => c.visibilityState === 'visible');

    let info = { count: 0, title: 'Doko Ina Mafita', body: 'You have new notifications · Kana da sabbin sanarwa' };
    try {
      const r = await fetch(url('push_api.php?action=count'), { credentials: 'same-origin', cache: 'no-store' });
      if (r.ok) {
        const d = await r.json();
        if (d && d.ok) info = Object.assign(info, d);
      }
    } catch (e) { /* offline or logged out: keep the generic text */ }

    try {
      if (self.navigator.setAppBadge && info.count > 0) await self.navigator.setAppBadge(info.count);
    } catch (e) {}

    // The app is open and visible: no popup needed, just refresh the bell number.
    if (visible) {
      visible.postMessage({ type: 'PUSH_NEW', count: info.count });
      return;
    }

    // One notification per event (unique tag) so the launcher's counter goes 1, 2, 3 ...
    await self.registration.showNotification(info.title, {
      body: info.body,
      icon: url('assets/pwa/icon-192.png'),
      badge: url('assets/pwa/badge-96.png'),
      tag: 'doko-' + Date.now(),
      vibrate: [120, 60, 120],
      data: { url: url('notifications.php') }
    });
  })());
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = (event.notification.data && event.notification.data.url) || url('notifications.php');
  event.waitUntil((async () => {
    const wins = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const c of wins) {
      if (c.url.startsWith(SCOPE) && 'focus' in c) {
        await c.focus();
        try { if ('navigate' in c) await c.navigate(target); } catch (e) {}
        return;
      }
    }
    await self.clients.openWindow(target);
  })());
});
