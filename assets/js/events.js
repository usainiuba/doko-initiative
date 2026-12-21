/* =====================================================
   DOKO INA MAFITA - Events & Honours (index.php)
   * photo slider: moves right to left by itself, dots jump to a photo
   * "Read More" opens the details sheet
   * tap a sample photo to see it full screen
   Load AFTER home.js.
===================================================== */
(function () {
  'use strict';

  var REDUCE = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var AUTOPLAY_MS = 4500;      // time each photo stays on screen
  var SLIDE_MS = 760;          // a little longer than the CSS slide time (.7s)

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn); else fn();
  }
  function safe(fn) {
    try { fn(); } catch (err) { /* one feature failing must not stop the others */ }
  }

  /* ---------- photo slider ---------- */
  function initSlider(root) {
    var track = root.querySelector('.ev-track');
    var dotsBox = root.querySelector('.ev-dots');
    if (!track || !dotsBox) return;

    var slides = track.children;
    var n = slides.length;
    if (n < 2) return;

    // a copy of the first photo at the end lets the last photo slide on to the first one
    var clone = slides[0].cloneNode(true);
    clone.setAttribute('aria-hidden', 'true');
    var cloneImg = clone.querySelector('img');
    if (cloneImg) cloneImg.removeAttribute('loading');
    track.appendChild(clone);

    var index = 0;
    var timer = 0;
    var fixTimer = 0;
    var inView = false;
    var dots = [];

    for (var i = 0; i < n; i++) {
      (function (position) {
        var dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'ev-dot';
        dot.setAttribute('aria-label', (position + 1) + ' / ' + n);
        dot.addEventListener('click', function () { goTo(position); restart(); });
        dotsBox.appendChild(dot);
        dots.push(dot);
      })(i);
    }

    function paintDots() {
      var active = index % n;                                   // the copy counts as photo 1
      for (var d = 0; d < dots.length; d++) {
        if (d === active) dots[d].setAttribute('aria-current', 'true');
        else dots[d].removeAttribute('aria-current');
      }
    }

    function move(to, animate) {
      track.style.transition = (animate && !REDUCE) ? '' : 'none';
      track.style.transform = 'translate3d(' + (-to * 100) + '%,0,0)';
      index = to;
      paintDots();
    }

    function jump(to) {                                         // instant move, nobody sees it
      move(to, false);
      void track.offsetWidth;
    }

    function next() {
      if (index >= n) jump(0);
      move(index + 1, true);
      window.clearTimeout(fixTimer);
      if (index === n) {                                        // reached the copy: quietly go back to the real first photo
        fixTimer = window.setTimeout(function () { if (index === n) jump(0); }, REDUCE ? 0 : SLIDE_MS);
      }
    }

    function prev() {
      if (index <= 0) jump(n);
      move(index - 1, true);
    }

    function goTo(position) {
      if (index >= n) jump(0);
      move(position, true);
    }

    function stop() { window.clearInterval(timer); timer = 0; }
    function play() {
      stop();
      if (REDUCE || !inView || document.hidden) return;
      timer = window.setInterval(next, AUTOPLAY_MS);
    }
    function restart() { play(); }

    // pause while the finger / mouse is on the slider
    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', play);
    root.addEventListener('focusin', stop);
    root.addEventListener('focusout', play);

    // swipe left / right
    var startX = 0, startY = 0, touching = false;
    root.addEventListener('touchstart', function (e) {
      var t = e.touches[0];
      startX = t.clientX; startY = t.clientY; touching = true;
      stop();
    }, { passive: true });
    root.addEventListener('touchend', function (e) {
      if (!touching) return;
      touching = false;
      var t = e.changedTouches[0];
      var dx = t.clientX - startX;
      var dy = t.clientY - startY;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
        if (dx < 0) next(); else prev();
      }
      play();
    }, { passive: true });

    document.addEventListener('visibilitychange', play);

    // run only while the slider is on the screen
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        inView = entries[0].isIntersecting;
        if (inView) play(); else stop();
      }, { threshold: 0.25 }).observe(root);
    } else {
      inView = true;
      play();
    }

    paintDots();
  }

  function initSliders() {
    var roots = document.querySelectorAll('[data-ev-slider]');
    for (var i = 0; i < roots.length; i++) safe((function (r) { return function () { initSlider(r); }; })(roots[i]));
  }

  /* ---------- details sheet ---------- */
  function initModals() {
    var openers = document.querySelectorAll('[data-ev-open]');
    if (!openers.length) return;

    var active = null;
    var lastFocus = null;

    function closeActive() {
      if (!active) return;
      active.hidden = true;
      active = null;
      document.documentElement.classList.remove('ev-lock');
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    function openModal(modal, opener) {
      lastFocus = opener;
      active = modal;
      modal.hidden = false;
      document.documentElement.classList.add('ev-lock');
      var sheet = modal.querySelector('.ev-sheet');
      if (sheet) { sheet.scrollTop = 0; sheet.focus(); }
    }

    for (var i = 0; i < openers.length; i++) {
      (function (opener) {
        var modal = document.getElementById('ev-modal-' + opener.getAttribute('data-ev-open'));
        if (!modal) return;
        document.body.appendChild(modal);                       // so nothing in the page can clip or move it
        opener.addEventListener('click', function () { openModal(modal, opener); });

        var closers = modal.querySelectorAll('[data-ev-close]');
        for (var c = 0; c < closers.length; c++) closers[c].addEventListener('click', closeActive);
      })(openers[i]);
    }

    document.addEventListener('keydown', function (e) {
      if (!active) return;
      if (e.key === 'Escape') { closeActive(); return; }
      if (e.key === 'Tab') {                                    // keep the keyboard inside the sheet
        e.preventDefault();
        var closeBtn = active.querySelector('.ev-close');
        if (closeBtn) closeBtn.focus();
      }
    });
  }

  /* ---------- tap a sample photo to see it full screen ---------- */
  function initLightbox() {
    var grids = document.querySelectorAll('[data-ev-samples]');
    if (!grids.length) return;

    var box = document.createElement('div');
    box.className = 'ev-lightbox';
    box.hidden = true;
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.innerHTML = '<button type="button" class="ev-lb-close">\u2715</button><img alt="">';
    document.body.appendChild(box);

    var big = box.querySelector('img');
    var closeBtn = box.querySelector('.ev-lb-close');
    var lastFocus = null;

    function open(src, trigger, label) {
      lastFocus = trigger;
      closeBtn.setAttribute('aria-label', label || 'Close');
      big.src = src;
      box.hidden = false;
      document.documentElement.classList.add('ev-lock');
      closeBtn.focus();
    }
    function close() {
      if (box.hidden) return;
      box.hidden = true;
      big.removeAttribute('src');
      document.documentElement.classList.remove('ev-lock');
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    box.addEventListener('click', close);
    document.addEventListener('keydown', function (e) {
      if (box.hidden) return;
      if (e.key === 'Escape') close();
      else if (e.key === 'Tab') { e.preventDefault(); closeBtn.focus(); }
    });

    for (var g = 0; g < grids.length; g++) {
      (function (grid) {
        var label = grid.getAttribute('data-close-label');
        var items = grid.querySelectorAll('.ev-sample');
        for (var i = 0; i < items.length; i++) {
          (function (item) {
            item.addEventListener('click', function () {
              var img = item.querySelector('img');
              if (img) open(img.currentSrc || img.src, item, label);
            });
          })(items[i]);
        }
      })(grids[g]);
    }
  }

  /* ---------- reveal card, slider and samples while scrolling ---------- */
  function initReveal() {
    if (REDUCE || !('IntersectionObserver' in window)) return;
    var nodes = document.querySelectorAll('.ev-card, .ev-slider, .ev-samples');
    if (!nodes.length) return;

    document.documentElement.classList.add('js-ev');
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        io.unobserve(el);
        el.classList.add('in');
        window.setTimeout(function () { el.classList.remove('ev-reveal', 'in'); }, 900);
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -5% 0px' });

    for (var i = 0; i < nodes.length; i++) {
      nodes[i].classList.add('ev-reveal');
      io.observe(nodes[i]);
    }
  }

  ready(function () {
    safe(initSliders);
    safe(initModals);
    safe(initLightbox);
    safe(initReveal);
  });
})();