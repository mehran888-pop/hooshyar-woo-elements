/*!
 * Hooshyar WooCommerce Elements — WooCommerce interactions (jQuery).
 * Countdown, quantity, favourites, variations, AJAX add to cart, load more.
 * Layout / carousel / animation logic lives in hyw-core.js.
 */
(function ($, w, d) {
  'use strict';

  // Version of this file; the page compares it with the installed plugin version (see HYW_Plugin::print_asset_guard).
  w.HYWElementsJS = '2.0.9';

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
    var $i = $(this), max = parseInt($i.attr('max'), 10) || Infinity, v = Math.max(1, Math.min(max, parseInt($i.val(), 10) || 1));
    $i.val(v);
    // WooCommerce's own button reads the amount from its data-quantity attribute (and from the link when AJAX is off).
    $i.closest('.hyw-product').find('.hyw-add-cart[data-hyw-native]').each(function () {
      var $b = $(this), href = String($b.attr('href') || '');
      $b.attr('data-quantity', v).data('quantity', v);
      if (href.indexOf('add-to-cart=') > -1) $b.attr('href', href.replace(/([?&])quantity=\d+/, '').replace(/[?&]$/, '') + (v > 1 ? '&quantity=' + v : ''));
    });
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

  function buyable(v) { return !!(v && v.is_in_stock && v.is_purchasable); }

  /**
   * A value that no in-stock variation offers cannot be chosen. Each value is checked against the values
   * already picked for the other attributes, so with "colour: red" chosen only the sizes red is in stock in
   * stay selectable. A choice that became impossible is cleared.
   */
  function refreshOptions($card) {
    var vars = cardVariations($card), $fields = $card.find('.hyw-attribute'), pass, changed;
    if (!$fields.length) return;
    for (pass = 0; pass <= $fields.length; pass++) {
      changed = false;
      $fields.each(function () {
        var sel = this, field = sel.getAttribute('data-attribute'), others = {};
        $fields.each(function () { if (this !== sel && this.value) others[this.getAttribute('data-attribute')] = this.value; });
        Array.prototype.forEach.call(sel.options, function (opt) {
          if (!opt.value) return;
          if (opt.getAttribute('data-label') === null) opt.setAttribute('data-label', opt.textContent);
          var ok = vars.some(function (v) {
            if (!buyable(v)) return false;
            var a = v.attributes || {};
            if (a[field] && a[field] !== opt.value) return false;
            return Object.keys(others).every(function (k) { return !a[k] || a[k] === others[k]; });
          });
          var label = opt.getAttribute('data-label') + (ok ? '' : ' — ' + (L.outOfStock || ''));
          opt.disabled = !ok;
          if (opt.textContent !== label) opt.textContent = label;
        });
        if (sel.value && sel.options[sel.selectedIndex] && sel.options[sel.selectedIndex].disabled) { sel.value = ''; changed = true; }
      });
      if (!changed) break;
    }
  }

  /** Stock of the chosen variation, written under the buy button, and the quantity limit that goes with it. */
  function showVariationStock($card, match) {
    var $line = $card.find('.hyw-variation-stock').first(), $qty = $card.find('.hyw-qty-input').first(), text = '', out = false;
    if (match) {
      out = !buyable(match);
      if (out) text = L.outOfStock || '';
      else if (match.backorder) text = L.backorder || '';
      else if (typeof match.stock === 'number' && match.stock > 0) text = (L.stockQty || '%s').replace('%s', String(match.stock));
      else text = L.inStock || '';
    }
    if ($line.length) $line.text(text).toggleClass('is-visible', !!text).toggleClass('is-out', out);
    if ($qty.length) {
      if ($qty.data('hywMax') === undefined) $qty.data('hywMax', $qty.attr('max') || '');
      var max = match && match.max_qty ? String(match.max_qty) : $qty.data('hywMax');
      if (max) $qty.attr('max', max); else $qty.removeAttr('max');
      if (max && parseInt($qty.val(), 10) > parseInt(max, 10)) $qty.val(max).trigger('change');
    }
  }

  $(d).on('change', '.hyw-attribute', function () {
    var $card = $(this).closest('.hyw-product'), $price = $card.find('[data-price-wrap]').first();
    refreshOptions($card);
    var v = getVariation($card);
    showVariationStock($card, v && v.match ? v.match : null);
    if ($price.length && $price.data('hywOriginal') === undefined) $price.data('hywOriginal', $price.html());
    if (v && v.match) {
      if ($price.length && v.match.price_html) $price.html(v.match.price_html);
      var canBuy = buyable(v.match);
      $card.find('.hyw-add-cart').toggleClass('is-unavailable', !canBuy);
      if (!canBuy) notice($card, L.unavailable || L.error || '', true);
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
    var $btn = $(this), $card = $btn.closest('.hyw-product');
    // A WooCommerce-native button: WooCommerce's own script adds the product and the theme shows its effect,
    // so there is nothing to do here. When that script is not on the page (AJAX add to cart switched off in
    // WooCommerce, or the script removed by the theme or an optimiser) the product is added from here
    // instead, without leaving the page, and the same WooCommerce events are fired.
    var wcScript = !!w.wc_add_to_cart_params;
    if ($btn.is('[data-hyw-native]') && wcScript) return;
    e.preventDefault();
    if ($btn.hasClass('is-loading') || !$card.length) return;
    var themeEffect = $card.attr('data-cart-effect') === 'theme';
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
    // "After adding" setting of the widget: go to the cart / checkout as soon as the product is in the cart.
    var go = $card.attr('data-after-add'), goUrl = go === 'checkout' ? L.checkoutUrl : (go === 'cart' ? L.cartUrl : ''), leaving = false;
    var payload = { action: 'hyw_add_to_cart', nonce: L.nonce, product_id: id, quantity: qty, variation_id: v.id, variation: v.attrs };
    // Inside the Elementor editor the preview stays where it is.
    if (d.body.classList.contains('elementor-editor-active') || (w.elementorFrontend && w.elementorFrontend.isEditMode && w.elementorFrontend.isEditMode())) goUrl = '';
    if (goUrl) payload.after = go;
    $btn.prop('disabled', true).addClass('is-loading').attr('aria-busy', 'true');
    // The same events WooCommerce fires, so a theme's cart effect also runs for products added from here.
    $(d.body).trigger('adding_to_cart', [$btn, payload]);
    $.post(L.ajaxUrl, payload)
      .done(function (resp) {
        if (resp && resp.fragments) {
          $.each(resp.fragments, function (selector, html) { $(selector).replaceWith(html); });
          // WooCommerce's script announces the new cart contents itself on "added_to_cart"; without it, do it here.
          if (!wcScript) $(d.body).trigger('wc_fragments_loaded');
          $(d.body).trigger('added_to_cart', [resp.fragments, resp.cart_hash, $btn]);
          if (goUrl) { leaving = true; w.location.assign(goUrl); return; }
          if (themeEffect) {
            $btn.addClass('added');
            // WooCommerce's script adds its "view cart" link on the event above; without it, say it here.
            if (!wcScript) notice($card, L.added || '', false);
            else $card.find('.hyw-feedback').removeClass('is-visible is-error').text(''); // e.g. an earlier "choose the options first"
            return;
          }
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
      // While the browser is on its way to the cart the button stays busy, so it cannot be pressed twice.
      .always(function () { if (!leaving) $btn.prop('disabled', false).removeClass('is-loading').removeAttr('aria-busy'); });
  });

  // Back from the cart page: a page the browser kept in memory must not show the button still busy.
  w.addEventListener('pageshow', function (e) {
    if (e.persisted) $('.hyw-add-cart.is-loading').prop('disabled', false).removeClass('is-loading').removeAttr('aria-busy');
  });

  /* ---------------- Second image on hover ---------------- */

  // The alternative picture is downloaded the first time a pointer enters the card, then swapped by CSS.
  $(d).on('mouseenter focusin', '.hyw-product', function () {
    $(this).find('img.hyw-product-img-alt[data-hyw-src]').each(function () {
      var img = this, src = img.getAttribute('data-hyw-src'), set = img.getAttribute('data-hyw-srcset');
      img.removeAttribute('data-hyw-src');
      img.removeAttribute('data-hyw-srcset');
      img.onload = function () { img.classList.add('is-ready'); };
      if (set) img.srcset = set;
      img.src = src;
      if (img.complete && img.naturalWidth) img.classList.add('is-ready');
    });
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
          initVariations($new);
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

  function initVariations(scope) { $(scope || d).find('.hyw-product[data-variable="1"]').addBack('.hyw-product[data-variable="1"]').each(function () {
      var $card = $(this), $picked = $card.find('.hyw-attribute').filter(function () { return !!this.value; });
      // A choice the browser restored (back button, reload) gets its price and stock line like a fresh one.
      if ($picked.length) $picked.first().trigger('change'); else refreshOptions($card);
    });
  }
  function boot(scope) { paintFavs(scope || d); initVariations(scope || d); initAutoLoad(scope || d); updateSaleTimers(); }
  $(function () { boot(d); });
  d.documentElement.addEventListener('hyw:ready', function (e) { boot(e.target && e.target.nodeType === 1 ? e.target : d); });
})(jQuery, window, document);
