/*!
 * Hooshyar WooCommerce Elements — core engine (no dependencies).
 * Modules: Carousel, Reveal, Tilt, HScroll, Hero (parallax / counters / video), Story modal, Category select.
 */
(function (w, d) {
  'use strict';

  var HYW = (w.HYW = w.HYW || {});
  // Version of this file; the page compares it with the installed plugin version (see HYW_Plugin::print_asset_guard).
  HYW.version = '2.0.9';
  var mq = function (q) { return !!(w.matchMedia && w.matchMedia(q).matches); };
  var reduceMotion = function () { return mq('(prefers-reduced-motion: reduce)'); };
  var finePointer = function () { return mq('(hover: hover) and (pointer: fine)'); };

  function qsa(sel, ctx) { return Array.prototype.slice.call((ctx || d).querySelectorAll(sel)); }
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  function mod(a, n) { return ((a % n) + n) % n; }
  function isRtl(el) { return w.getComputedStyle(el).direction === 'rtl'; }
  function inEditor() { return !!(w.elementorFrontend && w.elementorFrontend.isEditMode && w.elementorFrontend.isEditMode()); }
  function emit(el, name, detail) {
    var ev;
    try { ev = new CustomEvent(name, { bubbles: true, detail: detail }); } catch (e) { return; }
    el.dispatchEvent(ev);
  }
  function localNumber(el) {
    // Keep the digit system the server rendered (Persian digits stay Persian).
    var fa = /[\u06F0-\u06F9]/.test(el.textContent || '');
    return function (n, decimals) {
      try { return Number(n).toLocaleString(fa ? 'fa-IR' : 'en-US', { minimumFractionDigits: decimals || 0, maximumFractionDigits: decimals || 0 }); } catch (e) { return String(n); }
    };
  }

  /* ====================================================================== */
  /* Carousel                                                               */
  /* ====================================================================== */

  var CAR_DEFAULTS = {
    slides: 3, scroll: 1, gap: 16, peek: 0, speed: 550, effect: 'slide', axis: 'x', height: 520, reverse: false,
    autoplay: false, delay: 4000, pauseHover: true, pauseInteraction: false, loop: true, free: false, snap: true,
    center: false, start: 1, arrows: true, arrowsPos: 'sides', dots: true, pagType: 'bullets', dotsPos: 'below'
  };

  function Carousel(root) {
    this.root = root;
    this.viewport = root.querySelector('.hyw-carousel-viewport');
    this.track = root.querySelector('.hyw-carousel-track');
    if (!this.viewport || !this.track) return;
    this.pag = root.querySelector('.hyw-carousel-pagination');
    this.prevBtn = root.querySelector('.hyw-carousel-prev');
    this.nextBtn = root.querySelector('.hyw-carousel-next');
    try { this.config = JSON.parse(root.getAttribute('data-hyw-carousel') || '{}') || {}; } catch (e) { this.config = {}; }
    this.items = Array.prototype.slice.call(this.track.children);
    this.items.forEach(function (el, i) { el.setAttribute('data-hyw-i', i); });
    this.index = 0;
    this.pos = 0;
    this.clones = [];
    this.k = 0;
    this.timer = null;
    this.raf = null;
    this.hover = false;
    this.focus = false;
    this.visible = true;
    this.stopped = false;
    this.dragging = false;
    this.first = true;
    this.lastW = -1;
    this.bind();
    this.setup();
  }

  Carousel.prototype.resolve = function () {
    var cfg = {}, key, base = this.config.base || {}, bps = (this.config.bp || []).slice(), W = w.innerWidth;
    for (key in CAR_DEFAULTS) cfg[key] = CAR_DEFAULTS[key];
    for (key in base) cfg[key] = base[key];
    var apply = function (bp) { for (var k2 in bp.o) cfg[k2] = bp.o[k2]; };
    bps.filter(function (b) { return b.d === 'min'; }).sort(function (a, b) { return a.w - b.w; }).forEach(function (b) { if (W >= b.w) apply(b); });
    bps.filter(function (b) { return b.d !== 'min'; }).sort(function (a, b) { return b.w - a.w; }).forEach(function (b) { if (W <= b.w) apply(b); });
    cfg.slides = Math.max(1, parseFloat(cfg.slides) || 1);
    cfg.scroll = Math.max(1, parseInt(cfg.scroll, 10) || 1);
    cfg.gap = Math.max(0, parseFloat(cfg.gap) || 0);
    cfg.peek = Math.max(0, parseFloat(cfg.peek) || 0);
    cfg.speed = Math.max(0, parseInt(cfg.speed, 10) || 0);
    cfg.delay = Math.max(300, parseInt(cfg.delay, 10) || 4000);
    cfg.axis = cfg.axis === 'y' ? 'y' : 'x';
    if (['slide', 'fade', 'marquee'].indexOf(cfg.effect) < 0) cfg.effect = 'slide';
    if (cfg.effect === 'fade') { cfg.slides = 1; cfg.scroll = 1; cfg.peek = 0; cfg.center = false; cfg.free = false; }
    if (cfg.effect === 'marquee') { cfg.arrows = false; cfg.dots = false; cfg.center = false; }
    if (reduceMotion()) { cfg.autoplay = false; cfg.speed = Math.min(cfg.speed, 1); }
    return cfg;
  };

  Carousel.prototype.removeClones = function () {
    this.clones.forEach(function (c) { if (c.parentNode) c.parentNode.removeChild(c); });
    this.clones = [];
    this.k = 0;
  };

  Carousel.prototype.makeClone = function (src) {
    var c = src.cloneNode(true);
    c.classList.add('hyw-clone');
    c.setAttribute('aria-hidden', 'true');
    c.setAttribute('inert', '');
    c.removeAttribute('id');
    qsa('[id]', c).forEach(function (n) { n.removeAttribute('id'); });
    qsa('a,button,input,select,textarea,[tabindex]', c).forEach(function (n) { n.setAttribute('tabindex', '-1'); });
    this.clones.push(c);
    return c;
  };

  Carousel.prototype.setup = function () {
    var self = this, root = this.root, cfg = (this.cfg = this.resolve());
    this.stopAuto();
    this.stopMarquee();
    this.removeClones();
    this.track.style.transition = 'none';
    this.track.style.transform = '';

    var n = (this.n = this.items.length);
    this.vertical = cfg.axis === 'y' && cfg.effect !== 'fade';
    this.rtl = !this.vertical && isRtl(root);
    this.sign = this.rtl ? 1 : -1;

    var cls = root.className.split(/\s+/).filter(function (c) { return !/^(hyw-arrows-|hyw-dots-|hyw-pag-|is-vertical$|is-fade$|is-marquee$|is-center$|is-static$|no-arrows$|no-dots$|is-dragging$)/.test(c); });
    cls.push('is-ready', 'hyw-arrows-' + cfg.arrowsPos, 'hyw-dots-' + cfg.dotsPos, 'hyw-pag-' + cfg.pagType);
    if (this.vertical) cls.push('is-vertical');
    if (cfg.effect === 'fade') cls.push('is-fade');
    if (cfg.effect === 'marquee') cls.push('is-marquee');
    if (cfg.center) cls.push('is-center');
    root.className = cls.join(' ');
    root.style.setProperty('--hyw-car-speed', cfg.speed + 'ms');

    if (this.vertical) this.viewport.style.height = Math.max(80, parseFloat(cfg.height) || 520) + 'px';
    else this.viewport.style.height = '';

    var size = (this.size = this.vertical ? this.viewport.clientHeight : this.viewport.clientWidth);
    this.lastW = this.viewport.clientWidth;
    if (!size || !n) { this.ready = false; return; }
    this.ready = true;

    var per = cfg.slides;
    var slide = (this.slide = Math.max(10, (size - cfg.peek - cfg.gap * (per - 1)) / per));
    this.step = slide + cfg.gap;
    this.track.style.setProperty('--hyw-car-size', slide + 'px');
    this.track.style.setProperty('--hyw-car-gap', cfg.gap + 'px');
    this.total = n * slide + (n - 1) * cfg.gap;
    this.centerOff = cfg.center ? (size - slide) / 2 : 0;

    var movable = cfg.center ? n > 1 : this.total > size + 0.5;
    this.movable = movable;
    root.classList.toggle('is-static', !movable);
    root.classList.toggle('no-arrows', !cfg.arrows || !movable);
    root.classList.toggle('no-dots', !cfg.dots || !movable);

    if (cfg.effect === 'marquee') { this.setupMarquee(); return; }

    this.loop = !!cfg.loop && movable && n > 1;
    if (cfg.effect === 'fade') {
      this.maxPos = 0;
      this.maxIndex = n - 1;
    } else {
      if (this.loop) {
        var k = Math.min(n, Math.ceil(cfg.slides) + 1 + (cfg.center ? 1 : 0));
        var before = d.createDocumentFragment(), after = d.createDocumentFragment(), i;
        for (i = n - k; i < n; i++) before.appendChild(this.makeClone(this.items[i]));
        for (i = 0; i < k; i++) after.appendChild(this.makeClone(this.items[i]));
        this.track.insertBefore(before, this.track.firstChild);
        this.track.appendChild(after);
        this.k = k;
      }
      this.maxPos = Math.max(0, this.total - size);
      this.maxIndex = cfg.center ? n - 1 : Math.max(0, Math.ceil((this.maxPos - 0.5) / this.step));
    }

    if (this.first) {
      this.index = clamp((parseInt(cfg.start, 10) || 1) - 1, 0, n - 1);
      this.first = false;
    }
    this.index = this.loop || cfg.effect === 'fade' ? mod(this.index, n) : clamp(this.index, 0, this.maxIndex);
    this.buildPagination();
    this.goTo(this.index, false, true);
    w.requestAnimationFrame(function () { self.track.style.transition = ''; });
    this.startAuto();
  };

  /* ---- positions ---- */

  Carousel.prototype.posFor = function (i) {
    var p = (i + this.k) * this.step - this.centerOff;
    if (!this.loop && !this.cfg.center) p = clamp(p, 0, this.maxPos);
    return p;
  };

  Carousel.prototype.indexFor = function (p) { return Math.round((p + this.centerOff) / this.step) - this.k; };

  Carousel.prototype.setPos = function (p, animate) {
    this.pos = p;
    this.track.style.transition = animate && this.cfg.speed > 1 ? 'transform ' + this.cfg.speed + 'ms cubic-bezier(.22,.61,.36,1)' : 'none';
    var v = this.sign * p;
    this.track.style.transform = this.vertical ? 'translate3d(0,' + -p + 'px,0)' : 'translate3d(' + v + 'px,0,0)';
  };

  Carousel.prototype.normalize = function () {
    if (!this.loop || this.cfg.effect !== 'slide') return;
    var real = mod(this.index, this.n);
    if (real !== this.index) {
      var delta = this.pos - this.posFor(this.index);
      this.index = real;
      this.setPos(this.posFor(real) + delta, false);
      void this.track.offsetWidth; // flush so the next transition starts from the jumped position
    }
  };

  Carousel.prototype.goTo = function (i, animate, silent) {
    if (!this.ready) return;
    var cfg = this.cfg, n = this.n;
    if (cfg.effect === 'fade') {
      i = this.loop ? mod(i, n) : clamp(i, 0, n - 1);
      this.index = i;
    } else {
      if (this.loop) {
        this.normalize();
        i = clamp(i, -this.k, n - 1 + this.k);
      } else {
        i = clamp(i, 0, this.maxIndex);
      }
      this.index = i;
      this.setPos(this.posFor(i), animate !== false);
      if (this.loop && (i < 0 || i >= n)) {
        var self = this;
        w.clearTimeout(this.normTimer);
        this.normTimer = w.setTimeout(function () { if (!self.dragging) self.normalize(); }, animate === false ? 0 : cfg.speed + 30);
      }
    }
    this.refresh(silent);
  };

  Carousel.prototype.refresh = function (silent) {
    var real = mod(this.index, this.n), i, el, all = this.track.children;
    for (i = 0; i < all.length; i++) {
      el = all[i];
      el.classList.toggle('is-active', parseInt(el.getAttribute('data-hyw-i'), 10) === real);
    }
    if (this.cfg.effect === 'fade') {
      this.items.forEach(function (item, idx) { if (idx === real) item.removeAttribute('inert'); else item.setAttribute('inert', ''); });
    }
    var atStart = !this.loop && this.index <= 0, atEnd = !this.loop && this.index >= this.maxIndex;
    if (this.prevBtn) this.prevBtn.disabled = atStart;
    if (this.nextBtn) this.nextBtn.disabled = atEnd;
    this.updatePagination();
    if (!silent) emit(this.root, 'hyw:change', { index: real, item: this.items[real] });
    else emit(this.root, 'hyw:init', { index: real, item: this.items[real] });
  };

  Carousel.prototype.move = function (dir) {
    if (!this.ready || !this.movable || this.cfg.effect === 'marquee') return;
    var step = this.cfg.scroll * dir, target = this.index + step;
    if (!this.loop) {
      var max = this.cfg.effect === 'fade' ? this.n - 1 : this.maxIndex;
      if (target > max && this.index >= max) target = 0;          // rewind (used by autoplay)
      else if (target < 0 && this.index <= 0) target = max;
    }
    this.goTo(target, true);
  };
  Carousel.prototype.next = function () { this.move(1); };
  Carousel.prototype.prev = function () { this.move(-1); };

  /* ---- pagination ---- */

  Carousel.prototype.pages = function () {
    if (this.loop || this.cfg.effect === 'fade') return Math.ceil(this.n / this.cfg.scroll);
    return Math.ceil(this.maxIndex / this.cfg.scroll) + 1;
  };

  Carousel.prototype.page = function () {
    var pages = this.pages();
    if (this.loop || this.cfg.effect === 'fade') return clamp(Math.floor(mod(this.index, this.n) / this.cfg.scroll), 0, pages - 1);
    return clamp(Math.ceil(this.index / this.cfg.scroll), 0, pages - 1);
  };

  Carousel.prototype.buildPagination = function () {
    var pag = this.pag;
    if (!pag) return;
    pag.innerHTML = '';
    pag.removeAttribute('role');
    if (!this.cfg.dots || !this.movable) return;
    var pages = this.pages(), type = this.cfg.pagType, i, b;
    if (pages < 2) return;
    this.fmt = localNumber(this.root);
    if (type === 'progress') {
      pag.innerHTML = '<div class="hyw-carousel-progress" role="progressbar" aria-valuemin="1" aria-valuemax="' + pages + '"><span></span></div>';
    } else if (type === 'fraction') {
      pag.innerHTML = '<div class="hyw-carousel-fraction" aria-live="polite"><b></b><i>/</i><span>' + this.fmt(pages) + '</span></div>';
    } else {
      for (i = 0; i < pages; i++) {
        b = d.createElement('button');
        b.type = 'button';
        b.className = 'hyw-dot';
        b.setAttribute('data-page', i);
        b.setAttribute('aria-label', (this.rtl || isRtl(this.root) ? 'اسلاید ' : 'Slide ') + (i + 1));
        pag.appendChild(b);
      }
    }
  };

  Carousel.prototype.updatePagination = function () {
    var pag = this.pag;
    if (!pag || !pag.firstChild) return;
    var pages = this.pages(), page = this.page(), type = this.cfg.pagType;
    if (type === 'progress') {
      var bar = pag.querySelector('.hyw-carousel-progress');
      if (bar) { bar.setAttribute('aria-valuenow', page + 1); bar.firstChild.style.transform = 'scaleX(' + (page + 1) / pages + ')'; }
    } else if (type === 'fraction') {
      var cur = pag.querySelector('.hyw-carousel-fraction b');
      if (cur) cur.textContent = this.fmt(page + 1);
    } else {
      qsa('.hyw-dot', pag).forEach(function (dot, i) {
        dot.classList.toggle('is-active', i === page);
        if (i === page) dot.setAttribute('aria-current', 'true'); else dot.removeAttribute('aria-current');
      });
    }
  };

  /* ---- autoplay ---- */

  Carousel.prototype.canPlay = function () {
    return this.ready && this.movable && this.cfg.autoplay && !this.stopped && !this.dragging && this.visible && !d.hidden &&
      !((this.hover || this.focus) && this.cfg.pauseHover);
  };

  Carousel.prototype.startAuto = function () {
    var self = this;
    this.stopAuto();
    if (!this.cfg || this.cfg.effect === 'marquee' || !this.canPlay()) return;
    this.timer = w.setTimeout(function tick() {
      if (!self.root.isConnected) { self.destroy(); return; }
      if (self.canPlay()) self.move(self.cfg.reverse ? -1 : 1);
      self.timer = w.setTimeout(tick, self.cfg.delay + self.cfg.speed);
    }, this.cfg.delay);
  };

  Carousel.prototype.stopAuto = function () { w.clearTimeout(this.timer); this.timer = null; };

  Carousel.prototype.interacted = function () {
    if (this.cfg && this.cfg.pauseInteraction) { this.stopped = true; this.stopAuto(); }
    else if (this.cfg && this.cfg.effect !== 'marquee') this.startAuto();
  };

  /* ---- marquee (continuous) ---- */

  Carousel.prototype.setupMarquee = function () {
    var self = this, cfg = this.cfg, n = this.n, i, c;
    this.loop = true;
    this.setSize = n * this.step;
    if (this.pag) this.pag.innerHTML = '';
    var copies = Math.max(1, Math.ceil((this.size + this.step) / this.setSize));
    for (c = 0; c < copies; c++) for (i = 0; i < n; i++) this.track.appendChild(this.makeClone(this.items[i]));
    this.mOffset = 0;
    this.mSpeed = parseFloat(cfg.marqueeSpeed) > 0 ? parseFloat(cfg.marqueeSpeed) : this.step / (Math.max(100, cfg.speed) * 5 / 1000);
    this.setPos(0, false);
    if (reduceMotion()) { this.root.classList.add('is-static'); return; }
    var last = 0;
    var frame = function (t) {
      if (!self.root.isConnected) { self.destroy(); return; }
      var dt = last ? Math.min(64, t - last) : 16;
      last = t;
      var paused = self.dragging || self.stopped || !self.visible || d.hidden || ((self.hover || self.focus) && cfg.pauseHover);
      if (!paused) {
        self.mOffset = mod(self.mOffset + (cfg.reverse ? -1 : 1) * self.mSpeed * dt / 1000, self.setSize);
        self.setPos(self.mOffset, false);
      }
      self.raf = w.requestAnimationFrame(frame);
    };
    this.raf = w.requestAnimationFrame(frame);
  };

  Carousel.prototype.stopMarquee = function () { if (this.raf) w.cancelAnimationFrame(this.raf); this.raf = null; };

  /* ---- events ---- */

  Carousel.prototype.bind = function () {
    var self = this, root = this.root, vp = this.viewport;
    this.onClick = function (e) {
      var arrow = e.target.closest('.hyw-carousel-arrow'), dot = e.target.closest('.hyw-dot');
      if (arrow && root.contains(arrow) && arrow.closest('.hyw-carousel') === root) {
        e.preventDefault();
        if (arrow.classList.contains('hyw-carousel-prev')) self.prev(); else self.next();
        self.interacted();
      } else if (dot && dot.closest('.hyw-carousel') === root) {
        self.goTo(parseInt(dot.getAttribute('data-page'), 10) * self.cfg.scroll, true);
        self.interacted();
      }
    };
    root.addEventListener('click', this.onClick);
    root.addEventListener('pointerenter', function () { self.hover = true; });
    root.addEventListener('pointerleave', function () { self.hover = false; if (self.cfg && self.cfg.effect !== 'marquee' && !self.timer) self.startAuto(); });
    root.addEventListener('focusin', function () { self.focus = true; });
    root.addEventListener('focusout', function () { self.focus = false; });
    root.addEventListener('keydown', function (e) {
      if (!self.ready || /^(INPUT|SELECT|TEXTAREA)$/.test(e.target.tagName)) return;
      var fwd = self.vertical ? 'ArrowDown' : (self.rtl ? 'ArrowLeft' : 'ArrowRight');
      var back = self.vertical ? 'ArrowUp' : (self.rtl ? 'ArrowRight' : 'ArrowLeft');
      if (e.key === fwd) { e.preventDefault(); self.next(); self.interacted(); }
      else if (e.key === back) { e.preventDefault(); self.prev(); self.interacted(); }
    });

    /* drag / swipe */
    var st = null;
    var axisVal = function (e) { return self.vertical ? e.clientY : e.clientX; };
    var crossVal = function (e) { return self.vertical ? e.clientX : e.clientY; };
    vp.addEventListener('pointerdown', function (e) {
      if (!self.ready || !self.movable || (e.pointerType === 'mouse' && e.button !== 0)) return;
      if (e.target.closest('input,select,textarea,.hyw-qty')) return;
      if (self.cfg.effect === 'slide') self.normalize();
      st = { id: e.pointerId, a: axisVal(e), c: crossVal(e), pos: self.cfg.effect === 'marquee' ? self.mOffset : self.pos, index: self.index, moved: false, t: Date.now(), la: axisVal(e), lt: Date.now(), v: 0 };
    });
    vp.addEventListener('pointermove', function (e) {
      if (!st || e.pointerId !== st.id) return;
      var da = axisVal(e) - st.a, dc = crossVal(e) - st.c;
      if (!st.moved) {
        if (Math.abs(da) < 6) return;
        if (Math.abs(dc) > Math.abs(da)) { st = null; return; }
        st.moved = true;
        self.dragging = true;
        root.classList.add('is-dragging');
        try { vp.setPointerCapture(st.id); } catch (err) { /* noop */ }
      }
      e.preventDefault();
      var now = Date.now(), dt = Math.max(1, now - st.lt);
      st.v = 0.7 * st.v + 0.3 * ((axisVal(e) - st.la) / dt);
      st.la = axisVal(e); st.lt = now;
      var delta = (self.vertical ? -da : self.sign * da);   // positive delta = forward
      if (self.cfg.effect === 'marquee') {
        self.mOffset = mod(st.pos + delta, self.setSize);
        self.setPos(self.mOffset, false);
      } else if (self.cfg.effect === 'slide') {
        var p = st.pos + delta, lo = self.loop ? 0 : -self.centerOff, hi = self.loop ? (self.n - 1 + 2 * self.k) * self.step : (self.cfg.center ? self.posFor(self.n - 1) : self.maxPos);
        if (p < lo) p = lo + (p - lo) * (self.loop ? 0 : 0.3);
        if (p > hi) p = hi + (p - hi) * (self.loop ? 0 : 0.3);
        self.setPos(p, false);
      }
      st.delta = delta;
    });
    var end = function (e) {
      if (!st || (e && e.pointerId !== st.id)) return;
      var s = st;
      st = null;
      if (!s.moved) return;
      self.dragging = false;
      root.classList.remove('is-dragging');
      self.justDragged = true;
      w.setTimeout(function () { self.justDragged = false; }, 60);
      var cfg = self.cfg, delta = s.delta || 0, v = (self.vertical ? -s.v : self.sign * s.v); // px/ms, forward positive
      if (cfg.effect === 'marquee') { self.interacted(); return; }
      if (cfg.effect === 'fade') {
        if (Math.abs(delta) > 30) self.move(delta > 0 ? 1 : -1);
        self.interacted();
        return;
      }
      var lo = self.loop ? 0 : (cfg.center ? -self.centerOff : 0), hi = self.loop ? (self.n - 1 + 2 * self.k) * self.step : (cfg.center ? self.posFor(self.n - 1) : self.maxPos);
      if (cfg.free) {
        var target = clamp(self.pos + v * 320, lo, hi);
        if (cfg.snap) self.goTo(self.indexFor(target), true);
        else { self.index = clamp(self.indexFor(target), self.loop ? -self.k : 0, self.loop ? self.n - 1 + self.k : self.maxIndex); self.setPos(target, true); self.afterFree(); }
      } else if (!cfg.snap) {
        var stay = clamp(self.pos, lo, hi);
        self.index = clamp(self.indexFor(stay), self.loop ? -self.k : 0, self.loop ? self.n - 1 + self.k : self.maxIndex);
        self.setPos(stay, true);
        self.afterFree();
      } else {
        var threshold = Math.min(50, self.step * 0.2), steps = 0;
        if (Math.abs(delta) > threshold || Math.abs(v) > 0.4) {
          steps = Math.max(1, Math.round(Math.abs(delta) / self.step));
          steps = Math.ceil(steps / cfg.scroll) * cfg.scroll;
          if (delta < 0) steps = -steps;
        }
        self.goTo(s.index + steps, true);
      }
      self.interacted();
    };
    vp.addEventListener('pointerup', end);
    vp.addEventListener('pointercancel', end);
    vp.addEventListener('lostpointercapture', end);
    vp.addEventListener('dragstart', function (e) { e.preventDefault(); });
    vp.addEventListener('click', function (e) { if (self.justDragged) { e.preventDefault(); e.stopPropagation(); } }, true);

    if ('ResizeObserver' in w) {
      var rt;
      this.ro = new ResizeObserver(function () {
        w.clearTimeout(rt);
        rt = w.setTimeout(function () {
          if (!root.isConnected) { self.destroy(); return; }
          if (self.viewport.clientWidth !== self.lastW) self.setup();
        }, 120);
      });
      this.ro.observe(vp);
    }
    this.onWin = function () {
      w.clearTimeout(self.wt);
      self.wt = w.setTimeout(function () {
        if (!root.isConnected) { self.destroy(); return; }
        var next = JSON.stringify(self.resolve());
        if (next !== JSON.stringify(self.cfg) || self.viewport.clientWidth !== self.lastW) self.setup();
      }, 150);
    };
    w.addEventListener('resize', this.onWin);
    this.onVis = function () { if (!d.hidden && self.cfg && self.cfg.effect !== 'marquee') self.startAuto(); };
    d.addEventListener('visibilitychange', this.onVis);
    if ('IntersectionObserver' in w) {
      this.io = new IntersectionObserver(function (entries) {
        self.visible = entries[entries.length - 1].isIntersecting;
        if (self.visible && self.cfg && self.cfg.effect !== 'marquee' && !self.timer) self.startAuto();
      }, { rootMargin: '100px' });
      this.io.observe(root);
    }
  };

  Carousel.prototype.afterFree = function () {
    var self = this;
    this.refresh();
    if (this.loop) {
      w.clearTimeout(this.normTimer);
      this.normTimer = w.setTimeout(function () {
        if (self.dragging) return;
        var real = mod(self.index, self.n);
        if (real !== self.index) { var delta = self.pos - self.posFor(self.index); self.index = real; self.setPos(self.posFor(real) + delta, false); }
      }, this.cfg.speed + 30);
    }
  };

  Carousel.prototype.destroy = function () {
    this.stopAuto();
    this.stopMarquee();
    w.clearTimeout(this.normTimer);
    if (this.ro) this.ro.disconnect();
    if (this.io) this.io.disconnect();
    if (this.onWin) w.removeEventListener('resize', this.onWin);
    if (this.onVis) d.removeEventListener('visibilitychange', this.onVis);
    this.root.__hywCarousel = null;
  };

  HYW.Carousel = Carousel;

  function initCarousels(scope) {
    qsa('.hyw-carousel[data-hyw-carousel]', scope).forEach(function (el) {
      if (el.__hywCarousel) return;
      el.__hywCarousel = new Carousel(el);
    });
    // "Grayscale spotlight" brand carousel: caption follows the active logo.
    qsa('.hyw-brands-grayscale', scope).forEach(function (wrap) {
      if (wrap.__hywCaption) return;
      wrap.__hywCaption = true;
      var cap = wrap.querySelector('.hyw-brand-caption');
      if (!cap) return;
      var set = function (e) { var item = e.detail && e.detail.item; if (item && item.getAttribute('data-brand-name')) cap.textContent = item.getAttribute('data-brand-name'); };
      wrap.addEventListener('hyw:change', set);
      var car = wrap.querySelector('.hyw-carousel');
      if (car && car.__hywCarousel && car.__hywCarousel.ready) set({ detail: { item: car.__hywCarousel.items[mod(car.__hywCarousel.index, car.__hywCarousel.n)] } });
    });
  }

  /* ====================================================================== */
  /* Reveal on scroll                                                       */
  /* ====================================================================== */

  var REVEAL_ITEMS = '.hyw-card, .hyw-brand, .hyw-story, .hyw-slide';

  function initReveal(scope) {
    qsa('.hyw-widget[data-hyw-reveal]', scope).forEach(function (wrap) {
      if (wrap.__hywReveal) return;
      wrap.__hywReveal = true;
      if (reduceMotion() || !('IntersectionObserver' in w)) return;
      var items = wrap.classList.contains('hyw-hero') ? qsa('[data-hyw-anim]', wrap) : qsa(REVEAL_ITEMS, wrap).filter(function (el) { return !el.classList.contains('hyw-clone'); });
      if (!items.length) return;
      items.forEach(function (el, i) { el.classList.add('hyw-reveal-item'); el.style.setProperty('--hyw-ri', Math.min(i, 14)); });
      wrap.classList.add('is-reveal-ready');
      var stagger = parseInt(wrap.getAttribute('data-hyw-stagger'), 10) || 0;
      var done = function () {
        wrap.classList.add('is-inview');
        var dur = parseFloat(w.getComputedStyle(wrap).getPropertyValue('--hyw-reveal-duration')) || 600;
        w.setTimeout(function () {
          wrap.classList.add('is-revealed');
          items.forEach(function (el) { el.classList.remove('hyw-reveal-item'); el.style.removeProperty('--hyw-ri'); });
        }, dur + stagger * Math.min(items.length, 15) + 80);
      };
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) { if (entry.isIntersecting) { io.disconnect(); done(); } });
      }, { threshold: 0.08, rootMargin: '0px 0px -6% 0px' });
      io.observe(wrap);
    });
  }

  /* ====================================================================== */
  /* 3D tilt (cards, brands)                                                */
  /* ====================================================================== */

  function initTilt(scope) {
    if (!finePointer() || reduceMotion()) return;
    qsa('[data-hyw-tilt]', scope).forEach(function (el) {
      if (el.__hywTilt) return;
      el.__hywTilt = true;
      var max = parseFloat(el.getAttribute('data-hyw-tilt')) || 10, raf = 0, rect = null;
      el.addEventListener('pointerenter', function () { rect = el.getBoundingClientRect(); el.classList.add('is-tilting'); });
      el.addEventListener('pointermove', function (e) {
        if (e.pointerType && e.pointerType !== 'mouse') return;
        if (!rect) rect = el.getBoundingClientRect();
        var x = clamp((e.clientX - rect.left) / rect.width, 0, 1), y = clamp((e.clientY - rect.top) / rect.height, 0, 1);
        if (raf) return;
        raf = w.requestAnimationFrame(function () {
          raf = 0;
          el.style.setProperty('--hyw-ry', ((x - 0.5) * 2 * max).toFixed(2) + 'deg');
          el.style.setProperty('--hyw-rx', ((0.5 - y) * 2 * max).toFixed(2) + 'deg');
          el.style.setProperty('--hyw-px', (x * 100).toFixed(1) + '%');
          el.style.setProperty('--hyw-py', (y * 100).toFixed(1) + '%');
        });
      });
      el.addEventListener('pointerleave', function () {
        rect = null;
        el.classList.remove('is-tilting');
        el.style.setProperty('--hyw-ry', '0deg');
        el.style.setProperty('--hyw-rx', '0deg');
      });
    });
  }

  /* ====================================================================== */
  /* Horizontal scroll layout                                               */
  /* ====================================================================== */

  function initHScroll(scope) {
    qsa('[data-hyw-hscroll]', scope).forEach(function (root) {
      if (root.__hywHscroll) return;
      root.__hywHscroll = true;
      var track = root.querySelector('.hyw-hscroll-track'), bar = root.querySelector('.hyw-hscroll-bar span');
      var prev = root.querySelector('.hyw-hscroll-prev'), next = root.querySelector('.hyw-hscroll-next');
      if (!track) return;
      var update = function () {
        var max = track.scrollWidth - track.clientWidth, cur = Math.abs(track.scrollLeft);
        var ratio = max > 0 ? clamp(cur / max, 0, 1) : 0, part = track.scrollWidth > 0 ? clamp(track.clientWidth / track.scrollWidth, 0.08, 1) : 1;
        root.classList.toggle('is-static', max <= 2);
        if (bar) { bar.style.width = part * 100 + '%'; bar.style.transform = 'translateX(' + (isRtl(track) ? -1 : 1) * ratio * (1 / part - 1) * 100 + '%)'; }
        if (prev) prev.disabled = cur <= 2;
        if (next) next.disabled = cur >= max - 2;
      };
      var by = function (dir) {
        var amount = Math.max(160, track.clientWidth * 0.8) * dir * (isRtl(track) ? -1 : 1);
        track.scrollBy({ left: amount, behavior: reduceMotion() ? 'auto' : 'smooth' });
      };
      if (prev) prev.addEventListener('click', function () { by(-1); });
      if (next) next.addEventListener('click', function () { by(1); });
      var ticking = false;
      track.addEventListener('scroll', function () { if (ticking) return; ticking = true; w.requestAnimationFrame(function () { ticking = false; update(); }); }, { passive: true });
      // Mouse drag to scroll (touch uses native scrolling).
      var drag = null;
      track.addEventListener('pointerdown', function (e) {
        if (e.pointerType !== 'mouse' || e.button !== 0 || e.target.closest('input,select,textarea,button,.hyw-qty')) return;
        drag = { x: e.clientX, left: track.scrollLeft, moved: false };
      });
      w.addEventListener('pointermove', function (e) {
        if (!drag) return;
        var dx = e.clientX - drag.x;
        if (!drag.moved && Math.abs(dx) < 6) return;
        drag.moved = true;
        root.classList.add('is-dragging');
        track.scrollLeft = drag.left - dx;
      });
      w.addEventListener('pointerup', function () {
        if (!drag) return;
        var moved = drag.moved;
        drag = null;
        root.classList.remove('is-dragging');
        if (moved) { root.__hywDragged = true; w.setTimeout(function () { root.__hywDragged = false; }, 60); }
      });
      track.addEventListener('click', function (e) { if (root.__hywDragged) { e.preventDefault(); e.stopPropagation(); } }, true);
      track.addEventListener('dragstart', function (e) { e.preventDefault(); });
      if ('ResizeObserver' in w) new ResizeObserver(update).observe(track);
      root.__hywUpdate = update;
      update();
    });
  }

  /* ====================================================================== */
  /* Hero: mouse parallax, scroll parallax, counters, video                 */
  /* ====================================================================== */

  var scrollHeroes = [], scrollBound = false;

  function onHeroScroll() {
    var vh = w.innerHeight || 1;
    scrollHeroes = scrollHeroes.filter(function (el) { return el.isConnected; });
    scrollHeroes.forEach(function (el) {
      var r = el.getBoundingClientRect();
      if (r.bottom < -100 || r.top > vh + 100) return;
      var p = clamp((r.top + r.height / 2 - vh / 2) / (vh / 2 + r.height / 2), -1, 1);
      el.style.setProperty('--hyw-sp', p.toFixed(4));
    });
  }

  function initHero(scope) {
    qsa('.hyw-hero', scope).forEach(function (el) {
      if (el.__hywHero) return;
      el.__hywHero = true;
      var m = parseFloat(el.getAttribute('data-hyw-mouse'));
      if (m > 0 && finePointer() && !reduceMotion()) {
        el.style.setProperty('--hyw-mouse', m);
        var raf = 0, tx = 0, ty = 0;
        el.addEventListener('pointermove', function (e) {
          var r = el.getBoundingClientRect();
          tx = clamp((e.clientX - r.left) / r.width - 0.5, -0.5, 0.5) * 2;
          ty = clamp((e.clientY - r.top) / r.height - 0.5, -0.5, 0.5) * 2;
          if (raf) return;
          raf = w.requestAnimationFrame(function () { raf = 0; el.style.setProperty('--hyw-mx', tx.toFixed(3)); el.style.setProperty('--hyw-my', ty.toFixed(3)); });
        });
        el.addEventListener('pointerleave', function () { tx = ty = 0; el.style.setProperty('--hyw-mx', 0); el.style.setProperty('--hyw-my', 0); });
        el.classList.add('has-mouse-fx');
      }
      var s = parseFloat(el.getAttribute('data-hyw-scroll'));
      if (s > 0 && !reduceMotion()) {
        el.style.setProperty('--hyw-scroll', s + 'px');
        el.classList.add('has-scroll-fx');
        scrollHeroes.push(el);
        if (!scrollBound) {
          scrollBound = true;
          var tick = false;
          var handler = function () { if (tick) return; tick = true; w.requestAnimationFrame(function () { tick = false; onHeroScroll(); }); };
          w.addEventListener('scroll', handler, { passive: true });
          w.addEventListener('resize', handler, { passive: true });
        }
        onHeroScroll();
      }
    });

    qsa('[data-hyw-count]', scope).forEach(function (el) {
      if (el.__hywCount) return;
      el.__hywCount = true;
      var target = parseFloat(el.getAttribute('data-hyw-count')), decimals = parseInt(el.getAttribute('data-decimals'), 10) || 0;
      if (isNaN(target) || reduceMotion() || !('IntersectionObserver' in w)) return;
      var fmt = localNumber(el);
      var io = new IntersectionObserver(function (entries) {
        if (!entries[0].isIntersecting) return;
        io.disconnect();
        var t0 = null, dur = 1400;
        var step = function (t) {
          if (t0 === null) t0 = t;
          var p = clamp((t - t0) / dur, 0, 1), eased = 1 - Math.pow(1 - p, 3);
          el.textContent = fmt(target * eased, p < 1 ? decimals : decimals);
          if (p < 1) w.requestAnimationFrame(step); else el.textContent = fmt(target, decimals);
        };
        el.textContent = fmt(0, decimals);
        w.requestAnimationFrame(step);
      }, { threshold: 0.4 });
      io.observe(el);
    });

    qsa('video[data-hyw-video]', scope).forEach(function (v) {
      if (v.__hywVideo) return;
      v.__hywVideo = true;
      v.muted = true;
      if (reduceMotion()) { v.removeAttribute('autoplay'); try { v.pause(); } catch (e) { /* noop */ } return; }
      if (!('IntersectionObserver' in w)) return;
      new IntersectionObserver(function (entries) {
        var on = entries[0].isIntersecting;
        try { if (on) { var p = v.play(); if (p && p.catch) p.catch(function () {}); } else v.pause(); } catch (e) { /* noop */ }
      }, { threshold: 0.1 }).observe(v);
    });
  }

  /* ====================================================================== */
  /* Category story viewer                                                  */
  /* ====================================================================== */

  var story = null;

  function closeStory() {
    if (!story) return;
    w.clearTimeout(story.timer);
    d.removeEventListener('keydown', story.onKey);
    if (story.modal.parentNode) story.modal.parentNode.removeChild(story.modal);
    d.body.classList.remove('hyw-modal-open');
    if (story.opener && story.opener.focus) story.opener.focus();
    story = null;
  }

  /**
   * Story viewer. Every category is one story; its slides are the products of that category
   * (data[n].products) or, when there are none, a single slide with the category picture.
   * Tap / arrow keys move between slides, a swipe jumps to the next or previous category.
   */
  function openStory(widget, index, opener) {
    var data = [], holder = widget.querySelector('.hyw-story-data');
    try { data = JSON.parse(holder ? holder.textContent : '[]'); } catch (e) { data = []; }
    if (!Array.isArray(data) || !data.length) return false;
    closeStory();
    var rtl = isRtl(widget);
    var linkText = widget.getAttribute('data-story-link-text') || (rtl ? 'مشاهده محصولات' : 'View products');
    var productText = widget.getAttribute('data-story-product-text') || (rtl ? 'مشاهده و خرید' : 'View product');
    var auto = parseFloat(widget.getAttribute('data-story-autoplay')) || 0;
    var modal = d.createElement('div');
    modal.className = 'hyw-story-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('dir', rtl ? 'rtl' : 'ltr');
    modal.innerHTML = '<div class="hyw-story-frame"><div class="hyw-story-progress"></div>' +
      '<div class="hyw-story-head"><img class="hyw-story-avatar" alt=""><span class="hyw-story-cat"></span><span class="hyw-story-step"></span></div>' +
      '<button type="button" class="hyw-story-close" aria-label="' + (rtl ? 'بستن' : 'Close') + '">&times;</button>' +
      '<button type="button" class="hyw-story-prev" aria-label="' + (rtl ? 'قبلی' : 'Previous') + '"></button>' +
      '<div class="hyw-story-content"><div class="hyw-story-backdrop"></div><img class="hyw-story-image" alt=""><span class="hyw-story-badge"></span>' +
      '<div class="hyw-story-caption"><strong></strong><div class="hyw-story-price"></div><small></small><a class="hyw-story-cta"></a><a class="hyw-story-all"></a></div></div>' +
      '<button type="button" class="hyw-story-next" aria-label="' + (rtl ? 'بعدی' : 'Next') + '"></button></div>';
    var q = function (sel) { return modal.querySelector(sel); };
    var frame = q('.hyw-story-frame'), img = q('.hyw-story-image'), backdrop = q('.hyw-story-backdrop'), badge = q('.hyw-story-badge');
    var title = q('.hyw-story-caption strong'), price = q('.hyw-story-price'), small = q('.hyw-story-caption small');
    var cta = q('.hyw-story-cta'), all = q('.hyw-story-all'), prog = q('.hyw-story-progress');
    var avatar = q('.hyw-story-avatar'), catName = q('.hyw-story-cat'), step = q('.hyw-story-step');
    var cat = -1, slide = 0;
    story = { modal: modal, opener: opener, timer: null, paused: false };

    function slidesOf(c) {
      var x = data[c] || {};
      return (Array.isArray(x.products) && x.products.length) ? x.products : [null];
    }
    function setLink(a, text, url) {
      a.textContent = text;
      if (url) { a.href = url; a.style.display = ''; } else { a.removeAttribute('href'); a.style.display = 'none'; }
    }
    function preload(c, n) {
      if (c < 0 || c >= data.length) return;
      var list = slidesOf(c), item = list[Math.min(n, list.length - 1)], src = item ? item.i : data[c].image;
      if (src) { var pre = new w.Image(); pre.src = src; }
    }
    function show(c, n) {
      if (!story) return;
      c = Math.max(0, Math.min(data.length - 1, c));
      var x = data[c], list = slidesOf(c);
      n = Math.max(0, Math.min(list.length - 1, n));
      if (c !== cat) {
        prog.innerHTML = '';
        list.forEach(function () { var bar = d.createElement('i'); bar.appendChild(d.createElement('span')); prog.appendChild(bar); });
        avatar.src = x.image || '';
        catName.textContent = x.title || '';
      }
      cat = c; slide = n;
      var item = list[n];
      frame.classList.toggle('is-product', !!item);
      if (item) {
        img.src = item.i || '';
        img.alt = item.t || '';
        backdrop.style.backgroundImage = item.i ? 'url("' + String(item.i).replace(/"/g, '%22') + '")' : '';
        title.textContent = item.t || '';
        price.innerHTML = item.p || ''; // price markup comes from the page itself (WooCommerce, filtered by wp_kses_post)
        small.textContent = item.o ? (rtl ? 'ناموجود' : 'Out of stock') : '';
        badge.textContent = item.d ? (rtl ? '٪' + item.d : item.d + '%') : '';
        setLink(cta, productText, item.u);
        setLink(all, linkText, x.url);
        step.textContent = rtl ? (n + 1) + ' از ' + list.length : (n + 1) + ' / ' + list.length;
      } else {
        img.src = x.image || '';
        img.alt = x.title || '';
        backdrop.style.backgroundImage = '';
        title.textContent = x.title || '';
        price.innerHTML = '';
        small.textContent = '';
        badge.textContent = '';
        setLink(cta, linkText, x.url);
        setLink(all, '', '');
        step.textContent = '';
      }
      Array.prototype.forEach.call(prog.children, function (bar, k) {
        bar.className = k < n ? 'done' : (k === n ? 'current' : '');
        bar.firstChild.style.animation = 'none';
      });
      w.clearTimeout(story.timer);
      if (auto > 0 && !reduceMotion()) {
        var span = prog.children[n].firstChild;
        void span.offsetWidth;
        span.style.animation = 'hyw-story-fill ' + auto + 's linear forwards';
        story.timer = w.setTimeout(function () { go(1, true); }, auto * 1000);
      }
      if (n < list.length - 1) preload(c, n + 1); else preload(c + 1, 0);
    }
    /** One slide forward / back; runs over into the neighbouring category. */
    function go(dir, fromTimer) {
      var list = slidesOf(cat);
      if (dir > 0) {
        if (slide < list.length - 1) show(cat, slide + 1);
        else if (cat < data.length - 1) show(cat + 1, 0);
        else if (fromTimer) closeStory();
      } else if (slide > 0) show(cat, slide - 1);
      else if (cat > 0) show(cat - 1, slidesOf(cat - 1).length - 1);
    }
    function jump(dir) {
      var c = cat + dir;
      if (c >= 0 && c < data.length) show(c, 0);
    }
    modal.addEventListener('click', function (e) {
      if (e.target === modal || e.target.closest('.hyw-story-close')) { closeStory(); return; }
      if (e.target.closest('.hyw-story-prev')) go(-1);
      else if (e.target.closest('.hyw-story-next')) go(1);
    });
    story.onKey = function (e) {
      if (e.key === 'Escape') closeStory();
      else if (e.key === 'ArrowLeft') go(rtl ? 1 : -1);
      else if (e.key === 'ArrowRight') go(rtl ? -1 : 1);
      else if (e.key === 'Tab') {
        var f = qsa('button,a[href]', modal).filter(function (n) { return n.offsetParent !== null; });
        if (!f.length) return;
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && d.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && d.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    };
    d.addEventListener('keydown', story.onKey);
    var sx = null;
    modal.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    modal.addEventListener('touchend', function (e) {
      if (sx === null) return;
      var dx = e.changedTouches[0].clientX - sx;
      sx = null;
      if (Math.abs(dx) > 45) jump((dx < 0) === !rtl ? 1 : -1);
    }, { passive: true });
    d.body.appendChild(modal);
    d.body.classList.add('hyw-modal-open');
    show(Math.max(0, Math.min(data.length - 1, index || 0)), 0);
    q('.hyw-story-close').focus();
    return true;
  }

  HYW.openStory = openStory;
  HYW.closeStory = closeStory;

  d.addEventListener('click', function (e) {
    var trigger = e.target.closest ? e.target.closest('.hyw-story[data-story-index]') : null;
    if (!trigger) return;
    var widget = trigger.closest('.hyw-story-widget');
    if (!widget || !widget.querySelector('.hyw-story-data')) return;
    var car = trigger.closest('.hyw-carousel'), hs = trigger.closest('[data-hyw-hscroll]');
    if ((car && car.__hywCarousel && car.__hywCarousel.justDragged) || (hs && hs.__hywDragged)) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.button > 0) return; // let "open in new tab" work on <a> cards
    if (openStory(widget, parseInt(trigger.getAttribute('data-story-index'), 10) || 0, trigger)) e.preventDefault();
  });

  d.addEventListener('change', function (e) {
    var sel = e.target;
    if (!sel || !sel.classList || !sel.classList.contains('hyw-cat-select') || inEditor()) return;
    var url = sel.value;
    if (url && /^(https?:)?\/\//i.test(url) || (url && url.charAt(0) === '/')) w.location.href = url;
  });

  /* ====================================================================== */
  /* Init                                                                   */
  /* ====================================================================== */

  HYW.init = function (scope) {
    scope = scope && scope.nodeType ? scope : d;
    initCarousels(scope);
    initHScroll(scope);
    initTilt(scope);
    initHero(scope);
    initReveal(scope);
    emit(scope === d ? d.documentElement : scope, 'hyw:ready', {});
  };

  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', function () { HYW.init(d); });
  else HYW.init(d);

  // Elementor: re-initialise each widget when it is (re)rendered in the editor or loaded lazily.
  var hookElementor = function () {
    if (!w.elementorFrontend || !w.elementorFrontend.hooks || HYW.__hooked) return;
    HYW.__hooked = true;
    w.elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
      var node = $scope && ($scope[0] || $scope);
      if (node && node.nodeType) HYW.init(node);
    });
  };
  if (w.elementorFrontend && w.elementorFrontend.hooks) hookElementor();
  w.addEventListener('elementor/frontend/init', hookElementor);
})(window, document);
