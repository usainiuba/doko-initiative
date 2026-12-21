/* =====================================================
   DOKO INA MAFITA — WhatsApp-style voice chat
   hold-to-record • slide to cancel • slide up to lock
   waveform • speed • auto-play next • ticks • save
   All UI text uses textContent (no innerHTML).
===================================================== */
(function () {
  'use strict';

  var card = document.getElementById('voiceCard');
  var threadEl = document.getElementById('vmThread');
  var compEl = document.getElementById('vmComposer');
  var statusEl = document.getElementById('vmStatus');
  var chatEl = document.getElementById('vmChat');
  if (!card || !threadEl || !compEl || !chatEl) return;

  var listEl = document.getElementById('vmList');
  var listItems = document.getElementById('vmListItems');
  var searchEl = document.getElementById('vmSearch');
  var backBtn = document.getElementById('vmBack');
  var headName = document.getElementById('vmHeadName');
  var headAv = document.getElementById('vmHeadAvatar');

  var S = {};
  try { S = JSON.parse(card.getAttribute('data-strings') || '{}'); } catch (e) {}
  var API = card.getAttribute('data-api');
  var CSRF = card.getAttribute('data-csrf');
  var ROLE = card.getAttribute('data-role');
  var MAX_SEC = parseInt(card.getAttribute('data-max-seconds'), 10) || 180;
  var MAX_BYTES = parseInt(card.getAttribute('data-max-bytes'), 10) || 5242880;
  var BARS = 40;

  /* ---------------- helpers ---------------- */
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function fmt(sec) {
    sec = Math.max(0, Math.floor(sec || 0));
    return String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
  }
  function vibrate(ms) { try { if (navigator.vibrate) navigator.vibrate(ms); } catch (e) {} }

  var NS = 'http://www.w3.org/2000/svg';
  var PATHS = {
    play: 'M8 5v14l11-7z',
    pause: 'M6 5h4v14H6zm8 0h4v14h-4z',
    mic: 'M12 14a3 3 0 003-3V5a3 3 0 00-6 0v6a3 3 0 003 3zm5-3a5 5 0 01-10 0H5a7 7 0 006 6.92V21h2v-3.08A7 7 0 0019 11z',
    send: 'M2 21l21-9L2 3v7l15 2-15 2z',
    trash: 'M6 19a2 2 0 002 2h8a2 2 0 002-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z',
    back: 'M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z',
    down: 'M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z',
    lock: 'M12 2a5 5 0 00-5 5v3H6a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2v-8a2 2 0 00-2-2h-1V7a5 5 0 00-5-5zm-3 8V7a3 3 0 016 0v3H9z',
    stop: 'M6 6h12v12H6z',
    done: 'M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z',
    dall: 'M18 7l-1.41-1.41-6.34 6.34 1.41 1.41L18 7zm4.24-1.41L11.66 16.17 7.48 12l-1.41 1.41L11.66 19l12-12-1.42-1.41zM.41 13.41L6 19l1.41-1.41L1.83 12 .41 13.41z'
  };
  function icon(name) {
    var s = document.createElementNS(NS, 'svg');
    s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('aria-hidden', 'true');
    var p = document.createElementNS(NS, 'path'); p.setAttribute('d', PATHS[name]);
    s.appendChild(p); return s;
  }
  function setIcon(node, name) { node.textContent = ''; node.appendChild(icon(name)); }

  function postForm(data) {
    var fd = new FormData();
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    fd.append('csrf_token', CSRF);
    return fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'server' }; }); });
  }
  function errText(code) {
    var map = { too_large: S.too_large, invalid_audio: S.invalid_audio, rate_limit: S.rate_limit,
                no_chairman: S.no_chairman, empty: S.too_short };
    return map[code] || S.upload_failed;
  }

  var statusTimer = null;
  function status(text, cls) {
    statusEl.textContent = text || '';
    statusEl.className = 'vm-status' + (cls ? ' ' + cls : '');
    clearTimeout(statusTimer);
    if (text) statusTimer = setTimeout(function () { statusEl.textContent = ''; statusEl.className = 'vm-status'; }, 5000);
  }

  /* ---------------- waveform ---------------- */
  function waveData(m) {
    var out = [], w = m.wave || '', i;
    if (/^[0-9]{20,64}$/.test(w)) {
      for (i = 0; i < BARS; i++) out.push(+w.charAt(Math.floor(i * w.length / BARS)));
    } else {
      var seed = (m.id || 7) * 17 + 3;
      for (i = 0; i < BARS; i++) { seed = (seed * 9301 + 49297) % 233280; out.push(2 + Math.floor(seed / 233280 * 6)); }
    }
    return out;
  }
  function buildWave(p) {
    if (!p.length) return '';
    var buckets = [], max = 0.0001, i, j;
    for (i = 0; i < BARS; i++) {
      var a = Math.floor(i * p.length / BARS), b = Math.max(a + 1, Math.floor((i + 1) * p.length / BARS)), v = 0;
      for (j = a; j < b && j < p.length; j++) if (p[j] > v) v = p[j];
      buckets.push(v); if (v > max) max = v;
    }
    return buckets.map(function (v) { return String(Math.min(9, Math.round(Math.sqrt(v / max) * 9))); }).join('');
  }

  /* ---------------- player ---------------- */
  var activeAudio = null;
  var rate = 1;

  function createPlayer(m, opts) {
    opts = opts || {};
    var node = el('div', 'vm-player');
    var btn = el('button', 'vm-play'); btn.type = 'button'; setIcon(btn, 'play'); btn.setAttribute('aria-label', 'Play');
    var mid = el('div', 'vm-mid');
    var wave = el('div', 'vm-wave');
    var bars = [];
    waveData(m).forEach(function (v) {
      var b = el('span'); b.style.height = (14 + v * 9) + '%'; wave.appendChild(b); bars.push(b);
    });
    var time = el('div', 'vm-time', fmt(m.duration));
    mid.appendChild(wave); mid.appendChild(time);
    var speed = el('button', 'vm-speed', rate + '×'); speed.type = 'button'; speed.setAttribute('aria-label', 'Speed');
    node.appendChild(btn); node.appendChild(mid); node.appendChild(speed);

    var audio = null, lit = -1, firstPlayDone = false;

    function paint(ratio) {
      var n = Math.floor(ratio * bars.length + 0.0001);
      if (n === lit) return;
      for (var i = 0; i < bars.length; i++) bars[i].className = i < n ? 'on' : '';
      lit = n;
    }
    function total() {
      return (audio && isFinite(audio.duration) && audio.duration > 0) ? audio.duration : (m.duration || 0);
    }
    function showError() {
      setIcon(btn, 'play'); btn.classList.remove('loading');
      if (node.parentNode && !node.parentNode.querySelector('.vm-error')) {
        node.parentNode.insertBefore(el('div', 'vm-error', S.play_error), node.nextSibling);
      }
    }
    function build() {
      audio = new Audio();
      audio.preload = 'auto';
      audio.src = m.url;
      audio.playbackRate = rate;
      audio.addEventListener('waiting', function () { btn.classList.add('loading'); });
      audio.addEventListener('canplay', function () { btn.classList.remove('loading'); });
      audio.addEventListener('playing', function () { btn.classList.remove('loading'); setIcon(btn, 'pause'); });
      audio.addEventListener('pause', function () { setIcon(btn, 'play'); });
      audio.addEventListener('timeupdate', function () {
        var d = total();
        if (d > 0) paint(Math.min(1, audio.currentTime / d));
        time.textContent = fmt(audio.currentTime);
      });
      audio.addEventListener('ended', function () {
        setIcon(btn, 'play'); paint(0); lit = -1; time.textContent = fmt(total());
        if (opts.onEnded) opts.onEnded();
      });
      audio.addEventListener('error', showError);
    }

    btn.addEventListener('click', function () {
      var old = node.parentNode && node.parentNode.querySelector('.vm-error'); if (old) old.remove();
      if (!audio) build();
      if (activeAudio && activeAudio !== audio) activeAudio.pause();
      if (audio.paused) {
        btn.classList.add('loading');
        activeAudio = audio;
        audio.playbackRate = rate;
        var p = audio.play();
        if (p && p.catch) p.catch(showError);
        if (!firstPlayDone) { firstPlayDone = true; if (opts.onFirstPlay) opts.onFirstPlay(); }
      } else {
        audio.pause();
      }
    });
    speed.addEventListener('click', function () {
      rate = rate === 1 ? 1.5 : (rate === 1.5 ? 2 : 1);
      speed.textContent = rate + '×';
      if (audio) audio.playbackRate = rate;
    });

    var dragging = false;
    function seekTo(ev) {
      var d = total();
      if (!audio || !(d > 0)) return;
      var r = wave.getBoundingClientRect();
      var ratio = Math.max(0, Math.min(1, (ev.clientX - r.left) / r.width));
      try { audio.currentTime = ratio * d; } catch (e) {}
      paint(ratio); time.textContent = fmt(ratio * d);
    }
    wave.addEventListener('pointerdown', function (ev) { dragging = true; try { wave.setPointerCapture(ev.pointerId); } catch (e) {} seekTo(ev); });
    wave.addEventListener('pointermove', function (ev) { if (dragging) seekTo(ev); });
    wave.addEventListener('pointerup', function () { dragging = false; });
    wave.addEventListener('pointercancel', function () { dragging = false; });

    return { node: node, stop: function () { if (audio) audio.pause(); } };
  }

  /* ---------------- thread ---------------- */
  var currentMember = null;
  var lastToday = '', lastYesterday = '';

  function emptyNote() { var n = el('div', 'vm-empty', S.no_messages); n.setAttribute('data-empty', '1'); return n; }

  function playNext(fromItem) {
    var n = fromItem.nextElementSibling;
    while (n) {
      if (n.classList.contains('vm-item') && n.classList.contains('theirs') && n.getAttribute('data-unplayed') === '1') {
        var b = n.querySelector('.vm-play'); if (b) b.click();
        return;
      }
      n = n.nextElementSibling;
    }
  }

    /* ---------------- delete dialog: for me / for everyone ---------------- */
  function askDelete(m, onChoose) {
    var ov = el('div', 'vm-modal'); ov.setAttribute('role', 'dialog'); ov.setAttribute('aria-modal', 'true');
    var box = el('div', 'vm-modal-box');
    function onKey(e) { if (e.key === 'Escape') close(); }
    function close() { ov.remove(); document.removeEventListener('keydown', onKey); }
    function opt(label, cls, scope) {
      var b = el('button', 'vm-modal-btn ' + cls, label); b.type = 'button';
      b.addEventListener('click', function () { close(); if (scope) onChoose(scope); });
      return b;
    }
    box.appendChild(el('div', 'vm-modal-title', S.confirm_delete));
    if (m.can_delete_everyone) box.appendChild(opt(S.delete_for_everyone, 'danger', 'everyone'));   // sender only, inside the time window
    box.appendChild(opt(S.delete_for_me, 'danger', 'me'));
    box.appendChild(opt(S.cancel, 'plain', null));
    ov.appendChild(box);
    ov.addEventListener('click', function (e) { if (e.target === ov) close(); });
    document.addEventListener('keydown', onKey);
    document.body.appendChild(ov);
  }
  function makeDeleteButton(m, item, getPlayer) {
    var del = el('button', 'vm-del', S.delete); del.type = 'button';
    del.addEventListener('click', function () {
      askDelete(m, function (scope) {
        var pl = getPlayer(); if (pl) pl.stop();
        postForm({ action: 'delete', id: m.id, scope: scope }).then(function (r) {
          if (!r.ok) { status(r.error === 'too_late' ? S.delete_too_late : S.delete_failed, 'err'); return; }
          if (scope === 'everyone') {
            // replace the voice note by a "This message was deleted" placeholder
            var ph = { id: m.id, mine: m.mine, deleted: true, can_delete: false, can_delete_everyone: false,
                       from: m.from, time: m.time, day: m.day, day_label: m.day_label };
            if (item.parentNode) item.parentNode.replaceChild(renderMessage(ph), item);
          } else {
            item.remove();
            if (!threadEl.querySelector('.vm-item')) threadEl.appendChild(emptyNote());
          }
        });
      });
    });
    return del;
  }

  function renderDeleted(m) {
    var item = el('div', 'vm-item ' + (m.mine ? 'mine' : 'theirs'));
    item.setAttribute('data-id', m.id);
    if (m.from) item.appendChild(el('div', 'vm-sender', m.from));
    var bubble = el('div', 'vm-bubble vm-deleted');
    bubble.appendChild(el('div', 'vm-deleted-text', '🚫 ' + S.msg_deleted));
    var foot = el('div', 'vm-foot');
    foot.appendChild(makeDeleteButton(m, item, function () { return null; }));   // removes the placeholder for me
    foot.appendChild(el('span', 'vm-spacer'));
    foot.appendChild(el('span', null, m.time));
    bubble.appendChild(foot);
    item.appendChild(bubble);
    return item;
  }

  function renderMessage(m) {
    if (m.deleted) return renderDeleted(m);

    var item = el('div', 'vm-item ' + (m.mine ? 'mine' : 'theirs'));
    item.setAttribute('data-id', m.id);
    if (!m.mine && m.unread) item.setAttribute('data-unplayed', '1');
    if (m.from) item.appendChild(el('div', 'vm-sender', m.from));

    var bubble = el('div', 'vm-bubble');
    var foot = el('div', 'vm-foot');
    var dot = null;

    var pl = createPlayer(m, {
      onFirstPlay: function () {
        if (!m.mine && m.unread) {
          m.unread = false; item.removeAttribute('data-unplayed');
          if (dot) dot.remove();
          postForm({ action: 'read', id: m.id });
        }
      },
      onEnded: function () { if (!m.mine) playNext(item); }
    });
    bubble.appendChild(pl.node);

    var dl = el('a', 'vm-mini'); dl.href = m.download; dl.setAttribute('download', '');
    dl.setAttribute('aria-label', S.save); dl.title = S.save; dl.appendChild(icon('down'));
    foot.appendChild(dl);

    foot.appendChild(makeDeleteButton(m, item, function () { return pl; }));
    foot.appendChild(el('span', 'vm-spacer'));
    if (!m.mine && m.unread) { dot = el('span', 'vm-unplayed'); foot.appendChild(dot); }
    foot.appendChild(el('span', null, m.time));
    if (m.mine) {
      var t = el('span', 'vm-tick' + (m.read ? ' read' : '')); t.appendChild(icon(m.read ? 'dall' : 'done'));
      foot.appendChild(t);
    }
    bubble.appendChild(foot);
    item.appendChild(bubble);
    return item;
  }

  function dayLabel(m) {
    if (m.day === lastToday) return S.today;
    if (m.day === lastYesterday) return S.yesterday;
    return m.day_label;
  }
  function renderThread(messages) {
    threadEl.textContent = '';
    if (!messages.length) { threadEl.appendChild(emptyNote()); return; }
    var prev = '';
    messages.forEach(function (m) {
      if (m.day !== prev) { threadEl.appendChild(el('div', 'vm-day', dayLabel(m))); prev = m.day; }
      threadEl.appendChild(renderMessage(m));
    });
  }

  function loadThread(silent) {
    if (ROLE === 'chairman' && !currentMember) return Promise.resolve();
    if (!silent) { threadEl.textContent = ''; threadEl.appendChild(el('div', 'vm-empty', S.loading)); }
    var url = API + '?action=thread' + (ROLE === 'chairman' ? '&with=' + encodeURIComponent(currentMember) : '');
    return fetch(url, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data.ok) throw new Error('x');
        if (silent && activeAudio && !activeAudio.paused) return;       // never interrupt playback
        lastToday = data.today; lastYesterday = data.yesterday;
        var stick = threadEl.scrollTop + threadEl.clientHeight >= threadEl.scrollHeight - 40;
        renderThread(data.messages);
        if (!silent || stick) threadEl.scrollTop = threadEl.scrollHeight;
      })
      .catch(function () {
        if (!silent) { threadEl.textContent = ''; threadEl.appendChild(el('div', 'vm-empty', S.load_failed)); }
      });
  }
  function appendMessage(m) {
    var empty = threadEl.querySelector('[data-empty]'); if (empty) empty.remove();
    if (!threadEl.querySelector('.vm-day:last-of-type') || m.day !== lastDayShown()) {
      threadEl.appendChild(el('div', 'vm-day', dayLabel(m)));
    }
    threadEl.appendChild(renderMessage(m));
    threadEl.scrollTop = threadEl.scrollHeight;
  }
  function lastDayShown() {
    var items = threadEl.querySelectorAll('.vm-day');
    return items.length ? items[items.length - 1].textContent : '';
  }

  /* ---------------- recorder / composer ---------------- */
  var CANDIDATES = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4;codecs=mp4a.40.2',
                    'audio/mp4', 'audio/webm', 'audio/ogg'];
  function pickMime() {
    if (!window.MediaRecorder || !MediaRecorder.isTypeSupported) return '';
    for (var i = 0; i < CANDIDATES.length; i++) {
      try { if (MediaRecorder.isTypeSupported(CANDIDATES[i])) return CANDIDATES[i]; } catch (e) {}
    }
    return '';
  }
  function extFor(type) {
    type = (type || '').toLowerCase();
    if (type.indexOf('webm') > -1) return 'webm';
    if (type.indexOf('ogg') > -1) return 'ogg';
    if (type.indexOf('mp4') > -1 || type.indexOf('m4a') > -1 || type.indexOf('aac') > -1) return 'm4a';
    if (type.indexOf('mpeg') > -1 || type.indexOf('mp3') > -1) return 'mp3';
    if (type.indexOf('wav') > -1) return 'wav';
    return 'webm';
  }

  var live = !!(window.isSecureContext && navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder);
  var AC = window.AudioContext || window.webkitAudioContext;

  var mode = 'idle';                       // idle | holding | locked | preview | busy
  var stream = null, recorder = null, chunks = [], mimeUsed = '', startedAt = 0;
  var timer = null, sampler = null, actx = null, analyser = null, abuf = null, peaks = [];
  var pBlob = null, pUrl = null, pDur = 0, pWave = '';
  var g = { active: false, released: false, started: false, x0: 0, y0: 0 };
  var barEl, micEl, lockEl, slideEl, previewPlayer = null;

  function buildComposer() {
    compEl.textContent = '';
    barEl = el('div', 'vm-bar');
    compEl.appendChild(barEl);
    if (live) {
      lockEl = el('div', 'vm-lock'); lockEl.appendChild(icon('lock')); lockEl.appendChild(el('span', null, S.slide_lock));
      compEl.appendChild(lockEl);
      micEl = el('button', 'vm-mic'); micEl.type = 'button'; micEl.appendChild(icon('mic'));
      micEl.setAttribute('aria-label', S.record);
      compEl.appendChild(micEl);
      bindMic();
    }
  }
  function setBar(nodes) {
    barEl.textContent = '';
    nodes.forEach(function (n) { barEl.appendChild(n); });
  }
  function roundBtn(kind, iconName, label, handler) {
    var b = el('button', 'vm-round ' + kind); b.type = 'button'; b.appendChild(icon(iconName));
    b.setAttribute('aria-label', label); b.title = label; b.addEventListener('click', handler); return b;
  }
  function cleanupPreview() {
    if (previewPlayer) { previewPlayer.stop(); previewPlayer = null; }
    if (pUrl) { URL.revokeObjectURL(pUrl); pUrl = null; }
    pBlob = null; pDur = 0; pWave = '';
  }
  function releaseMedia() {
    clearInterval(timer); clearInterval(sampler);
    if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
    if (actx) { try { actx.close(); } catch (e) {} actx = null; analyser = null; }
  }

  function resetComposer() {
    cleanupPreview();
    mode = 'idle'; g.active = false;
    compEl.className = 'vm-composer';
    if (live) {
      setBar([el('div', 'vm-hint-bar', S.hold_hint)]);
    } else {
      var lab = el('label', 'vm-file', '🎙 ' + S.choose_file);
      var inp = el('input'); inp.type = 'file'; inp.accept = 'audio/*'; inp.setAttribute('capture', ''); inp.style.display = 'none';
      inp.addEventListener('change', function () { if (inp.files && inp.files[0]) usePickedFile(inp.files[0]); });
      lab.appendChild(inp);
      setBar([el('div', 'vm-warn', window.isSecureContext ? S.unsupported : S.insecure), lab]);
    }
  }

  /* --- gestures on the mic button --- */
  function bindMic() {
    micEl.addEventListener('contextmenu', function (e) { e.preventDefault(); });
    micEl.addEventListener('pointerdown', function (ev) {
      if (ev.button && ev.button !== 0) return;
      if (mode !== 'idle') return;
      ev.preventDefault();
      try { micEl.setPointerCapture(ev.pointerId); } catch (e) {}
      g = { active: true, released: false, started: false, x0: ev.clientX, y0: ev.clientY };
      mode = 'holding';
      startRecording();
    });
    micEl.addEventListener('pointermove', function (ev) {
      if (mode !== 'holding' || !g.started || g.released) return;
      var dx = ev.clientX - g.x0, dy = ev.clientY - g.y0;
      if (slideEl) {
        var d = Math.min(0, dx);
        slideEl.style.transform = 'translateX(' + (d / 2) + 'px)';
        slideEl.style.opacity = String(Math.max(0.2, 1 + d / 140));
      }
      if (lockEl) lockEl.classList.toggle('near', dy < -35);
      if (dx < -90) { cancelRecording(); vibrate(20); }
      else if (dy < -70) { lockRecording(); }
    });
    micEl.addEventListener('pointerup', onRelease);
    micEl.addEventListener('pointercancel', function () {
      if (mode === 'holding' && g.started) cancelRecording(); else g.released = true;
    });
  }
  function onRelease() {
    if (mode !== 'holding') return;
    g.released = true;
    if (!g.started) return;                                  // permission prompt still open: lock when it starts
    var held = Date.now() - startedAt;
    if (held < 600) lockRecording();                         // quick tap = hands-free mode (also desktop click)
    else sendRecording();                                    // released after holding = send (like WhatsApp)
  }

  function canRecord() {
    if (ROLE === 'chairman' && !currentMember) return false;
    return true;
  }

  function startRecording() {
    if (!canRecord()) { resetComposer(); return; }
    status('');
    navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } })
      .then(function (st) {
        if (mode !== 'holding') { st.getTracks().forEach(function (t) { t.stop(); }); return; }
        stream = st; chunks = []; peaks = [];
        mimeUsed = pickMime();
        try {
          recorder = mimeUsed ? new MediaRecorder(stream, { mimeType: mimeUsed }) : new MediaRecorder(stream);
        } catch (e) { abortRecording(S.unsupported); return; }
        recorder.ondataavailable = function (ev) { if (ev.data && ev.data.size) chunks.push(ev.data); };
        recorder.onerror = function () { abortRecording(S.unsupported); };
        if (AC) {
          try {
            actx = new AC(); var src = actx.createMediaStreamSource(stream);
            analyser = actx.createAnalyser(); analyser.fftSize = 256; src.connect(analyser);
            abuf = new Uint8Array(analyser.fftSize);
            sampler = setInterval(function () {
              if (!analyser) return;
              analyser.getByteTimeDomainData(abuf);
              var pk = 0; for (var i = 0; i < abuf.length; i++) { var v = Math.abs(abuf[i] - 128); if (v > pk) pk = v; }
              peaks.push(pk / 128);
            }, 100);
          } catch (e) { analyser = null; }
        }
        recorder.start(1000);
        startedAt = Date.now(); g.started = true;
        vibrate(30);
        showHolding();
        timer = setInterval(tick, 200);
        if (g.released) lockRecording();
      })
      .catch(function (err) {
        var n = err && err.name;
        var msg = (n === 'NotFoundError' || n === 'OverconstrainedError') ? S.mic_missing
                : (n === 'NotAllowedError' || n === 'SecurityError') ? S.mic_denied : S.unsupported;
        resetComposer(); status(msg, 'err');
      });
  }
  function tick() {
    var sec = (Date.now() - startedAt) / 1000;
    var t = compEl.querySelector('.vm-rec-time'); if (t) t.textContent = fmt(sec);
    if (sec >= MAX_SEC) { status(S.max_reached, 'ok'); previewRecording(); }
  }
  function showHolding() {
    compEl.className = 'vm-composer holding';
    slideEl = el('div', 'vm-slide', '‹ ' + S.slide_cancel);
    setBar([el('span', 'vm-rec-dot'), el('span', 'vm-rec-time', '00:00'), slideEl]);
  }
  function lockRecording() {
    if (mode !== 'holding') return;
    mode = 'locked'; vibrate(20);
    compEl.className = 'vm-composer locked';
    var spacer = el('div'); spacer.style.flex = '1';
    setBar([
      roundBtn('danger', 'trash', S.delete, cancelRecording),
      el('span', 'vm-rec-dot'), el('span', 'vm-rec-time', fmt((Date.now() - startedAt) / 1000)), spacer,
      roundBtn('stop', 'stop', S.stop, previewRecording),
      roundBtn('send', 'send', S.send, sendRecording)
    ]);
  }

  var stopping = false;
  function stopRecorder(cb) {
    if (stopping) return;
    stopping = true;
    clearInterval(timer); clearInterval(sampler);
    var dur = Math.max(0, Math.round((Date.now() - startedAt) / 1000));
    var rec = recorder, done = false;
    function finalize() {
      if (done) return; done = true;
      var type = (rec && rec.mimeType) || mimeUsed || 'audio/webm';
      var out = chunks.length ? new Blob(chunks, { type: type }) : null;
      chunks = [];
      var wave = buildWave(peaks); peaks = [];
      releaseMedia(); recorder = null; stopping = false;
      cb(out, dur, wave);
    }
    if (!rec || rec.state === 'inactive') { finalize(); return; }
    rec.onstop = finalize;
    try { rec.stop(); } catch (e) { finalize(); }
  }
  function abortRecording(msg) {
    stopRecorder(function () { resetComposer(); if (msg) status(msg, 'err'); });
  }
  function cancelRecording() {
    stopRecorder(function () { resetComposer(); });
  }
  function previewRecording() {
    if (mode !== 'locked' && mode !== 'holding') return;
    stopRecorder(function (b, d, w) {
      if (!b || d < 1) { resetComposer(); status(S.too_short, 'err'); return; }
      showPreview(b, d, w);
    });
  }
  function sendRecording() {
    if (mode !== 'locked' && mode !== 'holding') return;
    stopRecorder(function (b, d, w) {
      if (!b || d < 1) { resetComposer(); status(S.too_short, 'err'); return; }
      upload(b, d, w);
    });
  }

  function showPreview(b, d, w) {
    cleanupPreview();
    pBlob = b; pDur = d; pWave = w; pUrl = URL.createObjectURL(b);
    mode = 'preview'; compEl.className = 'vm-composer preview';
    previewPlayer = createPlayer({ id: 0, url: pUrl, duration: d, wave: w, unread: false }, {});
    setBar([
      roundBtn('danger', 'trash', S.delete, resetComposer),
      previewPlayer.node,
      roundBtn('send', 'send', S.send, function () { upload(pBlob, pDur, pWave); })
    ]);
  }

  function usePickedFile(file) {
    if (file.size > MAX_BYTES) { status(S.too_large, 'err'); return; }
    var url = URL.createObjectURL(file), probe = new Audio(), done = false;
    function go() {
      if (done) return; done = true; URL.revokeObjectURL(url);
      var d = isFinite(probe.duration) && probe.duration > 0 ? probe.duration : 1;
      showPreview(file, Math.min(MAX_SEC, Math.max(1, Math.round(d))), '');
    }
    probe.preload = 'metadata';
    probe.addEventListener('loadedmetadata', go); probe.addEventListener('error', go);
    setTimeout(go, 1500);
    probe.src = url;
  }

  function upload(b, d, w) {
    if (!b) return;
    if (b.size > MAX_BYTES) { showPreview(b, d, w); status(S.too_large, 'err'); return; }
    if (previewPlayer) previewPlayer.stop();
    mode = 'busy'; compEl.className = 'vm-composer busy';
    setBar([el('div', 'vm-hint-bar', S.sending)]);

    var fd = new FormData();
    fd.append('action', 'send'); fd.append('csrf_token', CSRF);
    fd.append('duration', String(d)); fd.append('waveform', w || '');
    if (ROLE === 'chairman') fd.append('receiver_id', currentMember);
    fd.append('audio', b, 'voice.' + extFor(b.type));          // the name is ignored by the server

    fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'server' }; }); })
      .then(function (res) {
        if (res.ok) { resetComposer(); appendMessage(res.message); status(S.sent, 'ok'); }
        else { showPreview(b, d, w); status(errText(res.error), 'err'); }     // keep the recording so the user can retry
      })
      .catch(function () { showPreview(b, d, w); status(S.upload_failed, 'err'); });
  }

  /* ---------------- chairman: member list ---------------- */
  var members = [];
  function initial(name) { return (name || '?').trim().charAt(0).toUpperCase(); }

  function renderMembers() {
    if (!listItems) return;
    var q = (searchEl && searchEl.value || '').trim().toLowerCase();
    listItems.textContent = '';
    var shown = members.filter(function (m) { return !q || m.name.toLowerCase().indexOf(q) > -1; });
    if (!shown.length) { listItems.appendChild(el('div', 'vm-empty', S.no_members)); return; }
    shown.forEach(function (m) {
      var row = el('button', 'vm-row-item'); row.type = 'button';
      row.appendChild(el('div', 'vm-avatar', initial(m.name)));
      var mid = el('div', 'vm-row-mid');
      mid.appendChild(el('div', 'vm-row-name', m.name));
      mid.appendChild(el('div', 'vm-row-sub', m.has_chat ? '🎙' : S.no_messages));
      row.appendChild(mid);
      var end = el('div', 'vm-row-end');
      if (m.last) end.appendChild(el('span', null, m.last));
      if (m.unread > 0) end.appendChild(el('span', 'vm-badge', String(m.unread)));
      row.appendChild(end);
      row.addEventListener('click', function () { openChat(m.id, m.name); });
      listItems.appendChild(row);
    });
  }
  function loadMembers() {
    return fetch(API + '?action=convos', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d.ok) { members = d.members; renderMembers(); } })
      .catch(function () {});
  }
  function openChat(id, name) {
    currentMember = id;
    listEl.hidden = true; chatEl.hidden = false;
    headName.textContent = name; headAv.textContent = initial(name);
    resetComposer();
    loadThread(false);
  }
  function closeChat() {
    if (mode === 'holding' || mode === 'locked') { cancelRecording(); } else { cleanupPreview(); }
    if (activeAudio) activeAudio.pause();
    currentMember = null; mode = 'idle';
    chatEl.hidden = true; listEl.hidden = false;
    loadMembers();
  }

  /* ---------------- init ---------------- */
  buildComposer();
  resetComposer();

  if (ROLE === 'chairman') {
    setIcon(backBtn, 'back');
    backBtn.addEventListener('click', closeChat);
    if (searchEl) searchEl.addEventListener('input', renderMembers);
    loadMembers();
  } else {
    headName.textContent = S.chairman; headAv.textContent = initial(S.chairman);
    loadThread(false);
  }

  // light polling: only while visible and idle
  function refresh() {
    if (document.hidden || mode !== 'idle') return;
    if (ROLE === 'chairman' && chatEl.hidden) loadMembers(); else loadThread(true);
  }
  setInterval(refresh, 20000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(); });
  window.addEventListener('pagehide', function () { releaseMedia(); cleanupPreview(); });
})();