/*
 * Hooshyar WooCommerce Elements — editor doctor.
 *
 * Printed in the <head> of the Elementor editor. It watches the editor's background requests and, only
 * when the editor is still on its loading screen after a while, shows a report that names the response
 * that broke it. It stays silent when the editor opens normally and leaves requests and responses
 * alone, with one exception: when a broken response turns out to be an old copy kept by a cache (the
 * same address with a fresh query argument answers correctly), the editor is reloaded once and its
 * REST GET requests then carry that extra argument so the cache is bypassed.
 */
(function () {
  'use strict';
  if (window.__hywDoctor) return;
  window.__hywDoctor = true;

  var cfg = window.HYWDoctorConfig || {};
  var origin = location.origin;
  var bad = [], jsErrors = [], pending = {}, seq = 0, started = Date.now(), box = null, closed = false;
  var MAX = 12;
  var BUST_KEY = 'hywDoctorBypassCache', RELOAD_KEY = 'hywDoctorReloaded';
  var bust = false, staleFound = false;
  // Remembered for a week, so the editor keeps opening until the cache has been purged.
  try { bust = Date.now() - (parseInt(window.localStorage.getItem(BUST_KEY), 10) || 0) < 7 * 24 * 3600 * 1000; } catch (e) {}

  function noop() {}
  function abs(u) { try { return new URL(String(u), location.href).href; } catch (e) { return String(u); } }
  function short(u) { return String(u).replace(origin, '').slice(0, 220); }
  function watched(u) { return u.indexOf(origin) === 0 && /admin-ajax\.php|\/wp-json\/|[?&]rest_route=/.test(u); }
  function isRest(u) { return /\/wp-json\/|[?&]rest_route=/.test(u); }
  function clean(text) { return String(text).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 700); }
  function isGetRest(method, url) { return method === 'GET' && url.indexOf(origin) === 0 && isRest(url); }
  function fresh(url) {
    var u = String(url).replace(/([?&])_hywnc=\d+(&|$)/, function (m, lead, tail) { return tail ? lead : ''; });
    return u + (u.indexOf('?') === -1 ? '?' : '&') + '_hywnc=' + Date.now();
  }
  function nonce() { return (window.elementorWebCliConfig || {}).nonce || (window.wpApiSettings || {}).nonce || ''; }

  // Is the broken answer an old copy kept by a cache? Ask again with an address no cache has seen.
  function recheck(url, entry) {
    try {
      if (typeof nativeFetch !== 'function') return;
      nativeFetch.call(window, fresh(url), { credentials: 'same-origin', cache: 'no-store', headers: { 'X-WP-Nonce': nonce() } }).then(function (res) {
        return res.text().then(function (t) {
          var ok = res.status === 200 && String(t).trim() !== '' && looksLikeJson(t);
          entry.recheck = ok ? 'fresh request is valid JSON => a CACHE is serving an old broken copy' : 'fresh request is broken too [' + res.status + '] => produced live by PHP';
          if (ok) { staleFound = true; try { window.localStorage.setItem(BUST_KEY, String(Date.now())); } catch (e) {} }
          refresh();
        });
      }).catch(noop);
    } catch (e) {}
  }

  function looksLikeJson(text) {
    var t = String(text).replace(/^\uFEFF/, '').trim();
    if (t === '') return true;
    var a = t.charAt(0), z = t.charAt(t.length - 1);
    if ((a === '{' && z === '}') || (a === '[' && z === ']')) return true;
    try { JSON.parse(t); return true; } catch (e) { return false; }
  }

  function actionOf(body) {
    try {
      if (!body) return '';
      if (typeof body === 'string') { var m = /(?:^|&)action=([^&]+)/.exec(body); return m ? decodeURIComponent(m[1]) : ''; }
      if (typeof FormData !== 'undefined' && body instanceof FormData) return String(body.get('action') || '');
      if (typeof URLSearchParams !== 'undefined' && body instanceof URLSearchParams) return String(body.get('action') || '');
    } catch (e) {}
    return '';
  }

  function inspect(method, url, action, status, text, ctype) {
    try {
      var kind = '';
      if (status >= 400) kind = 'HTTP ' + status;
      else if ((isRest(url) || action === 'elementor_ajax') && !/css|javascript/i.test(ctype || '') && !looksLikeJson(text)) kind = status + ' not JSON';
      if (!kind || bad.length >= MAX) return;
      var entry = { kind: kind, status: status, line: method + ' ' + short(url) + (action ? ' (action=' + action + ')' : ''), text: clean(text) };
      bad.push(entry);
      if (/ not JSON$/.test(kind) && isGetRest(method, url)) recheck(url, entry);
      refresh();
    } catch (e) {}
  }

  // ---- fetch ----
  var nativeFetch = window.fetch;
  if (typeof nativeFetch === 'function') {
    window.fetch = function (input, init) {
      var args = arguments;
      try {
        if (bust && (typeof input === 'string' || (typeof URL !== 'undefined' && input instanceof URL))) {
          var plain = abs(input);
          if (isGetRest(String((init && init.method) || 'GET').toUpperCase(), plain)) { args = Array.prototype.slice.call(arguments); args[0] = fresh(plain); }
        }
      } catch (e) { args = arguments; }
      var promise = nativeFetch.apply(this, args);
      try {
        var url = abs(typeof input === 'string' ? input : (input && input.url) || input);
        if (watched(url)) {
          var id = ++seq, method = String((init && init.method) || (input && input.method) || 'GET').toUpperCase();
          var signal = (init && init.signal) || (input && input.signal) || null;
          pending[id] = method + ' ' + short(url);
          promise.then(function (res) {
            delete pending[id];
            try { res.clone().text().then(function (t) { inspect(method, url, '', res.status, t, res.headers.get('content-type')); }, noop); } catch (e) {}
          }, function (err) {
            delete pending[id];
            if ((err && err.name === 'AbortError') || (signal && signal.aborted)) return; // cancelled by the editor itself
            if (bad.length < MAX) { bad.push({ kind: 'no response', status: 0, line: method + ' ' + short(url), text: clean(err && err.message || err) }); refresh(); }
          });
        }
      } catch (e) {}
      return promise;
    };
  }

  // ---- XMLHttpRequest (jQuery.ajax) ----
  var XHR = window.XMLHttpRequest;
  if (XHR && XHR.prototype) {
    var open = XHR.prototype.open, send = XHR.prototype.send;
    XHR.prototype.open = function (method, url) {
      var args = arguments;
      try {
        this.__hywInfo = { method: String(method || 'GET').toUpperCase(), url: abs(url) };
        if (bust && isGetRest(this.__hywInfo.method, this.__hywInfo.url)) { args = Array.prototype.slice.call(arguments); args[1] = fresh(this.__hywInfo.url); }
      } catch (e) { args = arguments; }
      return open.apply(this, args);
    };
    XHR.prototype.send = function (body) {
      try {
        var xhr = this, info = xhr.__hywInfo;
        if (info && watched(info.url)) {
          var id = ++seq, action = actionOf(body), ended = '';
          var line = info.method + ' ' + short(info.url) + (action ? ' (action=' + action + ')' : '');
          pending[id] = line;
          ['abort', 'error', 'timeout'].forEach(function (type) { xhr.addEventListener(type, function () { ended = type; }); });
          xhr.addEventListener('loadend', function () {
            delete pending[id];
            if (ended === 'abort') return; // cancelled by the editor itself
            try {
              if (ended || xhr.status === 0) {
                if (ended && bad.length < MAX) { bad.push({ kind: ended === 'timeout' ? 'timeout' : 'no response', status: 0, line: line, text: '' }); refresh(); }
                return;
              }
              var text = (xhr.responseType === '' || xhr.responseType === 'text') ? xhr.responseText : '';
              inspect(info.method, info.url, action, xhr.status, text, xhr.getResponseHeader('content-type'));
            } catch (e) {}
          });
        }
      } catch (e) {}
      return send.apply(this, arguments);
    };
  }

  // ---- script errors and files that failed to load ----
  window.addEventListener('error', function (e) {
    try {
      if (jsErrors.length >= MAX) return;
      var t = e.target;
      if (t && t !== window && (t.src || t.href)) {
        if (/^(SCRIPT|LINK)$/.test(t.tagName || '')) jsErrors.push('failed to load: ' + short(t.src || t.href));
      } else if (e.message) {
        jsErrors.push(String(e.message).slice(0, 300) + ' @ ' + short(e.filename || '') + ':' + (e.lineno || 0));
      }
      refresh();
    } catch (x) {}
  }, true);
  window.addEventListener('unhandledrejection', function (e) {
    try {
      if (jsErrors.length >= MAX) return;
      var r = e.reason, text = r && (r.message || r.statusText) ? String(r.message || r.statusText) : (function () { try { return JSON.stringify(r); } catch (x) { return String(r); } })();
      jsErrors.push('promise: ' + String(text).slice(0, 300));
      refresh();
    } catch (x) {}
  });

  // ---- state ----
  function visible(id) {
    var el = document.getElementById(id);
    if (!el) return false;
    var cs = getComputedStyle(el);
    return cs.display !== 'none' && cs.visibility !== 'hidden' && parseFloat(cs.opacity || '1') > 0.05;
  }
  function stuck() { return visible('elementor-loading') || visible('elementor-preview-loading'); }

  function verdict() {
    var all = bad.map(function (b) { return b.kind + ' ' + b.text; }).join(' | ');
    if (staleFound) return 'یک کش (افزونه کش، کش هاست یا CDN) نسخه قدیمی و خراب یکی از پاسخ‌ها را نگه داشته است؛ خود سایت الان پاسخ درست می‌دهد. صفحه تا چند ثانیه دیگر دوباره بارگذاری می‌شود و این بار ویرایشگر کش را دور می‌زند. برای رفع دائمی، همه کش‌های سایت را خالی کنید.';
    if (/Allowed memory size|Out of memory/i.test(all)) return 'حافظه PHP سرور برای باز شدن ویرایشگر کافی نیست. از پشتیبانی هاست بخواهید memory_limit را دست‌کم 256M کند.';
    if (bad.some(function (b) { return / not JSON$/.test(b.kind); })) return 'پاسخ سرور به یکی از درخواست‌های ویرایشگر JSON نیست. ابتدای متن پاسخ در گزارش زیر آمده و معمولاً نام افزونه یا قالب مقصر در همان متن هست.';
    if (bad.some(function (b) { return b.status === 401 || b.status === 403; })) return 'سرور یا یک افزونه امنیتی/فایروال یکی از درخواست‌های ویرایشگر را رد کرده است (خطای 401/403).';
    if (bad.some(function (b) { return b.status >= 500; })) return 'یکی از درخواست‌های ویرایشگر با خطای سرور (500) تمام شده است. جزئیات در فایل wp-content/debug.log ثبت می‌شود.';
    if (bad.some(function (b) { return b.kind === 'no response'; })) return 'یکی از درخواست‌های ویرایشگر اصلاً به سرور نرسیده یا پاسخی نگرفته است (قطعی شبکه، فایروال یا افزونه مسدودکننده مرورگر).';
    if (bad.length) return 'سرور به بعضی درخواست‌های ویرایشگر در زمان مجاز پاسخ نداده است (سرور کند است یا زیر بار است).';
    if (jsErrors.length) return 'هیچ پاسخ خرابی از سرور دیده نشد، ولی اسکریپت‌های صفحه خطا داده‌اند.';
    return 'هیچ پاسخ خراب یا خطای اسکریپتی دیده نشد؛ شاید سرور هنوز در حال پاسخ دادن است.';
  }

  function report() {
    var lines = [], keys = Object.keys(pending), i;
    bad.sort(function (x, y) { return (x.kind === 'timeout') - (y.kind === 'timeout'); }); // the telling ones first
    lines.push('HYW Elements ' + (cfg.plugin || '?') + ' | WP ' + (cfg.wp || '?') + ' | Elementor ' + (cfg.elementor || '?') + (cfg.pro ? ' + Pro ' + cfg.pro : '') + ' | WooCommerce ' + (cfg.wc || '?') + ' | PHP ' + (cfg.php || '?'));
    lines.push('memory_limit ' + (cfg.memory || '?') + ' (WP ' + (cfg.wpMemory || '?') + ' / max ' + (cfg.wpMaxMemory || '?') + ') | display_errors ' + (cfg.display || '0') + ' | theme ' + (cfg.theme || '?'));
    if (bust) lines.push('cache bypass: ON (REST GET requests carry _hywnc)');
    lines.push('after ' + Math.round((Date.now() - started) / 1000) + 's: editor loading ' + (visible('elementor-loading') ? 'VISIBLE' : 'hidden') + ', preview loading ' + (visible('elementor-preview-loading') ? 'VISIBLE' : 'hidden'));
    lines.push('');
    lines.push('BAD RESPONSES: ' + bad.length);
    for (i = 0; i < bad.length; i++) {
      lines.push((i + 1) + ') [' + bad[i].kind + '] ' + bad[i].line);
      if (bad[i].text) lines.push('   ' + bad[i].text);
      if (bad[i].recheck) lines.push('   RECHECK: ' + bad[i].recheck);
    }
    lines.push('');
    lines.push('SCRIPT ERRORS: ' + jsErrors.length);
    for (i = 0; i < jsErrors.length; i++) lines.push((i + 1) + ') ' + jsErrors[i]);
    lines.push('');
    lines.push('STILL WAITING: ' + keys.length);
    for (i = 0; i < keys.length && i < MAX; i++) lines.push('- ' + pending[keys[i]]);
    return lines.join('\n');
  }

  // ---- panel ----
  function el(tag, css, text) { var n = document.createElement(tag); if (css) n.style.cssText = css; if (text) n.textContent = text; return n; }

  function show() {
    if (box || closed || !document.body) return;
    box = el('div', 'position:fixed;z-index:2147483647;left:50%;bottom:24px;transform:translateX(-50%);width:min(720px,calc(100vw - 32px));background:#fff;color:#1f2328;border:1px solid #d0d7de;border-top:4px solid #d1242f;border-radius:10px;box-shadow:0 16px 48px rgba(0,0,0,.35);padding:16px 18px;direction:rtl;text-align:right;font:14px/1.9 Tahoma,Vazirmatn,system-ui,sans-serif;');
    box.id = 'hyw-editor-doctor';
    box.appendChild(el('div', 'font-weight:700;font-size:15px;margin-bottom:4px;', 'ویرایشگر المنتور هنوز باز نشده است — گزارش عیب‌یابی «هوشیار»'));
    box.appendChild(el('div', 'margin-bottom:8px;')).className = 'hyw-doctor-verdict';
    var area = el('textarea', 'display:block;width:100%;height:190px;box-sizing:border-box;direction:ltr;text-align:left;font:12px/1.6 Consolas,Menlo,monospace;color:#1f2328;background:#f6f8fa;border:1px solid #d0d7de;border-radius:6px;padding:8px;resize:vertical;white-space:pre;');
    area.readOnly = true;
    box.appendChild(area);
    var row = el('div', 'margin-top:10px;display:flex;gap:8px;align-items:center;');
    var btn = 'cursor:pointer;border-radius:6px;padding:6px 16px;font:inherit;';
    var copy = el('button', btn + 'background:#1f6feb;color:#fff;border:1px solid #1f6feb;', 'کپی گزارش');
    var close = el('button', btn + 'background:#fff;color:#1f2328;border:1px solid #d0d7de;', 'بستن');
    copy.type = close.type = 'button';
    copy.addEventListener('click', function () {
      area.focus(); area.select();
      var done = function () { copy.textContent = 'کپی شد'; setTimeout(function () { copy.textContent = 'کپی گزارش'; }, 1800); };
      try { if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(area.value).then(done, function () { document.execCommand('copy'); done(); }); return; } } catch (e) {}
      try { document.execCommand('copy'); done(); } catch (e) {}
    });
    close.addEventListener('click', function () { closed = true; hide(); });
    row.appendChild(copy); row.appendChild(close);
    row.appendChild(el('span', 'font-size:12px;color:#57606a;', 'این گزارش را برای پشتیبانی بفرستید.'));
    box.appendChild(row);
    document.body.appendChild(box);
    refresh();
  }
  function hide() { if (box && box.parentNode) box.parentNode.removeChild(box); box = null; }
  function refresh() {
    if (!box) return;
    try {
      box.querySelector('.hyw-doctor-verdict').textContent = verdict();
      box.querySelector('textarea').value = report();
    } catch (e) {}
  }

  // The first look is early when something already went wrong, late when nothing suspicious was seen.
  var early = Math.max(8, parseInt(cfg.wait, 10) || 25) * 1000, late = early * 3, limit = 10 * 60 * 1000;
  function strongSign() {
    return bad.some(function (b) { return b.kind !== 'timeout'; }) || jsErrors.some(function (t) { return t.indexOf('failed to load') !== 0; });
  }
  window.hywDoctorReport = function () { return report(); };
  var reloading = false;
  var timer = setInterval(function () {
    try {
      var age = Date.now() - started;
      if (age < early) return;
      if (!document.getElementById('elementor-loading') && !document.getElementById('elementor-preview-loading')) return;
      if (!stuck()) { hide(); if (age > late) clearInterval(timer); return; }
      if (strongSign() || age >= late) show();
      refresh();
      if (staleFound && !reloading) {
        var already = false;
        try { already = window.sessionStorage.getItem(RELOAD_KEY) === '1'; window.sessionStorage.setItem(RELOAD_KEY, '1'); } catch (e) { already = true; }
        if (!already) { reloading = true; setTimeout(function () { location.reload(); }, 4000); }
      }
      if (age > limit) clearInterval(timer);
    } catch (e) {}
  }, 1500);
})();
