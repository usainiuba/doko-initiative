/*
=====================================================================
 DOKO INA MAFITA - Membership card generator (no build, no libraries)
 The card is drawn on a <canvas>. The preview and the downloaded PNG
 are the SAME drawing, so they always match.
 Everything runs in the member's own browser. Nothing is uploaded.
=====================================================================
*/
(function (root) {
  'use strict';

  var D = root.CARD_DATA;
  var C = D.brand.colors;

  var W = 800;            // logical card size (ratio 1.587 : 1)
  var H = 504;
  var SCALE = 2;          // PNG is 1600 x 1008
  var SERIF = 'Georgia, "Times New Roman", Times, serif';
  var SANS = 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';

  /* ---------------------------------------------------------------
     Pure helpers (also used by the tests)
  --------------------------------------------------------------- */
  function tidy(v) { return String(v || '').replace(/\s+/g, ' ').trim(); }

  function slugify(name) {
    return String(name || '')
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^A-Za-z0-9]+/g, '-').replace(/^-+|-+$/g, '')
      .slice(0, 50).replace(/-+$/g, '');
  }
  function buildFilename(name) {
    var s = slugify(name);
    return s ? 'Doko-Ina-Mafita-' + s + '.png' : 'Doko-Ina-Mafita-Membership-Card.png';
  }

  var NAME_RE = /^[\p{L}\p{M}][\p{L}\p{M} .'\u2019-]*$/u;
  var PLACE_RE = /^[\p{L}\p{N}\p{M} .,'\u2019\/&()-]+$/u;

  function findPosition(id) {
    for (var i = 0; i < D.positions.length; i++) if (D.positions[i].id === id) return D.positions[i];
    return null;
  }

  function validate(f, hasPhoto) {
    var e = {};
    var name = tidy(f.fullName);
    if (!name) e.fullName = 'Please enter your full name.';
    else if (name.length < 2) e.fullName = 'Name is too short.';
    else if (name.length > 60) e.fullName = 'Name must be 60 characters or fewer.';
    else if (!NAME_RE.test(name)) e.fullName = 'Use letters, spaces, full stops, apostrophes or hyphens only.';

    if (!f.lga) e.lga = 'Please select your Local Government Area.';
    else if (D.lgas.indexOf(f.lga) === -1) e.lga = 'Please select an LGA from the list.';

    var ward = tidy(f.ward);
    if (!ward) e.ward = 'Please enter your Ward.';
    else if (ward.length < 2 || ward.length > 60 || !PLACE_RE.test(ward)) e.ward = 'Please enter a valid Ward name.';

    var pos = findPosition(f.positionId);
    if (!pos) e.positionId = 'Please select your position.';
    else if (pos.custom) {
      var cp = tidy(f.customPosition);
      if (!cp) e.customPosition = 'Please type your position.';
      else if (cp.length < 2 || cp.length > 50) e.customPosition = 'Position must be 2 to 50 characters.';
    }

    if (f.mottoId === 'custom') {
      var cf = tidy(f.customFooter);
      if (cf.length < 2 || cf.length > 80) e.customFooter = 'Footer message must be 2 to 80 characters.';
    }

    if (D.features.requirePhoto && !hasPhoto) e.photo = 'Please choose your photograph.';
    return e;
  }

  function getCardData(f) {
    var pos = findPosition(f.positionId);
    var position = pos ? (pos.custom ? tidy(f.customPosition) : pos.label) : '';
    var motto = '';
    if (f.mottoId === 'custom') motto = tidy(f.customFooter);
    else for (var i = 0; i < D.mottos.length; i++) if (D.mottos[i].id === f.mottoId) motto = D.mottos[i].text;
    return { name: tidy(f.fullName), position: position, state: D.state, lga: f.lga || '', ward: tidy(f.ward), motto: motto };
  }

  function suggestMottoId(positionId) {
    var p = findPosition(positionId);
    return p && !p.official ? 'member' : 'official';
  }

  // Which part of the source picture fills the frame (zoom 1-3, focus 0-100 %)
  function cropRect(sw, sh, crop, outW, outH) {
    var aspect = outW / outH, cw, ch;
    if (sw / sh > aspect) { ch = sh; cw = sh * aspect; } else { cw = sw; ch = sw / aspect; }
    var z = Math.min(3, Math.max(1, crop.zoom || 1));
    cw /= z; ch /= z;
    var fx = Math.min(100, Math.max(0, crop.focusX == null ? 50 : crop.focusX)) / 100;
    var fy = Math.min(100, Math.max(0, crop.focusY == null ? 30 : crop.focusY)) / 100;
    return { sx: (sw - cw) * fx, sy: (sh - ch) * fy, sw: cw, sh: ch };
  }

  // Splits text into at most maxLines lines that fit maxWidth (adds "..." if it still does not fit)
  function wrapText(ctx, text, maxWidth, maxLines) {
    var words = text.split(' '), lines = [], line = '', i, w;
    function pushBroken(word) {           // a single very long word is cut by letters
      var part = '';
      for (var k = 0; k < word.length; k++) {
        if (ctx.measureText(part + word[k]).width > maxWidth && part) { lines.push(part); part = word[k]; } else part += word[k];
      }
      return part;
    }
    for (i = 0; i < words.length; i++) {
      w = words[i];
      var test = line ? line + ' ' + w : w;
      if (ctx.measureText(test).width <= maxWidth) { line = test; continue; }
      if (line) { lines.push(line); line = ''; }
      if (ctx.measureText(w).width > maxWidth) line = pushBroken(w); else line = w;
    }
    if (line) lines.push(line);
    if (lines.length > maxLines) {
      lines = lines.slice(0, maxLines);
      var last = lines[maxLines - 1];
      while (last.length > 1 && ctx.measureText(last + '\u2026').width > maxWidth) last = last.slice(0, -1);
      lines[maxLines - 1] = last.replace(/\s+$/, '') + '\u2026';
    }
    return lines;
  }

  // Picks the biggest font size (from the list) at which the text fits in maxLines
  function fitText(ctx, text, maxWidth, maxLines, sizes, fontFn) {
    for (var i = 0; i < sizes.length; i++) {
      ctx.font = fontFn(sizes[i]);
      var lines = wrapText(ctx, text, maxWidth, 99);
      if (lines.length <= maxLines) return { size: sizes[i], lines: lines };
    }
    var s = sizes[sizes.length - 1];
    ctx.font = fontFn(s);
    return { size: s, lines: wrapText(ctx, text, maxWidth, maxLines) };
  }

  /* ---------------------------------------------------------------
     Canvas drawing
  --------------------------------------------------------------- */
  function rr(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
  }

  // text with letter spacing (done by hand so it works in every browser)
  function drawSpaced(ctx, text, x, y, spacing, align) {
    var i, total = 0, widths = [];
    for (i = 0; i < text.length; i++) { widths[i] = ctx.measureText(text[i]).width; total += widths[i]; }
    total += spacing * (text.length - 1);
    var cx = align === 'center' ? x - total / 2 : align === 'right' ? x - total : x;
    ctx.textAlign = 'left';
    for (i = 0; i < text.length; i++) { ctx.fillText(text[i], cx, y); cx += widths[i] + spacing; }
    return total;
  }
  function measureSpaced(ctx, text, spacing) {
    var t = 0;
    for (var i = 0; i < text.length; i++) t += ctx.measureText(text[i]).width;
    return t + spacing * (text.length - 1);
  }

  function drawPattern(ctx) {
    ctx.save();
    ctx.strokeStyle = 'rgba(242,210,122,0.10)';
    ctx.lineWidth = 1.2;
    for (var y = 0; y < H + 72; y += 72) {
      for (var x = 0; x < W + 72; x += 72) {
        ctx.strokeRect(x + 18, y + 18, 36, 36);
        ctx.save();
        ctx.translate(x + 36, y + 36);
        ctx.rotate(Math.PI / 4);
        ctx.strokeRect(-18, -18, 36, 36);
        ctx.restore();
      }
    }
    ctx.restore();
  }

  function drawLogo(ctx, x, y, size) {
    ctx.save();
    ctx.translate(x, y);
    var s = size / 64;
    ctx.scale(s, s);
    ctx.beginPath(); ctx.arc(32, 32, 30, 0, Math.PI * 2);
    ctx.fillStyle = C.deep; ctx.fill();
    ctx.lineWidth = 3; ctx.strokeStyle = C.gold; ctx.stroke();
    ctx.fillStyle = C.gold;
    ctx.fillRect(26.5, 11, 11, 11);
    ctx.save(); ctx.translate(32, 16.5); ctx.rotate(Math.PI / 4); ctx.fillRect(-5.5, -5.5, 11, 11); ctx.restore();
    ctx.beginPath(); ctx.arc(32, 16.5, 2.2, 0, Math.PI * 2); ctx.fillStyle = C.deep; ctx.fill();
    ctx.fillStyle = '#FCFAF2';
    ctx.fill(new Path2D('M11 31 L32 37 L53 31 L53 47 L32 53 L11 47 Z'));
    ctx.strokeStyle = C.gold; ctx.lineWidth = 2;
    ctx.stroke(new Path2D('M32 37 L32 53'));
    ctx.strokeStyle = C.secondary; ctx.lineWidth = 1.6; ctx.lineCap = 'round';
    ctx.stroke(new Path2D('M16 36 L28 39.4 M16 41 L28 44.4 M36 39.4 L48 36 M36 44.4 L48 41'));
    ctx.restore();
  }

  function drawPhoto(ctx, photo, crop) {
    var x = 44, y = 112, w = 220, h = 270;
    var ix = x + 5, iy = y + 5, iw = w - 10, ih = h - 10;
    ctx.save();
    rr(ctx, x, y, w, h, 20); ctx.clip();
    ctx.fillStyle = C.deep; ctx.fillRect(x, y, w, h);
    if (photo) {
      var r = cropRect(photo.width, photo.height, crop, iw, ih);
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = 'high';
      ctx.drawImage(photo, r.sx, r.sy, r.sw, r.sh, ix, iy, iw, ih);
    } else {                                   // placeholder silhouette
      ctx.fillStyle = C.secondary;
      ctx.beginPath(); ctx.arc(ix + iw / 2, iy + ih * 0.38, iw * 0.2, 0, Math.PI * 2); ctx.fill();
      ctx.beginPath();
      ctx.moveTo(ix + iw * 0.12, iy + ih);
      ctx.bezierCurveTo(ix + iw * 0.12, iy + ih * 0.72, ix + iw * 0.3, iy + ih * 0.62, ix + iw / 2, iy + ih * 0.62);
      ctx.bezierCurveTo(ix + iw * 0.7, iy + ih * 0.62, ix + iw * 0.88, iy + ih * 0.72, ix + iw * 0.88, iy + ih);
      ctx.closePath(); ctx.fill();
    }
    ctx.restore();
    ctx.save();
    ctx.strokeStyle = C.gold; ctx.lineWidth = 5;
    rr(ctx, x + 2.5, y + 2.5, w - 5, h - 5, 17.5); ctx.stroke();
    ctx.restore();
  }

  function labelFont() { return '700 12px ' + SANS; }

  // measures one text block (label + value lines) without drawing it
  function layoutBlock(ctx, b, width) {
    var has = Boolean(b.text);
    var text = has ? b.text : b.placeholder;
    var fit = fitText(ctx, text, width, b.lines, b.sizes, function (s) { return b.weight + ' ' + s + 'px ' + (b.serif ? SERIF : SANS); });
    var lh = Math.round(fit.size * 1.15);
    return { b: b, has: has, fit: fit, lh: lh, height: 15 + 3 + fit.lines.length * lh, width: width };
  }

  function drawBlock(ctx, L, x, y) {
    ctx.textBaseline = 'top';
    ctx.fillStyle = C.gold; ctx.font = labelFont();
    drawSpaced(ctx, L.b.label.toUpperCase(), x, y, 3, 'left');
    ctx.font = L.b.weight + ' ' + L.fit.size + 'px ' + (L.b.serif ? SERIF : SANS);
    ctx.fillStyle = L.b.color || C.white;
    ctx.globalAlpha = L.has ? 1 : 0.4;
    ctx.textAlign = 'left';
    for (var i = 0; i < L.fit.lines.length; i++) ctx.fillText(L.fit.lines[i], x, y + 18 + i * L.lh);
    ctx.globalAlpha = 1;
  }

  function drawCard(ctx, d, photo, crop) {
    ctx.save();
    ctx.setTransform(SCALE, 0, 0, SCALE, 0, 0);
    ctx.clearRect(0, 0, W, H);
    ctx.textBaseline = 'top';

    // background (rounded corners stay transparent)
    ctx.save();
    rr(ctx, 0, 0, W, H, 28); ctx.clip();
    var g = ctx.createLinearGradient(0, 0, W, H);
    g.addColorStop(0, C.deep); g.addColorStop(0.55, C.primary); g.addColorStop(1, C.secondary);
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    drawPattern(ctx);
    ctx.restore();

    // inner gold border
    ctx.save();
    ctx.globalAlpha = 0.55; ctx.strokeStyle = C.gold; ctx.lineWidth = 2;
    rr(ctx, 13, 13, W - 26, H - 26, 19); ctx.stroke();
    ctx.restore();

    // top: logo + brand
    drawLogo(ctx, 44, 28, 60);
    ctx.textBaseline = 'top';
    ctx.fillStyle = C.goldLight; ctx.font = '800 26px ' + SERIF;
    drawSpaced(ctx, 'DOKO INA MAFITA', 118, 34, 3, 'left');
    ctx.fillStyle = C.muted; ctx.font = '600 13px ' + SANS;
    drawSpaced(ctx, 'MEMBERSHIP CARD', 118, 66, 5, 'left');

    // top right: DIGITAL IDENTITY pill
    ctx.font = '700 12px ' + SANS;
    var pw = measureSpaced(ctx, 'DIGITAL IDENTITY', 3) + 28;
    ctx.strokeStyle = C.gold; ctx.lineWidth = 1.5;
    rr(ctx, W - 44 - pw, 36, pw, 28, 14); ctx.stroke();
    ctx.fillStyle = C.gold;
    drawSpaced(ctx, 'DIGITAL IDENTITY', W - 44 - pw + 14, 43, 3, 'left');

    // photo
    drawPhoto(ctx, photo, crop);

    // details (right column)
    var colX = 302, colW = 454, top = 108, colH = 300;
    var name = layoutBlock(ctx, { label: 'Full Name', text: d.name, placeholder: 'YOUR FULL NAME', lines: 2, weight: 700, serif: true, sizes: [38, 34, 30, 26, 22, 19] }, colW);
    var pos = layoutBlock(ctx, { label: 'Position', text: d.position, placeholder: 'YOUR POSITION', lines: 2, weight: 700, color: C.goldLight, sizes: [24, 22, 20, 18, 16, 14] }, colW);
    var half = (colW - 18) / 2;
    var st = layoutBlock(ctx, { label: 'State', text: d.state, placeholder: 'STATE', lines: 1, weight: 600, sizes: [21, 19, 17, 15] }, half);
    var lg = layoutBlock(ctx, { label: 'LGA', text: d.lga, placeholder: 'LOCAL GOVT', lines: 2, weight: 600, sizes: [21, 19, 17, 15] }, half);
    var ward = layoutBlock(ctx, { label: 'Ward', text: d.ward, placeholder: 'YOUR WARD', lines: 2, weight: 600, sizes: [21, 19, 17, 15] }, colW);
    var rowH = Math.max(st.height, lg.height);
    var used = name.height + pos.height + rowH + ward.height;
    var gap = Math.max(8, (colH - used) / 3);
    var y = top;
    drawBlock(ctx, name, colX, y); y += name.height + gap;
    drawBlock(ctx, pos, colX, y); y += pos.height + gap;
    drawBlock(ctx, st, colX, y); drawBlock(ctx, lg, colX + half + 18, y); y += rowH + gap;
    drawBlock(ctx, ward, colX, y);

    // bottom: line + motto
    ctx.save();
    ctx.strokeStyle = C.gold; ctx.lineWidth = 1.5;
    ctx.beginPath(); ctx.moveTo(44, 426); ctx.lineTo(W - 44, 426); ctx.stroke();
    ctx.restore();
    var motto = d.motto || 'Your footer message';
    var mf = fitText(ctx, motto, W - 88, 2, [20, 18, 16, 14], function (s) { return 'italic 700 ' + s + 'px ' + SERIF; });
    ctx.font = 'italic 700 ' + mf.size + 'px ' + SERIF;
    ctx.fillStyle = C.goldLight; ctx.globalAlpha = d.motto ? 1 : 0.4; ctx.textAlign = 'center'; ctx.textBaseline = 'top';
    var my = 435, mlh = Math.round(mf.size * 1.2);
    for (var i = 0; i < mf.lines.length; i++) ctx.fillText(mf.lines[i], W / 2, my + i * mlh);
    ctx.globalAlpha = 1;
    ctx.fillStyle = C.muted; ctx.font = '400 10.5px ' + SANS;
    drawSpaced(ctx, 'Digital Membership Card Official Verification', W / 2, my + mf.lines.length * mlh + 4, 0.8, 'center');
    ctx.restore();
  }

  /* ---------------------------------------------------------------
     Photo loading (phone rotation handled, big photos shrunk)
  --------------------------------------------------------------- */
  var ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];
  var EXT = ['jpg', 'jpeg', 'png', 'webp'];

  function checkFile(file) {
    var ext = (file.name.split('.').pop() || '').toLowerCase();
    var ok = ALLOWED.indexOf(file.type) > -1 || (file.type === '' && EXT.indexOf(ext) > -1);
    if (!ok) return 'This file type is not allowed. Please choose a JPG, PNG or WEBP photograph.';
    if (file.size === 0) return 'This file is empty.';
    if (file.size > D.limits.maxPhotoMB * 1024 * 1024) return 'This photograph is too large. Maximum size is ' + D.limits.maxPhotoMB + ' MB.';
    return '';
  }

  function viaImg(file) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(file), img = new Image();
      img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
      img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('decode')); };
      img.src = url;
    });
  }

  function loadPhoto(file) {
    var p = (typeof createImageBitmap === 'function')
      ? createImageBitmap(file, { imageOrientation: 'from-image' }).catch(function () { return viaImg(file); })
      : viaImg(file);
    return p.catch(function () { throw new Error('This file could not be read as a picture. Please choose a different photograph.'); })
      .then(function (src) {
        var w = src.width, h = src.height;
        if (!w || !h || Math.min(w, h) < D.limits.minPhotoPixels) {
          if (src.close) src.close();
          throw new Error('This photograph is too small. Please use a picture at least ' + D.limits.minPhotoPixels + 'px wide.');
        }
        var k = Math.min(1, 1600 / Math.max(w, h));
        var cv = document.createElement('canvas');
        cv.width = Math.round(w * k); cv.height = Math.round(h * k);
        var cx = cv.getContext('2d');
        cx.fillStyle = '#ffffff'; cx.fillRect(0, 0, cv.width, cv.height);
        cx.imageSmoothingQuality = 'high';
        cx.drawImage(src, 0, 0, cv.width, cv.height);
        if (src.close) src.close();
        return cv;
      });
  }

  /* ---------------------------------------------------------------
     Page wiring
  --------------------------------------------------------------- */
  function init() {
    var $ = function (id) { return document.getElementById(id); };
    var canvas = $('cardCanvas'), ctx = canvas.getContext('2d');
    var state = { photo: null, crop: { zoom: 1, focusX: 50, focusY: 30 }, mottoByUser: false, resultUrl: null, resultBlob: null, resultName: '' };
    var showAll = false, touched = {}, raf = 0;

    // fill the lists from data.js
    var lgaSel = $('lga');
    D.lgas.forEach(function (n) { var o = document.createElement('option'); o.value = n; o.textContent = n; lgaSel.appendChild(o); });
    var posSel = $('positionId');
    D.positions.forEach(function (p) { var o = document.createElement('option'); o.value = p.id; o.textContent = p.label; posSel.appendChild(o); });
    $('stateName').value = D.state;
    var mottoBox = $('mottos');
    D.mottos.concat(D.features.allowCustomFooter ? [{ id: 'custom', text: 'My own message', hint: '' }] : []).forEach(function (m, i) {
      var label = document.createElement('label'); label.className = 'radio';
      var inp = document.createElement('input'); inp.type = 'radio'; inp.name = 'motto'; inp.value = m.id; if (i === 0) inp.checked = true;
      var span = document.createElement('span');
      var b = document.createElement('b'); b.textContent = m.text; span.appendChild(b);
      if (m.hint) { var s = document.createElement('small'); s.textContent = m.hint; span.appendChild(s); }
      label.appendChild(inp); label.appendChild(span); mottoBox.appendChild(label);
    });
    $('customFooterWrap').hidden = true;

    function form() {
      var m = document.querySelector('input[name="motto"]:checked');
      return {
        fullName: $('fullName').value, lga: $('lga').value, ward: $('ward').value, positionId: $('positionId').value,
        customPosition: $('customPosition').value, mottoId: m ? m.value : 'official', customFooter: $('customFooter').value
      };
    }

    function draw() {
      raf = 0;
      drawCard(ctx, getCardData(form()), state.photo, state.crop);
    }
    function schedule() { if (!raf) raf = requestAnimationFrame(draw); }

    function showErrors() {
      var errs = validate(form(), Boolean(state.photo));
      ['fullName', 'lga', 'ward', 'positionId', 'customPosition', 'customFooter', 'photo'].forEach(function (k) {
        var el = $('err-' + k); if (!el) return;
        var msg = (showAll || touched[k]) ? (errs[k] || '') : '';
        if (k === 'photo' && state.photoError) msg = state.photoError;
        el.textContent = msg;
        var field = $(k === 'photo' ? 'photoInput' : k);
        if (field) field.setAttribute('aria-invalid', msg ? 'true' : 'false');
      });
      return errs;
    }

    function update() {
      var pos = findPosition($('positionId').value);
      $('customPositionWrap').hidden = !(pos && pos.custom);
      $('customFooterWrap').hidden = form().mottoId !== 'custom';
      showErrors();
      schedule();
    }

    // events
    ['fullName', 'ward', 'customPosition', 'customFooter'].forEach(function (id) {
      $(id).addEventListener('input', update);
      $(id).addEventListener('blur', function () { touched[id] = true; update(); });
    });
    lgaSel.addEventListener('change', function () { touched.lga = true; update(); });
    posSel.addEventListener('change', function () {
      touched.positionId = true;
      if (!state.mottoByUser) {
        var want = suggestMottoId(posSel.value);
        var r = document.querySelector('input[name="motto"][value="' + want + '"]'); if (r) r.checked = true;
      }
      update();
    });
    mottoBox.addEventListener('change', function () { state.mottoByUser = true; update(); });

    // photo
    function setPhotoUi() {
      var has = Boolean(state.photo);
      $('photoPanel').hidden = !has;
      $('photoPick').hidden = has;
      if (has) {
        $('zoom').value = state.crop.zoom; $('moveX').value = state.crop.focusX; $('moveY').value = state.crop.focusY;
      }
    }
    $('photoInput').addEventListener('change', function (e) {
      var file = e.target.files && e.target.files[0];
      e.target.value = '';
      if (!file) return;
      state.photoError = '';
      var bad = checkFile(file);
      if (bad) { state.photoError = bad; update(); return; }
      $('photoBusy').hidden = false;
      loadPhoto(file).then(function (cv) {
        state.photo = cv; state.crop = { zoom: 1, focusX: 50, focusY: 30 };
        $('photoName').textContent = file.name;
        clearResult(); setPhotoUi(); update();
      }).catch(function (err) {
        state.photoError = err.message || 'This photograph could not be used.'; update();
      }).then(function () { $('photoBusy').hidden = true; });
    });
    $('photoRemove').addEventListener('click', function () { state.photo = null; state.photoError = ''; clearResult(); setPhotoUi(); update(); });
    function crop() { state.crop = { zoom: Number($('zoom').value), focusX: Number($('moveX').value), focusY: Number($('moveY').value) }; schedule(); }
    ['zoom', 'moveX', 'moveY'].forEach(function (id) { $(id).addEventListener('input', crop); });

    // result / download
    function clearResult() {
      if (state.resultUrl) { URL.revokeObjectURL(state.resultUrl); state.resultUrl = null; }
      state.resultBlob = null; $('result').hidden = true; $('resultImg').removeAttribute('src');
    }
    function setStatus(msg, bad) { var s = $('status'); s.textContent = msg || ''; s.className = 'status' + (bad ? ' bad' : ''); }

    $('downloadBtn').addEventListener('click', function () {
      showAll = true;
      var errs = showErrors();
      var keys = Object.keys(errs);
      if (keys.length) {
        var el = $(keys[0] === 'photo' ? 'photoPick' : keys[0]);
        if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (el && el.focus) try { el.focus({ preventScroll: true }); } catch (e) { /* ignore */ }
        setStatus('Please fix the highlighted items first.', true);
        return;
      }
      setStatus('Creating your card\u2026');
      $('downloadBtn').disabled = true;
      draw();
      var name = buildFilename(tidy($('fullName').value));
      var done = function (blob) {
        $('downloadBtn').disabled = false;
        if (!blob) { setStatus('The card could not be created on this browser. Please try Chrome or Safari.', true); return; }
        clearResult();
        state.resultBlob = blob; state.resultName = name; state.resultUrl = URL.createObjectURL(blob);
        $('resultImg').src = state.resultUrl;
        $('againLink').href = state.resultUrl; $('againLink').setAttribute('download', name);
        $('openLink').href = state.resultUrl;
        $('result').hidden = false;
        var a = document.createElement('a'); a.href = state.resultUrl; a.download = name; a.rel = 'noopener';
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
        setStatus('Your card is ready. Check your Downloads or Gallery.');
        try {
          var f = new File([blob], name, { type: 'image/png' });
          $('shareBtn').hidden = !(navigator.canShare && navigator.share && navigator.canShare({ files: [f] }));
        } catch (e) { $('shareBtn').hidden = true; }
      };
      if (canvas.toBlob) canvas.toBlob(done, 'image/png'); else done(null);
    });

    $('shareBtn').addEventListener('click', function () {
      if (!state.resultBlob) return;
      var f = new File([state.resultBlob], state.resultName, { type: 'image/png' });
      navigator.share({ files: [f], title: 'Doko Ina Mafita Membership Card' }).catch(function () { /* cancelled */ });
    });

    $('resetBtn').addEventListener('click', function () {
      if (!window.confirm('Clear the form and remove your photograph?')) return;
      ['fullName', 'ward', 'customPosition', 'customFooter'].forEach(function (id) { $(id).value = ''; });
      lgaSel.value = ''; posSel.value = '';
      var first = document.querySelector('input[name="motto"]'); if (first) first.checked = true;
      state.photo = null; state.photoError = ''; state.mottoByUser = false; showAll = false; touched = {};
      clearResult(); setStatus(''); setPhotoUi(); update();
    });

    window.addEventListener('pagehide', function () { state.photo = null; clearResult(); });

    setPhotoUi(); update();
    draw();
  }

  var api = { tidy: tidy, slugify: slugify, buildFilename: buildFilename, validate: validate, getCardData: getCardData,
    suggestMottoId: suggestMottoId, cropRect: cropRect, wrapText: wrapText, fitText: fitText, drawCard: drawCard, checkFile: checkFile };

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = api;
  } else if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
  }
})(typeof window !== 'undefined' ? window : globalThis);
