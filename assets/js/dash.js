/* =====================================================
   DOKO INA MAFITA - Dashboard enhancements
   * bell rings when there are unread notifications
   * message boxes reveal while scrolling
   * success messages fade away by themselves (errors stay)
   * spinner on submit + no double submit
   * ripple on buttons   * live preview of a chosen profile photo
   Load AFTER script.js.
===================================================== */
(function () {
  'use strict';

  var REDUCE = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn); else fn();
  }

  /* bell: mark the button that holds the unread badge */
  function initBell() {
    var badge = document.querySelector('.dash-header .notif-badge');
    if (badge && badge.parentNode) badge.parentNode.classList.add('has-unread');
  }

  /* reveal message boxes as they enter the screen */
  function initReveal() {
    if (REDUCE || !('IntersectionObserver' in window)) return;
    var boxes = document.querySelectorAll('.message-box');
    if (!boxes.length) return;

    document.documentElement.classList.add('js-dash');
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        io.unobserve(el);
        el.classList.add('in');
        window.setTimeout(function () {                     // give hover effects back afterwards
          el.classList.remove('dash-reveal', 'in');
          el.style.transitionDelay = '';
        }, 900);
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -5% 0px' });

    for (var i = 0; i < boxes.length; i++) {
      boxes[i].classList.add('dash-reveal');
      boxes[i].style.transitionDelay = ((i % 5) * 70) + 'ms';
      io.observe(boxes[i]);
    }
  }

  /* success messages close themselves after a few seconds; errors never do */
  function initAlerts() {
    var nodes = document.querySelectorAll('.dash-container > .success');
    for (var i = 0; i < nodes.length; i++) {
      (function (el) {
        window.setTimeout(function () {
          el.style.maxHeight = el.offsetHeight + 'px';
          void el.offsetWidth;
          el.classList.add('is-leaving');
          window.setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 700);
        }, 6000);
      })(nodes[i]);
    }
  }

  /* Spinner on submit. The button is NOT disabled on purpose: a disabled button
     is not sent with the form, and PHP checks $_POST['send_message'] / ['upload_photo']. */
  function initSubmitLoading() {
    var forms = document.querySelectorAll('.dash-container form');
    for (var i = 0; i < forms.length; i++) {
      (function (form) {
        var timer = 0;
        var btn = null;

        function reset() {
          form.removeAttribute('data-sent');
          if (btn) { btn.classList.remove('is-loading'); btn.removeAttribute('aria-busy'); }
        }

        form.addEventListener('submit', function (e) {
          if (form.getAttribute('data-sent') === '1') { e.preventDefault(); return; }   // block double taps
          form.setAttribute('data-sent', '1');
          btn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
          if (btn) { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); }
          window.clearTimeout(timer);
          timer = window.setTimeout(reset, 30000);                                     // safety net (slow uploads)
        });

        window.addEventListener('pageshow', function (e) { if (e.persisted) reset(); }); // back button
      })(forms[i]);
    }
  }

  /* ripple on buttons */
  function initRipple() {
    if (REDUCE) return;
    document.addEventListener('pointerdown', function (e) {
      var btn = e.target.closest && e.target.closest('.dash-card button, .btn-send');
      if (!btn || btn.classList.contains('is-loading')) return;
      var rect = btn.getBoundingClientRect();
      var size = Math.max(rect.width, rect.height) * 2;
      var span = document.createElement('span');
      span.className = 'dash-ripple';
      span.style.width = span.style.height = size + 'px';
      span.style.left = (e.clientX - rect.left - size / 2) + 'px';
      span.style.top = (e.clientY - rect.top - size / 2) + 'px';
      btn.appendChild(span);
      window.setTimeout(function () { if (span.parentNode) span.parentNode.removeChild(span); }, 650);
    }, { passive: true });
  }

  /* show the chosen photo in the avatar before it is uploaded */
  function initAvatarPreview() {
    var input = document.querySelector('.profile-card input[type="file"]');
    var avatar = document.querySelector('.profile-card .profile-avatar');
    if (!input || !avatar || !window.URL || !URL.createObjectURL) return;
    var lastUrl = null;

    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file || file.type.indexOf('image/') !== 0) return;
      if (lastUrl) URL.revokeObjectURL(lastUrl);
      lastUrl = URL.createObjectURL(file);
      avatar.src = lastUrl;
      avatar.classList.remove('avatar-swap');
      void avatar.offsetWidth;
      if (!REDUCE) avatar.classList.add('avatar-swap');
    });
  }

  ready(function () {
    initBell();
    initReveal();
    initAlerts();
    initSubmitLoading();
    initRipple();
    initAvatarPreview();
  });
})();