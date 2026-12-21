/* =====================================================
   DOKO INA MAFITA - Login / Registration enhancements
   * show / hide password   * password strength meter
   * loading state on submit (no double submit)   * button ripple
   Load AFTER script.js.
===================================================== */
(function () {
  'use strict';

  var REDUCE = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var LANG = (document.documentElement.lang || 'en').slice(0, 2);
  var TEXT = {
    en: { show: 'Show password', hide: 'Hide password', levels: ['', 'Weak', 'Fair', 'Good', 'Strong'] },
    ha: { show: 'Nuna kalmar sirri', hide: 'Ɓoye kalmar sirri', levels: ['', 'Mai rauni', 'Matsakaici', 'Mai kyau', 'Mai ƙarfi'] }
  };
  var T = TEXT[LANG] || TEXT.en;

  var EYE = '<svg class="eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  var EYE_OFF = '<svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn); else fn();
  }

  /* After the first entrance, tab switches animate without the start delay */
  function initReadyFlag() {
    var card = document.querySelector('.auth-container');
    if (!card) return;
    function mark() { card.classList.add('auth-ready'); }
    window.setTimeout(mark, 1100);
    var tabs = card.querySelectorAll('.tab');
    for (var i = 0; i < tabs.length; i++) tabs[i].addEventListener('click', mark);
  }

  /* Eye button on every password field */
  function initPasswordToggle() {
    var inputs = document.querySelectorAll('.auth-container input[type="password"]');
    for (var i = 0; i < inputs.length; i++) {
      (function (input) {
        var wrap = document.createElement('div');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var btn = document.createElement('button');
        btn.type = 'button';                       // never submits the form
        btn.className = 'pw-toggle';
        btn.setAttribute('aria-label', T.show);
        btn.setAttribute('aria-pressed', 'false');
        btn.innerHTML = EYE + EYE_OFF;
        wrap.appendChild(btn);

        btn.addEventListener('click', function () {
          var show = input.type === 'password';
          input.type = show ? 'text' : 'password';
          btn.classList.toggle('is-visible', show);
          btn.setAttribute('aria-label', show ? T.hide : T.show);
          btn.setAttribute('aria-pressed', show ? 'true' : 'false');
          input.focus();
        });
      })(inputs[i]);
    }
  }

  /* Strength meter under the password field of the registration form only */
  function strengthLevel(p) {
    if (!p) return 0;
    var s = 0;
    if (p.length >= 6) s++;
    if (p.length >= 8 && /\d/.test(p) && /[A-Za-z]/.test(p)) s++;
    if (p.length >= 10) s++;
    if (p.length >= 8 && /[^A-Za-z0-9]/.test(p)) s++;
    return Math.min(4, Math.max(1, s));
  }

  function initStrengthMeter() {
    var input = document.querySelector('#registerForm input[type="password"]');
    if (!input) return;
    var anchor = input.parentNode.classList.contains('pw-wrap') ? input.parentNode : input;

    var meter = document.createElement('div');
    meter.className = 'pw-meter';
    meter.setAttribute('aria-live', 'polite');
    meter.innerHTML = '<div class="pw-meter-track"><span class="pw-meter-bar"></span></div><div class="pw-meter-text"></div>';
    anchor.parentNode.insertBefore(meter, anchor.nextSibling);
    var label = meter.querySelector('.pw-meter-text');

    input.addEventListener('input', function () {
      var level = strengthLevel(input.value);
      meter.classList.toggle('show', level > 0);
      meter.setAttribute('data-level', String(level));
      label.textContent = T.levels[level] || '';
    });
  }

  /* Spinner on submit. The button is NOT disabled on purpose: a disabled
     button is not sent with the form and PHP checks $_POST['login'] / ['register']. */
  function initSubmitLoading() {
    var forms = document.querySelectorAll('.auth-container form');
    for (var i = 0; i < forms.length; i++) {
      (function (form) {
        var btn = form.querySelector('button[type="submit"]');
        if (!btn) return;
        var resetTimer = 0;

        function reset() {
          form.removeAttribute('data-sent');
          btn.classList.remove('is-loading');
          btn.removeAttribute('aria-busy');
        }

        form.addEventListener('submit', function (e) {
          if (form.getAttribute('data-sent') === '1') { e.preventDefault(); return; }   // block double clicks
          form.setAttribute('data-sent', '1');
          btn.classList.add('is-loading');
          btn.setAttribute('aria-busy', 'true');
          window.clearTimeout(resetTimer);
          resetTimer = window.setTimeout(reset, 15000);                                // safety net
        });

        window.addEventListener('pageshow', function (e) { if (e.persisted) reset(); }); // back button
      })(forms[i]);
    }
  }

  /* Ripple on the main button */
  function initRipple() {
    if (REDUCE) return;
    document.addEventListener('pointerdown', function (e) {
      var btn = e.target.closest && e.target.closest('.btn-primary.full');
      if (!btn || btn.classList.contains('is-loading')) return;
      var rect = btn.getBoundingClientRect();
      var size = Math.max(rect.width, rect.height) * 2;
      var span = document.createElement('span');
      span.className = 'auth-ripple';
      span.style.width = span.style.height = size + 'px';
      span.style.left = (e.clientX - rect.left - size / 2) + 'px';
      span.style.top = (e.clientY - rect.top - size / 2) + 'px';
      btn.appendChild(span);
      window.setTimeout(function () { if (span.parentNode) span.parentNode.removeChild(span); }, 650);
    }, { passive: true });
  }

  ready(function () {
    initReadyFlag();
    initPasswordToggle();
    initStrengthMeter();
    initSubmitLoading();
    initRipple();
  });
})();