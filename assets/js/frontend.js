/*!
 * Hooshyar WooCommerce Elements — WooCommerce interactions (jQuery).
 * Countdown, quantity, favourites, variations, AJAX add to cart, load more.
 * Layout / carousel / animation logic lives in hyw-core.js.
 */
(function ($, w, d) {
  'use strict';

  var L = w.HYWElements || {};
  var UNITS = L.units || { d: 'روز', h: 'ساعت', m: 'دقیقه', s: 'ثانیه' };

  /* ---------------- Sale countdown ---------------- */

  function pad(n) { return String(n).padStart(2, '0'); }

  function updateSaleTimers() {
    var now = Math.floor(Date.now() / 1000);
    $('.hyw-sale-countdown[data-sale-end]').each(function () {
      var $el = $(this), end = parseInt($el.attr('data-sale-end'), 10), left = end - now;
      if (!end) return;
      if (left <= 0) {
        if (!$el.hasClass('is-ended')) $el.addClass('is-ended').text(L.ended || 'پایان تخفیف');
        return;
      }
      var days = Math.floor(left / 86400), h = Math.floor((left % 86400) / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
      $el.find('b').text((days ? days + ' ' + UNITS.d + ' ' : '') + pad(h) + ':' + pad(m) + ':' + pad(s));
    });
  }
  updateSaleTimers();
  w.setInterval(updateSaleTimers, 1000);

  /* ---------------- Feedback ---------------- */

  function notice($card, msg, error) {
    var $n = $card.find('.hyw-feedback').first();
    if (!$n.length) return;
    $n.text(msg).toggleClass('is-error', !!error).addClass('is-visible');
    w.clearTimeout($n.data('hywTimer'));
    $n.data('hywTimer', w.setTimeout(function () { $n.removeClass('is-visible'); }, 3200));
  }

  /* ---------------- Quantity ---------------- */

  function stepQty($btn, dir) {
    var $i = $btn.siblings('.hyw-qty-input'), max = parseInt($i.attr('max'), 10) || Infinity;
    var v = Math.max(1, Math.min(max, (parseInt($i.val(), 10) || 1) + dir));
    $i.val(v).trigger('change');
  }
  $(d).on('click', '.hyw-qty-plus', function () { stepQty($(this), 1); });
  $(d).on('click', '.hyw-qty-minus', function () { stepQty($(this), -1); });
  $(d).on('change', '.hyw-qty-input', function () {
    var $i = $(this), max = parseInt($i.attr('max'), 10) || Infinity;
    $i.val(Math.max(1, Math.min(max, parseInt($i.val(), 10) || 1)));
  });

  /* ---------------- Favourites (stored in the browser) ---------------- */

  var FAV_KEY = 'hyw_favorites';
  function readFavs() {
    try { var v = JSON.parse(w.localStorage.getItem(FAV_KEY) || '[]'); return Array.isArray(v) ? v.map(String) : []; } catch (e) { return []; }
  }
  function writeFavs(list) { try { w.localStorage.setItem(FAV_KEY, JSON.stringify(list.slice(0, 500))); } catch (e) { /* storage unavailable */ } }
  function paintFavs(scope) {
    var favs = readFavs();
    $(scope || d).find('.hyw-fav').each(function () {
      var on = favs.indexOf(String($(this).attr('data-product-id'))) > -1;
      $(this).toggleClass('is-active', on).attr('aria-pressed', on ? 'true' : 'false');
    });
  }
  $(d).on('click', '.hyw-fav', function (e) {
    e.preventDefault();
    var id = String($(this).attr('data-product-id') || ''), favs = readFavs(), at = favs.indexOf(id);
    if (!id) { $(this).toggleClass('is-active'); return; }
    if (at > -1) favs.splice(at, 1); else favs.push(id);
    writeFavs(favs);
    paintFavs(d);
    $(d.body).trigger('hyw_favorites_changed', [favs]);
  });

  /* ---------------- Variations ---------------- */

  function cardVariations($card) {
    var cached = $card.data('hywVariations');
    if (cached) return cached;
    var vars = [];
    try { vars = JSON.parse($card.attr('data-variations') || '[]'); } catch (e) { vars = []; }
    $card.data('hywVariations', vars);
    return vars;
  }

  /** null = incomplete or unavailable selection; {id, attrs} otherwise. */
  function getVariation($card) {
    var attrs = {}, $fields = $card.find('.hyw-attribute');
    $fields.each(function () { attrs[$(this).attr('data-attribute')] = $(this).val(); });
    var keys = Object.keys(attrs);
    if (!keys.length) return { id: 0, attrs: {}, match: null };
    if (keys.some(function (k) { return !attrs[k]; })) return null;
    var match = null;
    cardVariations($card).some(function (v) {
      var ok = Object.keys(v.attributes || {}).every(function (k) { return !v.attributes[k] || v.attributes[k] === attrs[k]; });
      if (ok) match = v;
      return ok;
    });
    if (!match) return null;
    return { id: match.variation_id, attrs: attrs, match: match };
  }

  $(d).on('change', '.hyw-attribute', function () {
    var $card = $(this).closest('.hyw-product'), $price = $card.find('[data-price-wrap]').first(), v = getVariation($card);
    if ($price.length && $price.data('hywOriginal') === undefined) $price.data('hywOriginal', $price.html());
    if (v && v.match) {
      if ($price.length && v.match.price_html) $price.html(v.match.price_html);
      var buyable = v.match.is_in_stock && v.match.is_purchasable;
      $card.find('.hyw-add-cart').toggleClass('is-unavailable', !buyable);
      if (!buyable) notice($card, L.error || '', true);
    } else {
      if ($price.length && $price.data('hywOriginal') !== undefined) $price.html($price.data('hywOriginal'));
      // Every attribute is chosen but no variation matches: that combination is not sold.
      var complete = $card.find('.hyw-attribute').filter(function () { return !$(this).val(); }).length === 0;
      $card.find('.hyw-add-cart').toggleClass('is-unavailable', complete);
      if (complete) notice($card, L.unavailable || L.error || '', true);
    }
  });

  /* ---------------- Add to cart ---------------- */

  $(d).on('click', '.hyw-add-cart', function (e) {
    e.preventDefault();
    var $btn = $(this), $card = $btn.closest('.hyw-product');
    if ($btn.hasClass('is-loading') || !$card.length) return;
    var id = parseInt($card.attr('data-product-id'), 10), qty = Math.max(1, parseInt($card.find('.hyw-qty-input').val(), 10) || 1), v = { id: 0, attrs: {} };
    if ($card.attr('data-variable') === '1') {
      v = getVariation($card);
      if (!v || !v.id || (v.match && !(v.match.is_in_stock && v.match.is_purchasable))) {
        var $empty = $card.find('.hyw-attribute').filter(function () { return !$(this).val(); });
        notice($card, $empty.length ? (L.choose || '') : (L.unavailable || L.error || ''), true);
        $empty.first().trigger('focus');
        return;
      }
    }
    $btn.prop('disabled', true).addClass('is-loading').attr('aria-busy', 'true');
    $.post(L.ajaxUrl, { action: 'hyw_add_to_cart', nonce: L.nonce, product_id: id, quantity: qty, variation_id: v.id, variation: v.attrs })
      .done(function (resp) {
        if (resp && resp.fragments) {
          $.each(resp.fragments, function (selector, html) { $(selector).replaceWith(html); });
          $(d.body).trigger('added_to_cart', [resp.fragments, resp.cart_hash, $btn]);
          $btn.addClass('is-added');
          w.setTimeout(function () { $btn.removeClass('is-added'); }, 2200);
          notice($card, L.added || '', false);
        } else if (resp && resp.success) {
          notice($card, L.added || '', false);
        } else {
          notice($card, (resp && resp.data && resp.data.message) || L.error || '', true);
        }
      })
      .fail(function (xhr) {
        var m = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
        notice($card, m || L.error || '', true);
      })
      .always(function () { $btn.prop('disabled', false).removeClass('is-loading').removeAttr('aria-busy'); });
  });

  /* ---------------- Load more ---------------- */

  function loadError($widget, text) {
    $widget.find('.hyw-load-error').remove();
    var $anchor = $widget.find('.hyw-load-wrap, .hyw-load-sentinel').first();
    var $msg = $('<div class="hyw-load-error" role="status"></div>').text(text);
    if ($anchor.length) $msg.insertBefore($anchor); else $widget.append($msg);
  }

  function loadMore($widget) {
    if (!$widget.length || $widget.data('hywLoading') || $widget.data('hywFinished')) return;
    var $cfg = $widget.find('.hyw-load-config').first(), cfg;
    try { cfg = JSON.parse($cfg.text()); } catch (e) { return; }
    if (!cfg) return;
    var $btn = $widget.find('.hyw-load-more'), $target = $widget.find('[data-products-grid]').first();
    if (!$target.length) return;
    $widget.data('hywLoading', true).addClass('is-loading-more');
    if ($btn.data('hywLabel') === undefined) $btn.data('hywLabel', $btn.text());
    $btn.prop('disabled', true).addClass('is-loading').attr('aria-busy', 'true');
    $.post(L.ajaxUrl, { action: 'hyw_load_products', mode: cfg.mode || 'latest', offset: cfg.offset, limit: cfg.limit, settings: JSON.stringify(cfg.settings || {}) })
      .done(function (r) {
        if (!r || !r.success || !r.data) { loadError($widget, L.loadError || L.error || ''); return; }
        var data = r.data, count = parseInt(data.count || 0, 10);
        $widget.find('.hyw-load-error').remove();
        if (data.html) {
          var $new = $($.parseHTML(String(data.html).trim(), d, false)).filter('*');
          $target.append($new);
          paintFavs($target);
          updateSaleTimers();
          if (w.HYW && w.HYW.init) w.HYW.init($widget[0]);
          var hs = $target.closest('[data-hyw-hscroll]')[0];
          if (hs && hs.__hywUpdate) hs.__hywUpdate();
          $(d.body).trigger('hyw_products_loaded', [$new, $widget]);
        }
        cfg.offset = parseInt(cfg.offset, 10) + count;
        $cfg.text(JSON.stringify(cfg));
        if (!data.has_more || !count) {
          $widget.data('hywFinished', true);
          $widget.find('.hyw-load-wrap, .hyw-load-sentinel').remove();
        }
      })
      .fail(function () { loadError($widget, L.loadError || L.error || ''); })
      .always(function () {
        $widget.data('hywLoading', false).removeClass('is-loading-more');
        $btn.removeClass('is-loading').removeAttr('aria-busy').prop('disabled', false);
      });
  }

  $(d).on('click', '.hyw-load-more', function (e) { e.preventDefault(); loadMore($(this).closest('.hyw-widget')); });

  function initAutoLoad(scope) {
    if (!('IntersectionObserver' in w)) return;
    $(scope || d).find('.hyw-load-sentinel').each(function () {
      var node = this;
      if (node.__hywObserved) return;
      node.__hywObserved = true;
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!node.isConnected) { observer.disconnect(); return; }
          if (entry.isIntersecting) loadMore($(node).closest('.hyw-widget'));
        });
      }, { rootMargin: '300px 0px' });
      observer.observe(node);
    });
  }

  function boot(scope) { paintFavs(scope || d); initAutoLoad(scope || d); updateSaleTimers(); }
  $(function () { boot(d); });
  d.documentElement.addEventListener('hyw:ready', function (e) { boot(e.target && e.target.nodeType === 1 ? e.target : d); });
})(jQuery, window, document);
