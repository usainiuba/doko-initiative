/* =====================================================
   DOKO INA MAFITA — PWA client
   splash • service worker registration • install prompt
   • update flow • offline indicator
   Only uses textContent (never innerHTML) for UI strings.
===================================================== */
(function () {
  'use strict';

  var S = window.DOKO_PWA || {};
  var script = document.currentScript;
  // Base URL of the app, derived from this file's location (assets/js/pwa.js -> ../../)
  var BASE = script && script.src ? new URL('../../', script.src).href : new URL('./', location.href).href;

  var isStandalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
  var isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent) ||
              (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

  var SPLASH_MIN_MS = 3500;   // how long the splash stays on screen (milliseconds)
  var DISMISS_KEY = 'dokoPwaDismissedAt';
  var DISMISS_MS = 7 * 24 * 60 * 60 * 1000;      // don't nag again for 7 days

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  // false = the banner comes back on every page load / re-open until the app is installed.
  // true  = after "Not now" it stays hidden for DISMISS_MS.
  var REMEMBER_DISMISS = false;
  function recentlyDismissed() {
    if (!REMEMBER_DISMISS) return false;
    try { var t = +localStorage.getItem(DISMISS_KEY) || 0; return Date.now() - t < DISMISS_MS; } catch (e) { return false; }
  }
  function rememberDismiss() {
    if (!REMEMBER_DISMISS) return;
    try { localStorage.setItem(DISMISS_KEY, String(Date.now())); } catch (e) {}
  }

  /* ---------- 1. Splash (installed app, first page of a session) ---------- */
  function runSplash() {
    var root = document.documentElement;
    if (!root.classList.contains('pwa-booting')) return;

    var splash = el('div'); splash.id = 'pwaSplash'; splash.setAttribute('role', 'status');
    var logo = el('img', 'splash-logo'); logo.src = BASE + 'assets/pwa/icon-192.png'; logo.alt = '';
    splash.appendChild(logo);
    splash.appendChild(el('h1', null, 'Doko Ina Mafita'));
    splash.appendChild(el('p', null, S.tagline || ''));
    splash.appendChild(el('div', 'splash-bar'));
    document.body.appendChild(splash);
    root.classList.remove('pwa-booting');           // splash itself is exempt from the hiding rule

    try { sessionStorage.setItem('dokoSplashShown', '1'); } catch (e) {}
    var started = Date.now();
    function hide() {
      var wait = Math.max(0, SPLASH_MIN_MS - (Date.now() - started));   // keep it visible long enough to read
      setTimeout(function () {
        splash.classList.add('hide');
        setTimeout(function () { splash.remove(); }, 600);
      }, wait);
    }
    if (document.readyState === 'complete') hide(); else window.addEventListener('load', hide);
  }

  /* ---------- 2. Install experience ---------- */
  var deferredPrompt = null;
  var banner = null;

  function removeBanner() { if (banner) { banner.remove(); banner = null; } }

  function buildBanner(subText, withInstallButton) {
    if (banner || isStandalone || recentlyDismissed()) return;
    banner = el('div', 'pwa-install'); banner.setAttribute('role', 'dialog');
    banner.setAttribute('aria-label', S.installTitle || 'Install');

    var img = el('img'); img.src = BASE + 'assets/pwa/icon-192.png'; img.alt = '';
    var text = el('div', 'pwa-text');
    text.appendChild(el('strong', null, S.installTitle));
    text.appendChild(el('span', 'sub', subText));

    var actions = el('div', 'pwa-actions');
    if (withInstallButton) {
      var ok = el('button', 'pwa-btn primary', S.installBtn); ok.type = 'button';
      ok.addEventListener('click', promptInstall);
      actions.appendChild(ok);
    }
    var no = el('button', 'pwa-btn ghost', withInstallButton ? S.notNow : S.gotIt); no.type = 'button';
    no.addEventListener('click', function () { rememberDismiss(); removeBanner(); });
    actions.appendChild(no);

    banner.appendChild(img); banner.appendChild(text); banner.appendChild(actions);
    document.body.appendChild(banner);
  }

  function promptInstall() {
    if (!deferredPrompt) return;
    var p = deferredPrompt; deferredPrompt = null;
    p.prompt();
    p.userChoice.then(function (choice) {
      if (choice.outcome !== 'accepted') rememberDismiss();
      removeBanner();
    }).catch(function () { removeBanner(); });
  }

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();                              // we show our own, less intrusive UI
    deferredPrompt = e;
    if (!isStandalone) setTimeout(function () { if (deferredPrompt) buildBanner(S.installSub, true); }, 2500);
  });
  window.addEventListener('appinstalled', function () {
    deferredPrompt = null; removeBanner();
    try { localStorage.removeItem(DISMISS_KEY); } catch (e) {}
  });

  // iOS has no install API: show manual instructions (never inside the installed app).
  if (isIOS && !isStandalone) {
    window.addEventListener('load', function () { setTimeout(function () { buildBanner(S.iosSub, false); }, 3000); });
  }

  // Lets any future "Install app" link/button trigger the prompt.
  window.DokoPWA = { canInstall: function () { return !!deferredPrompt; }, install: promptInstall, isStandalone: isStandalone };

  /* ---------- 3. Service worker + controlled updates ---------- */
  var refreshing = false;
  function showUpdate(worker) {
    if (document.querySelector('.pwa-update')) return;
    var bar = el('div', 'pwa-update'); bar.setAttribute('role', 'alert');
    bar.appendChild(el('div', 'pwa-text', S.updateMsg));
    var go = el('button', 'pwa-btn primary', S.updateBtn); go.type = 'button';
    var later = el('button', 'pwa-btn ghost', S.later); later.type = 'button';
    go.addEventListener('click', function () { go.disabled = true; worker.postMessage({ type: 'SKIP_WAITING' }); });
    later.addEventListener('click', function () { bar.remove(); });
    bar.appendChild(go); bar.appendChild(later);
    document.body.appendChild(bar);
  }

  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(BASE + 'service-worker.js', { scope: BASE }).then(function (reg) {
        if (reg.waiting && navigator.serviceWorker.controller) showUpdate(reg.waiting);
        reg.addEventListener('updatefound', function () {
          var nw = reg.installing;
          if (!nw) return;
          nw.addEventListener('statechange', function () {
            if (nw.state === 'installed' && navigator.serviceWorker.controller) showUpdate(nw);
          });
        });
        // Look for a new version when the app returns to the foreground (and hourly).
        document.addEventListener('visibilitychange', function () { if (!document.hidden) reg.update().catch(function () {}); });
        setInterval(function () { reg.update().catch(function () {}); }, 60 * 60 * 1000);
      }).catch(function () { /* SW unavailable: the site keeps working as a normal website */ });

      // Reload exactly once, and only after the user chose "Update now".
      navigator.serviceWorker.addEventListener('controllerchange', function () {
        if (refreshing || !document.querySelector('.pwa-update')) return;
        refreshing = true; location.reload();
      });
    });
  }

  /* ---------- 4. Offline indicator (recovers automatically) ---------- */
  var pill = null;
  function syncOnline() {
    if (!navigator.onLine) {
      if (!pill) { pill = el('div', 'pwa-offline-pill', S.offline); pill.setAttribute('role', 'status'); document.body.appendChild(pill); }
    } else if (pill) { pill.remove(); pill = null; }
  }
  window.addEventListener('online', syncOnline);
  window.addEventListener('offline', syncOnline);

  document.addEventListener('DOMContentLoaded', function () { runSplash(); syncOnline(); });
})();
