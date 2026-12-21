/* =====================================================
   DOKO INA MAFITA - Home page animations and live numbers (index.php only)
   * scroll reveal       * header shadow        * ripple on buttons
   * menu icon: bars <-> X (follows the existing menu toggle in script.js)
   * live counters: count up when seen, then follow the database every few seconds
===================================================== */
(function () {
  'use strict';

  var REDUCE = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var POLL_MS = 8000;          // how often the numbers are refreshed while the stats are on screen
  var MAX_POLL_MS = 60000;     // slow down after errors

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn); else fn();
  }

  /* ---------- header shadow after scrolling ---------- */
  function initHeader() {
    var header = document.querySelector('header');
    if (!header) return;
    var ticking = false;
    function update() { header.classList.toggle('scrolled', (window.pageYOffset || document.documentElement.scrollTop) > 10); ticking = false; }
    window.addEventListener('scroll', function () {
      if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
    }, { passive: true });
    update();
  }

  /* ---------- menu button: bars turn into an X while the menu is open ---------- */
  function initMenuIcon() {
    var btn = document.getElementById('menuBtn');
    var menu = document.getElementById('mobileMenu');
    if (!btn || !menu) return;
    btn.setAttribute('aria-controls', 'mobileMenu');
    function sync() {
      var open = menu.classList.contains('show');
      btn.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    if (window.MutationObserver) {
      new MutationObserver(sync).observe(menu, { attributes: true, attributeFilter: ['class'] });
    }
    btn.addEventListener('click', function () { window.setTimeout(sync, 0); });
    sync();
  }

  /* ---------- ripple on buttons ---------- */
  function initRipple() {
    if (REDUCE) return;
    document.addEventListener('pointerdown', function (e) {
      var btn = e.target.closest && e.target.closest('.btn-primary, .btn-outline');
      if (!btn) return;
      var rect = btn.getBoundingClientRect();
      var size = Math.max(rect.width, rect.height) * 2;
      var span = document.createElement('span');
      span.className = 'dm-ripple';
      span.style.width = span.style.height = size + 'px';
      span.style.left = (e.clientX - rect.left - size / 2) + 'px';
      span.style.top = (e.clientY - rect.top - size / 2) + 'px';
      btn.appendChild(span);
      window.setTimeout(function () { if (span.parentNode) span.parentNode.removeChild(span); }, 650);
    }, { passive: true });
  }

  /* ---------- scroll reveal ---------- */
  function initReveal() {
    if (REDUCE || !('IntersectionObserver' in window)) return;

    var groups = [
      ['.section-title', ''],
      ['.cards .card', ''],
      ['.leaders-heading', ''],
      ['.leaders .leader', 'reveal-zoom'],
      ['.gallery img', 'reveal-zoom'],
      ['.steps .step', ''],
      ['.stats-section .stat-item', ''],
      ['.contact-info', ''],
      ['.site-footer', '']
    ];

    document.documentElement.classList.add('js-anim');
    var targets = [];
    groups.forEach(function (g) {
      var nodes = document.querySelectorAll(g[0]);
      for (var i = 0; i < nodes.length; i++) {
        var el = nodes[i];
        el.classList.add('reveal');
        if (g[1]) el.classList.add(g[1]);
        el.style.transitionDelay = ((i % 6) * 90) + 'ms';       // soft stagger inside each group
        targets.push(el);
      }
    });

    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        io.unobserve(el);
        el.classList.add('in', 'seen');
        // afterwards remove the helper classes so normal hover effects are not delayed
        window.setTimeout(function () {
          el.classList.remove('reveal', 'reveal-zoom', 'in');
          el.style.transitionDelay = '';
        }, 1500);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

    targets.forEach(function (el) { io.observe(el); });
  }

  /* ---------- live statistics ---------- */
  function format(n) {
    try { return n.toLocaleString('en-US'); } catch (e) { return String(n); }
  }

  function initStats() {
    var section = document.getElementById('stats');
    if (!section) return;
    var url = section.getAttribute('data-stats-url') || 'stats_api.php';

    var items = {};
    var order = [];
    var nodes = section.querySelectorAll('.stat-number');
    for (var i = 0; i < nodes.length; i++) {
      var el = nodes[i];
      var key = el.getAttribute('data-key');
      var target = parseInt(el.getAttribute('data-target'), 10) || 0;
      items[key] = { el: el, target: target, shown: REDUCE ? target : 0, raf: 0 };
      order.push(key);
      el.textContent = format(items[key].shown);
    }

    function animateTo(item, to, duration) {
      if (item.raf) window.cancelAnimationFrame(item.raf);
      var from = item.shown;
      if (REDUCE || from === to) { item.shown = to; item.el.textContent = format(to); item.raf = 0; return; }
      var start = null;
      function step(now) {
        if (start === null) start = now;
        var t = Math.min(1, (now - start) / duration);
        var eased = 1 - Math.pow(1 - t, 3);                       // fast start, soft landing
        item.shown = Math.round(from + (to - from) * eased);
        item.el.textContent = format(item.shown);
        if (t < 1) item.raf = window.requestAnimationFrame(step);
        else { item.shown = to; item.raf = 0; }
      }
      item.raf = window.requestAnimationFrame(step);
    }

    function bump(item) {
      if (REDUCE) return;
      item.el.classList.remove('bump');
      void item.el.offsetWidth;                                   // restart the animation
      item.el.classList.add('bump');
      window.setTimeout(function () { item.el.classList.remove('bump'); }, 900);
    }

    var started = false;
    var inView = false;
    var failures = 0;
    var busy = false;
    var timer = 0;

    function apply(data) {
      order.forEach(function (key) {
        var value = data && typeof data[key] === 'number' ? data[key] : null;
        var item = items[key];
        if (value === null || value === item.target) return;
        var grew = value > item.target;
        item.target = value;
        if (started) {
          animateTo(item, value, 900);
          if (grew) bump(item);
        }
      });
    }

    function schedule() {
      window.clearTimeout(timer);
      if (!inView || document.hidden) return;
      var delay = Math.min(MAX_POLL_MS, POLL_MS * Math.pow(2, failures));
      timer = window.setTimeout(poll, delay);
    }

    function poll() {
      if (busy || !inView || document.hidden) { schedule(); return; }
      busy = true;
      var ctl = window.AbortController ? new AbortController() : null;
      var killer = window.setTimeout(function () { if (ctl) ctl.abort(); }, 7000);
      fetch(url + (url.indexOf('?') > -1 ? '&' : '?') + 't=' + Date.now(), {
        cache: 'no-store', credentials: 'same-origin', signal: ctl ? ctl.signal : undefined
      })
        .then(function (r) { if (!r.ok) throw new Error('http'); return r.json(); })
        .then(function (data) { failures = 0; apply(data); })
        .catch(function () { failures = Math.min(failures + 1, 4); })
        .then(function () { window.clearTimeout(killer); busy = false; schedule(); });
    }

    function onEnter() {
      inView = true;
      if (!started) {
        started = true;
        order.forEach(function (key, idx) { animateTo(items[key], items[key].target, 1800 + idx * 250); });
      }
      window.clearTimeout(timer);
      timer = window.setTimeout(poll, 1500);    // first refresh shortly after the first count
    }
    function onLeave() { inView = false; window.clearTimeout(timer); }

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) { if (entry.isIntersecting) onEnter(); else onLeave(); });
      }, { threshold: 0.35 }).observe(section);
    } else {
      onEnter();
    }

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) { window.clearTimeout(timer); }
      else if (inView) { window.clearTimeout(timer); timer = window.setTimeout(poll, 300); }
    });
  }

  ready(function () {
    initHeader();
    initMenuIcon();
    initRipple();
    initReveal();
    initStats();
  });
})();