/* =====================================================
   DOKO INA MAFITA — phone notifications (Web Push) client
   * asks permission (button, never automatic)
   * registers this phone with the server
   * clears the alert/badge when the app is opened
   * keeps the bell number fresh while the app is open
===================================================== */
(function () {
  'use strict';

  var P = window.DOKO_PUSH;
  if (!P) return;
  var S = window.DOKO_PWA || {};
  var script = document.currentScript;
  var BASE = script && script.src ? new URL('../../', script.src).href : new URL('./', location.href).href;

  var supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
  var isStandalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function keyBytes(b64u) {
    var s = b64u.replace(/-/g, '+').replace(/_/g, '/');
    s += '='.repeat((4 - s.length % 4) % 4);
    var raw = atob(s), out = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i);
    return out;
  }

  /* ---------- clear the phone alert when the app is opened ---------- */
  function clearTray() {
    if (supported) {
      navigator.serviceWorker.ready.then(function (reg) {
        return reg.getNotifications();
      }).then(function (list) {
        list.forEach(function (n) { n.close(); });
      }).catch(function () {});
    }
    try { if (navigator.clearAppBadge) navigator.clearAppBadge().catch(function () {}); } catch (e) {}
  }

  /* ---------- keep the bell number fresh ---------- */
  function refreshBell() {
    fetch(P.api + '?action=count', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.ok) return;
        var badge = document.querySelector('.notif-badge');
        if (d.count > 0) {
          if (!badge) {
            var btn = document.querySelector('button.icon-btn[onclick*="notifications.php"]');
            if (btn) { badge = el('span', 'notif-badge'); btn.appendChild(badge); }
          }
          if (badge) badge.textContent = String(d.count);
        } else if (badge) {
          badge.remove();
        }
      }).catch(function () {});
  }

  /* ---------- register this phone with the server ---------- */
  function syncSubscription(sub) {
    var fd = new FormData();
    var j = sub.toJSON();
    fd.append('action', 'subscribe');
    fd.append('csrf_token', P.csrf);
    fd.append('endpoint', sub.endpoint);
    if (j.keys) { fd.append('p256dh', j.keys.p256dh || ''); fd.append('auth', j.keys.auth || ''); }
    return fetch(P.api, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).catch(function () { return { ok: false }; });
  }

  function subscribe() {
    return navigator.serviceWorker.ready.then(function (reg) {
      return reg.pushManager.getSubscription().then(function (sub) {
        if (sub) return sub;
        return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes(P.key) });
      }).catch(function () {
        // the server key changed: drop the old subscription and create a new one
        return reg.pushManager.getSubscription().then(function (old) { return old ? old.unsubscribe() : true; })
          .then(function () { return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes(P.key) }); });
      });
    }).then(function (sub) {
      try {
        var k = 'dokoPushSynced';
        if (sessionStorage.getItem(k) !== sub.endpoint) {
          return syncSubscription(sub).then(function (res) { if (res && res.ok) sessionStorage.setItem(k, sub.endpoint); });
        }
      } catch (e) { return syncSubscription(sub); }
    });
  }

  /* ---------- permission banner ---------- */
  var banner = null;
  function showBanner() {
    if (banner || document.querySelector('.pwa-install')) return;
    banner = el('div', 'pwa-install'); banner.setAttribute('role', 'dialog');
    var img = el('img'); img.src = BASE + 'assets/pwa/icon-192.png'; img.alt = '';
    var text = el('div', 'pwa-text');
    text.appendChild(el('strong', null, S.pushTitle || 'Turn on notifications'));
    text.appendChild(el('span', 'sub', S.pushSub || ''));
    var actions = el('div', 'pwa-actions');
    var ok = el('button', 'pwa-btn primary', S.pushBtn || 'Turn on'); ok.type = 'button';
    var no = el('button', 'pwa-btn ghost', S.notNow || 'Not now'); no.type = 'button';
    ok.addEventListener('click', function () {
      Notification.requestPermission().then(function (perm) {
        if (banner) { banner.remove(); banner = null; }
        if (perm === 'granted') subscribe().catch(function () {});
      });
    });
    no.addEventListener('click', function () {
      try { sessionStorage.setItem('dokoPushDismissed', '1'); } catch (e) {}
      if (banner) { banner.remove(); banner = null; }
    });
    actions.appendChild(ok); actions.appendChild(no);
    banner.appendChild(img); banner.appendChild(text); banner.appendChild(actions);
    document.body.appendChild(banner);
  }

  function init() {
    clearTray();
    if (!supported) return;

    if (Notification.permission === 'granted') {
      subscribe().catch(function () {});
    } else if (Notification.permission === 'default') {
      var dismissed = false;
      try { dismissed = sessionStorage.getItem('dokoPushDismissed') === '1'; } catch (e) {}
      // In a normal browser tab the install banner comes first; the installed app asks for notifications.
      if (!dismissed && (isStandalone || !('onbeforeinstallprompt' in window))) {
        setTimeout(showBanner, 4000);
      }
    }

    navigator.serviceWorker.addEventListener('message', function (e) {
      if (e.data && e.data.type === 'PUSH_NEW') refreshBell();
    });
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) { clearTray(); refreshBell(); }
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();