/* =====================================================
   DOKO INA MAFITA - Public FAQ animations (faq.php)
   * menu button: bars turn into an X
   * questions appear one after another while scrolling
   * smooth accordion (exact height instead of a fixed 2000px)
   * items pop back in when a search brings them back
   Load AFTER faq.js.
===================================================== */
(function () {
  'use strict';

  var REDUCE = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn); else fn();
  }

  /* run each feature on its own, so one failing never stops the others */
  function safe(fn) {
    try { fn(); } catch (err) { /* ignore */ }
  }

  /* ---------- menu button: the three bars turn into an X while the menu is open ---------- */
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

  /* ---------- headings and questions appear one after another ---------- */
  function initReveal() {
    if (REDUCE || !('IntersectionObserver' in window)) return;
    var nodes = document.querySelectorAll('.faq-category, .faq-item');
    if (!nodes.length) return;

    document.documentElement.classList.add('js-faq');

    var io = new IntersectionObserver(function (entries) {
      var order = 0;                                   // position inside this group of newly visible items
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        io.unobserve(el);

        var delay = order * 110;                       // each item starts 110ms after the previous one
        order++;
        el.style.transitionDelay = delay + 'ms';
        el.classList.add('in');

        window.setTimeout(function () {                // give hover effects back afterwards
          el.classList.remove('faq-reveal', 'in');
          el.style.transitionDelay = '';
        }, delay + 900);
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -5% 0px' });

    for (var i = 0; i < nodes.length; i++) {
      nodes[i].classList.add('faq-reveal');
      io.observe(nodes[i]);
    }
  }

  /* ---------- accordion: set the real height of the answer whenever an item opens or closes ---------- */
  function initAccordion() {
    if (!window.MutationObserver) return;
    var items = document.querySelectorAll('.faq-item');

    function sync(item) {
      var answer = item.querySelector('.faq-answer');
      if (!answer) return;
      answer.style.maxHeight = item.classList.contains('open') ? answer.scrollHeight + 'px' : '';
    }

    for (var i = 0; i < items.length; i++) {
      (function (item) {
        new MutationObserver(function () { sync(item); })
          .observe(item, { attributes: true, attributeFilter: ['class'] });
      })(items[i]);
    }

    window.addEventListener('resize', function () {    // text re-wraps on rotate / resize
      for (var j = 0; j < items.length; j++) {
        if (items[j].classList.contains('open')) sync(items[j]);
      }
    });
  }

  /* ---------- when the live search shows an item again, let it pop in ---------- */
  function initFilterPop() {
    if (REDUCE || !window.MutationObserver) return;
    var items = document.querySelectorAll('.faq-item');

    for (var i = 0; i < items.length; i++) {
      (function (item) {
        var wasHidden = item.style.display === 'none';
        new MutationObserver(function () {
          var hidden = item.style.display === 'none';
          if (wasHidden && !hidden) {
            item.classList.remove('faq-pop');
            void item.offsetWidth;
            item.classList.add('faq-pop');
            window.setTimeout(function () { item.classList.remove('faq-pop'); }, 500);
          }
          wasHidden = hidden;
        }).observe(item, { attributes: true, attributeFilter: ['style'] });
      })(items[i]);
    }
  }

  ready(function () {
    safe(initMenuIcon);
    safe(initReveal);
    safe(initAccordion);
    safe(initFilterPop);
  });
})();