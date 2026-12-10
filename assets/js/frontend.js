(function ($) {
    'use strict';

    var config = window.HYWElements || {};
    var carouselInstances = [];
    var rtlScrollTypeCache = null;

    function updateSaleTimers(root) {
        var $root = root ? $(root) : $(document);
        var now = Math.floor(Date.now() / 1000);

        $root.find('.hyw-sale-countdown[data-sale-end]').addBack('.hyw-sale-countdown[data-sale-end]').each(function () {
            var $timer = $(this);
            var end = parseInt($timer.attr('data-sale-end'), 10);
            var left = end - now;
            if (!end || left <= 0) {
                $timer.text('تخفیف به پایان رسید');
                return;
            }

            var days = Math.floor(left / 86400);
            var hours = Math.floor((left % 86400) / 3600);
            var minutes = Math.floor((left % 3600) / 60);
            var seconds = left % 60;
            var pad = function (value) { return String(value).padStart(2, '0'); };
            var time = (days ? days + ' روز ' : '') + pad(hours) + ':' + pad(minutes) + ':' + pad(seconds);
            $timer.find('b').text(time);
        });
    }

    updateSaleTimers(document);
    window.setInterval(function () { updateSaleTimers(document); }, 1000);

    function getVariation($card) {
        var variations = [];
        try {
            variations = JSON.parse($card.attr('data-variations') || '[]');
        } catch (error) {
            variations = [];
        }

        var attributes = {};
        $card.find('.hyw-attribute').each(function () {
            attributes[$(this).attr('data-attribute')] = $(this).val();
        });
        var keys = Object.keys(attributes);
        if (!keys.length) {
            return { id: 0, attributes: {} };
        }
        if (keys.some(function (key) { return !attributes[key]; })) {
            return null;
        }

        var match = variations.find(function (variation) {
            var values = variation.attributes || {};
            return keys.every(function (key) {
                return !values[key] || values[key] === attributes[key];
            });
        });
        return match
            ? {
                id: parseInt(match.variation_id, 10) || 0,
                attributes: attributes,
                price_html: match.price_html || '',
                image: match.image || '',
                is_available: !!(match.is_in_stock && match.is_purchasable)
            }
            : null;
    }

    function showNotice($target, message, isError) {
        var $notice = $target.find('.hyw-feedback').first();
        if (!$notice.length) {
            $notice = $('<div class="hyw-feedback" role="status" aria-live="polite"></div>').appendTo($target);
        }
        $notice.text(message).toggleClass('is-error', !!isError).addClass('is-visible');
        window.setTimeout(function () { $notice.removeClass('is-visible'); }, 3200);
    }

    function sendAddToCart($button, $container, productId, quantity, variation) {
        if (!config.ajaxUrl) {
            showNotice($container, config.error || 'افزودن محصول انجام نشد. دوباره تلاش کنید.', true);
            return;
        }
        $button.prop('disabled', true).addClass('is-loading');
        $.post(config.ajaxUrl, {
            action: 'hyw_add_to_cart',
            nonce: config.nonce,
            product_id: productId,
            quantity: quantity,
            variation_id: variation.id || 0,
            variation: variation.attributes || {}
        }).done(function (response) {
            if (response && response.fragments) {
                $.each(response.fragments, function (selector, html) {
                    $(selector).replaceWith(html);
                });
                $(document.body).trigger('added_to_cart', [response.fragments, response.cart_hash, $button]);
                showNotice($container, config.added || 'به سبد خرید اضافه شد', false);
            } else if (response && response.success) {
                showNotice($container, config.added || 'به سبد خرید اضافه شد', false);
            } else {
                var message = response && response.data && response.data.message;
                showNotice($container, message || config.error || 'افزودن محصول انجام نشد. دوباره تلاش کنید.', true);
            }
        }).fail(function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
            showNotice($container, message || config.error || 'افزودن محصول انجام نشد. دوباره تلاش کنید.', true);
        }).always(function () {
            $button.prop('disabled', false).removeClass('is-loading');
        });
    }


    function updateVariationDisplay($context) {
        if (!$context || !$context.length) {
            return;
        }
        var variation = getVariation($context);
        var $price = $context.find('[data-price-wrap]').first();
        var $image = $context.find('.hyw-product-image-primary, .hyw-quick-view-image').first();
        if ($price.length) {
            var defaultPrice = $price.attr('data-default-price') || '';
            $price.html(variation && variation.price_html ? variation.price_html : defaultPrice);
        }
        if ($image.length) {
            var defaultImage = $image.attr('data-default-src') || $image.attr('src') || '';
            var variationImage = variation && variation.image ? variation.image : '';
            if ($image.hasClass('hyw-product-image-primary')) {
                if (variationImage) {
                    $image.attr('data-variant-src', variationImage);
                } else {
                    $image.removeAttr('data-variant-src');
                }
                var $gallery = $image.closest('.hyw-product-image');
                setGalleryImageState($gallery[0], $gallery.is(':hover'));
            } else {
                $image.attr('src', variationImage || defaultImage);
            }
        }
        var $stock = $context.find('.hyw-quick-view-stock').first();
        if ($stock.length) {
            var baseStock = $stock.attr('data-default-stock') || '';
            var unavailable = !!(variation && !variation.is_available);
            $stock.text(unavailable ? 'ترکیب انتخاب‌شده موجود نیست.' : baseStock)
                .toggleClass('is-out-of-stock', unavailable || $stock.attr('data-in-stock') === '0');
        }
    }

    $(document).on('click', '.hyw-qty-plus', function () {
        var $input = $(this).siblings('input');
        $input.val(Math.max(1, (parseInt($input.val(), 10) || 1) + 1)).trigger('change');
    });

    $(document).on('click', '.hyw-qty-minus', function () {
        var $input = $(this).siblings('input');
        $input.val(Math.max(1, (parseInt($input.val(), 10) || 1) - 1)).trigger('change');
    });

    $(document).on('click', '.hyw-fav', function () {
        var $button = $(this);
        $button.toggleClass('is-active');
        $button.text($button.hasClass('is-active') ? '♥' : '♡');
        $button.attr('aria-pressed', $button.hasClass('is-active') ? 'true' : 'false');
    });

    function setGalleryImageState(wrapper, isHover) {
        if (!wrapper) {
            return;
        }
        var $wrapper = $(wrapper);
        var $image = $wrapper.find('.hyw-product-image-primary').first();
        if (!$image.length) {
            return;
        }
        var hoverImage = $image.attr('data-hover-src') || '';
        var variationImage = $image.attr('data-variant-src') || '';
        var defaultImage = $image.attr('data-default-src') || '';
        var isShowingHover = !!(isHover && hoverImage);
        var nextImage = isShowingHover ? hoverImage : (variationImage || defaultImage);
        $wrapper.toggleClass('is-hovering', isShowingHover);
        if (nextImage && $image.attr('src') !== nextImage) {
            $image.attr('src', nextImage);
        }
    }

    $(document).on('mouseenter', '.hyw-product-image.has-hover-image', function () {
        setGalleryImageState(this, true);
    });
    $(document).on('mouseleave', '.hyw-product-image.has-hover-image', function () {
        setGalleryImageState(this, false);
    });
    $(document).on('focusin', '.hyw-product-image.has-hover-image', function () {
        setGalleryImageState(this, true);
    });
    $(document).on('focusout', '.hyw-product-image.has-hover-image', function (event) {
        if (!event.relatedTarget || !this.contains(event.relatedTarget)) {
            setGalleryImageState(this, false);
        }
    });

    $(document).on('change', '.hyw-attribute', function () {
        updateVariationDisplay($(this).closest('.hyw-product, .hyw-quick-view-dialog'));
    });

    $(document).on('click', '.hyw-add-cart[data-hyw-add-to-cart], .hyw-quick-view-add-cart[data-hyw-add-to-cart]', function () {
        var $button = $(this);
        var $context = $button.closest('.hyw-product, .hyw-quick-view-dialog');
        var productId = parseInt($context.attr('data-product-id'), 10) || 0;
        var quantity = Math.max(1, parseInt($context.find('.hyw-qty-input').val(), 10) || 1);
        var isVariable = String($context.attr('data-variable')) === '1';
        var variation = { id: 0, attributes: {} };

        if (isVariable) {
            variation = getVariation($context);
            if (!variation || !variation.id) {
                showNotice($context, config.choose || 'ابتدا ویژگی‌های محصول را انتخاب کنید.', true);
                return;
            }
            if (!variation.is_available) {
                showNotice($context, 'ترکیب انتخاب‌شده در حال حاضر قابل خرید نیست.', true);
                return;
            }
        }
        if (!productId) {
            showNotice($context, config.error || 'افزودن محصول انجام نشد. دوباره تلاش کنید.', true);
            return;
        }
        sendAddToCart($button, $context, productId, quantity, variation);
    });

    function closeQuickView() {
        var $modal = $('.hyw-quick-view-modal').last();
        var trigger = $modal.data('hyw-trigger');
        $('.hyw-quick-view-modal').remove();
        $(document).off('.hywquickview');
        if (trigger) {
            $(trigger).attr('aria-expanded', 'false');
        }
        if (!$('.hyw-story-modal').length) {
            $('body').removeClass('hyw-modal-open');
        }
        if (trigger && document.documentElement.contains(trigger)) {
            trigger.focus();
        }
    }

    function openQuickView($trigger) {
        var $card = $trigger.closest('.hyw-product');
        var data = {};
        try {
            data = JSON.parse($card.find('.hyw-product-quick-data').first().text() || '{}');
        } catch (error) {
            data = {};
        }
        if (!data.product_id) {
            return;
        }
        var variations = [];
        try {
            variations = JSON.parse($card.attr('data-variations') || '[]');
        } catch (error) {
            variations = [];
        }

        closeQuickView();
        var layout = data.layout === 'stacked' ? 'stacked' : 'split';
        var $modal = $('<div class="hyw-quick-view-modal"><section class="hyw-quick-view-dialog"><button type="button" class="hyw-quick-view-close" aria-label="بستن">×</button><div class="hyw-quick-view-media"><img class="hyw-quick-view-image" alt=""></div><div class="hyw-quick-view-body"><h2 class="hyw-quick-view-title"></h2><div class="hyw-price" data-price-wrap></div><div class="hyw-quick-view-description"></div><dl class="hyw-quick-view-specs"></dl><div class="hyw-quick-view-attributes hyw-attributes"></div><p class="hyw-quick-view-stock" aria-live="polite"></p><div class="hyw-quick-view-actions"></div><div class="hyw-feedback" role="status" aria-live="polite"></div></div></section></div>');
        var $dialog = $modal.find('.hyw-quick-view-dialog');
        var cardStyle = window.getComputedStyle($card[0]);
        var accent = cardStyle.getPropertyValue('--hyw-accent').trim();
        $dialog.css({ fontFamily: cardStyle.fontFamily, color: cardStyle.color });
        if (accent) {
            $dialog[0].style.setProperty('--hyw-accent', accent);
        }
        $dialog.addClass('hyw-quick-view-layout-' + layout)
            .attr({
                role: 'dialog',
                'aria-modal': 'true',
                'aria-label': data.title || 'مشاهده سریع محصول',
                'data-product-id': data.product_id,
                'data-variable': data.is_variable ? '1' : '0',
                'data-variations': JSON.stringify(variations)
            });
        $modal.data('hyw-trigger', $trigger[0]);
        $trigger.attr('aria-expanded', 'true');
        $modal.find('.hyw-quick-view-image').attr({
            src: data.image || '',
            alt: data.title || '',
            'data-default-src': data.image || ''
        });
        $modal.find('.hyw-quick-view-title').text(data.title || '');
        var $price = $modal.find('[data-price-wrap]');
        $price.attr('data-default-price', data.price_html || '').html(data.price_html || '');

        var $description = $modal.find('.hyw-quick-view-description');
        if (data.description) {
            $description.html(data.description);
        } else {
            $description.remove();
        }

        var $specs = $modal.find('.hyw-quick-view-specs');
        (data.specs || []).forEach(function (spec) {
            var $row = $('<div class="hyw-quick-view-spec"></div>');
            $('<dt></dt>').text(spec.label || '').appendTo($row);
            $('<dd></dd>').text(spec.value || '').appendTo($row);
            $row.appendTo($specs);
        });
        if (!$specs.children().length) {
            $specs.remove();
        }

        var $attributes = $modal.find('.hyw-quick-view-attributes');
        (data.attributes || []).forEach(function (attribute, index) {
            var $label = $('<label class="hyw-quick-view-attribute"></label>').text(attribute.label || 'ویژگی');
            var $select = $('<select class="hyw-attribute"></select>')
                .attr('data-attribute', attribute.name || '')
                .attr('aria-label', attribute.label || 'ویژگی')
                .attr('id', 'hyw-quick-view-attribute-' + data.product_id + '-' + index);
            $('<option></option>').val('').text('انتخاب ' + (attribute.label || 'ویژگی')).appendTo($select);
            (attribute.options || []).forEach(function (option) {
                $('<option></option>').val(option.value).text(option.label || option.value).appendTo($select);
            });
            $label.attr('for', $select.attr('id'));
            $attributes.append($label, $select);
        });
        if (!$attributes.children().length) {
            $attributes.remove();
        }

        var $stock = $modal.find('.hyw-quick-view-stock');
        $stock.text(data.stock_text || '')
            .attr('data-default-stock', data.stock_text || '')
            .attr('data-in-stock', data.in_stock ? '1' : '0')
            .toggleClass('is-out-of-stock', !data.in_stock);
        var $actions = $modal.find('.hyw-quick-view-actions');
        var canAddToCart = data.is_purchasable && data.in_stock && !data.is_external && !data.is_grouped;
        if (canAddToCart && (!data.is_variable || (data.attributes || []).length)) {
            var $quantity = $('<div class="hyw-qty"><button type="button" class="hyw-qty-minus" aria-label="کاهش تعداد">−</button><input type="number" class="hyw-qty-input" min="1" value="1" inputmode="numeric" aria-label="تعداد"><button type="button" class="hyw-qty-plus" aria-label="افزایش تعداد">+</button></div>');
            var $addButton = $('<button type="button" class="hyw-add-cart hyw-quick-view-add-cart" data-hyw-add-to-cart></button>');
            $addButton.append('<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>');
            $('<span></span>').text(data.button_text || 'افزودن به سبد خرید').appendTo($addButton);
            $actions.append($quantity, $addButton);
        } else if ((data.is_external || data.is_grouped) && data.in_stock && data.is_purchasable) {
            $('<a class="hyw-quick-view-buy-link"></a>').attr('href', data.buy_url || data.url || '#').text(data.product_link_text || 'مشاهده محصول و خرید').appendTo($actions);
        } else {
            $('<span class="hyw-quick-view-unavailable"></span>').text(data.in_stock ? 'این محصول در حال حاضر قابل خرید نیست.' : 'این محصول ناموجود است.').appendTo($actions);
        }

        $('<a class="hyw-quick-view-product-link"></a>')
            .attr('href', data.url || '#')
            .text(data.product_link_text || 'مشاهده صفحه محصول')
            .appendTo($modal.find('.hyw-quick-view-body'));
        $('body').append($modal).addClass('hyw-modal-open');
        $modal.find('.hyw-quick-view-close').trigger('focus');
        $modal.on('click', '.hyw-quick-view-close', closeQuickView);
        $modal.on('click', function (event) {
            if (event.target === this) {
                closeQuickView();
            }
        });
        $(document).on('keydown.hywquickview', function (event) {
            if (event.key === 'Escape') {
                closeQuickView();
                return;
            }
            if (event.key === 'Tab') {
                var $focusable = $modal.find('button:not(:disabled), a[href], select, input').filter(':visible');
                if (!$focusable.length) {
                    return;
                }
                var first = $focusable[0];
                var last = $focusable[$focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    }

    $(document).on('click', '[data-hyw-quick-view]', function () {
        openQuickView($(this));
    });

    $(document).on('click', '.hyw-load-more', function () {
        loadMore($(this).closest('.hyw-widget'));
    });

    function loadMore($widget) {
        if ($widget.data('loading') || $widget.data('finished')) {
            return;
        }

        var $config = $widget.find('.hyw-load-config').first();
        var request = {};
        try {
            request = JSON.parse($config.text());
        } catch (error) {
            return;
        }

        var $button = $widget.find('.hyw-load-more').first();
        var $track = $widget.find('[data-products-grid]').first();
        if (!request.nonce || !config.ajaxUrl || !$track.length) {
            return;
        }

        $widget.data('loading', true);
        $button.prop('disabled', true).addClass('is-loading').attr('aria-busy', 'true');

        $.post(config.ajaxUrl, {
            action: 'hyw_load_products',
            nonce: request.nonce,
            mode: request.mode || 'latest',
            offset: request.offset,
            limit: request.limit,
            settings: request.settings || {}
        }).done(function (response) {
            if (!response || !response.success || !response.data) {
                insertLoadError($track, 'بارگذاری محصولات انجام نشد. دوباره تلاش کنید.');
                return;
            }

            var data = response.data;
            if (data.html) {
                $widget.find('.hyw-load-error').remove();
                $track.append(data.html);
                updateSaleTimers($track[0]);
                refreshCarousels($widget[0]);
            }
            request.offset += parseInt(data.count || 0, 10);
            $config.text(JSON.stringify(request));

            if (!data.has_more || !data.count) {
                $widget.data('finished', true);
                $button.text('همه محصولات نمایش داده شدند').prop('disabled', true);
                $widget.find('.hyw-load-sentinel').remove();
            }
        }).fail(function () {
            insertLoadError($track, 'ارتباط با سرور برقرار نشد. دوباره تلاش کنید.');
        }).always(function () {
            $widget.data('loading', false);
            $button.removeClass('is-loading').removeAttr('aria-busy');
            if (!$widget.data('finished')) {
                $button.prop('disabled', false);
            }
        });
    }

    function insertLoadError($track, message) {
        $track.closest('.hyw-widget').find('.hyw-load-error').remove();
        var $target = $track.closest('.hyw-carousel');
        if (!$target.length) {
            $target = $track;
        }
        $('<div class="hyw-load-error is-visible" role="status"></div>').text(message).insertAfter($target);
    }

    function initAutoLoad(root) {
        if (!('IntersectionObserver' in window)) {
            return;
        }
        var scope = root || document;
        var sentinels = [];
        if (scope.matches && scope.matches('.hyw-load-sentinel')) {
            sentinels.push(scope);
        }
        if (scope.querySelectorAll) {
            sentinels = sentinels.concat(Array.prototype.slice.call(scope.querySelectorAll('.hyw-load-sentinel')));
        }

        sentinels.forEach(function (node) {
            if (node.dataset.hywObserved) {
                return;
            }
            node.dataset.hywObserved = '1';
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        loadMore($(entry.target).closest('.hyw-widget'));
                    }
                });
            }, { rootMargin: '300px 0px' });
            observer.observe(node);
        });
    }

    function getRTLScrollType() {
        if (rtlScrollTypeCache) {
            return rtlScrollTypeCache;
        }
        if (!document.body) {
            return 'negative';
        }

        var outer = document.createElement('div');
        var inner = document.createElement('div');
        outer.dir = 'rtl';
        outer.style.cssText = 'position:absolute;top:-1000px;width:8px;height:8px;overflow:scroll;visibility:hidden;';
        inner.style.cssText = 'width:16px;height:1px;';
        outer.appendChild(inner);
        document.body.appendChild(outer);

        if (outer.scrollLeft > 0) {
            rtlScrollTypeCache = 'default';
        } else {
            outer.scrollLeft = 1;
            rtlScrollTypeCache = outer.scrollLeft === 0 ? 'negative' : 'reverse';
        }
        outer.remove();
        return rtlScrollTypeCache;
    }

    function isRTL(track) {
        return window.getComputedStyle(track).direction === 'rtl';
    }

    function getLogicalScroll(track) {
        var max = Math.max(0, track.scrollWidth - track.clientWidth);
        if (!isRTL(track)) {
            return Math.max(0, Math.min(max, track.scrollLeft));
        }
        var type = getRTLScrollType();
        if (type === 'negative') {
            return Math.max(0, Math.min(max, -track.scrollLeft));
        }
        if (type === 'reverse') {
            return Math.max(0, Math.min(max, track.scrollLeft));
        }
        return Math.max(0, Math.min(max, max - track.scrollLeft));
    }

    function setLogicalScroll(track, position, behavior) {
        var max = Math.max(0, track.scrollWidth - track.clientWidth);
        var logical = Math.max(0, Math.min(max, position));
        var raw = logical;
        if (isRTL(track)) {
            var type = getRTLScrollType();
            if (type === 'negative') {
                raw = -logical;
            } else if (type === 'default') {
                raw = max - logical;
            }
        }
        if (typeof track.scrollTo === 'function') {
            track.scrollTo({ left: raw, behavior: behavior || 'smooth' });
        } else {
            track.scrollLeft = raw;
        }
    }

    function getCarouselTrack(wrapper) {
        return wrapper.querySelector('[data-carousel-track]');
    }

    function getCarouselItems(track) {
        return Array.prototype.filter.call(track.children, function (child) {
            return child.matches('.hyw-product, .hyw-story, .hyw-post-card, .hyw-brand');
        });
    }

    function getCarouselItemRect(item) {
        var rect = item.getBoundingClientRect();
        var width = item.offsetWidth || rect.width;
        var center = (rect.left + rect.right) / 2;
        return { left: center - width / 2, right: center + width / 2, width: width, center: center };
    }

    function getVisibleCount(track, items) {
        if (!items.length) {
            return 1;
        }
        var itemWidth = items[0].offsetWidth || items[0].getBoundingClientRect().width;
        if (!itemWidth) {
            return 1;
        }
        var styles = window.getComputedStyle(track);
        var gap = parseFloat(styles.columnGap || styles.gap || 0) || 0;
        return Math.max(1, Math.floor((track.clientWidth + gap + 1) / (itemWidth + gap)));
    }

    function getCurrentIndex(track, items) {
        if (!items.length) {
            return 0;
        }
        var trackRect = track.getBoundingClientRect();
        var rtl = isRTL(track);
        var closest = 0;
        var closestDistance = Infinity;
        items.forEach(function (item, index) {
            var itemRect = getCarouselItemRect(item);
            var distance = rtl ? Math.abs(trackRect.right - itemRect.right) : Math.abs(itemRect.left - trackRect.left);
            if (distance < closestDistance) {
                closestDistance = distance;
                closest = index;
            }
        });
        return closest;
    }

    function updateCarouselEffect(wrapper, track, items) {
        var effect = wrapper.dataset.effect || 'coverflow';
        var effectClasses = ['is-3d-active', 'is-3d-left', 'is-3d-right', 'is-3d-far-left', 'is-3d-far-right'];
        items.forEach(function (item) {
            effectClasses.forEach(function (className) { item.classList.remove(className); });
        });
        if (effect === 'slide' || !items.length) {
            return;
        }

        var trackRect = track.getBoundingClientRect();
        var viewportCenter = (trackRect.left + trackRect.right) / 2;
        var activeIndex = 0;
        var closestDistance = Infinity;
        var itemRects = [];
        items.forEach(function (item, index) {
            var rect = getCarouselItemRect(item);
            var distance = Math.abs(rect.center - viewportCenter);
            if (distance < closestDistance) {
                closestDistance = distance;
                activeIndex = index;
            }
            itemRects.push(rect);
        });
        var activeWidth = itemRects[activeIndex] ? itemRects[activeIndex].width : 1;
        if (!activeWidth) {
            activeWidth = 1;
        }

        items.forEach(function (item, index) {
            if (index === activeIndex) {
                item.classList.add('is-3d-active');
                return;
            }
            var delta = itemRects[index].center - viewportCenter;
            var far = Math.abs(delta) > activeWidth * 1.35;
            item.classList.add(delta < 0
                ? (far ? 'is-3d-far-left' : 'is-3d-left')
                : (far ? 'is-3d-far-right' : 'is-3d-right'));
        });
    }

    function getPageStarts(itemCount, visibleCount, pageMode) {
        var maxStart = Math.max(0, itemCount - visibleCount);
        var starts = [];
        var step = pageMode ? visibleCount : 1;
        for (var index = 0; index <= maxStart; index += step) {
            starts.push(index);
        }
        if (starts.length && starts[starts.length - 1] !== maxStart) {
            starts.push(maxStart);
        }
        return starts.length ? starts : [0];
    }

    function scrollToIndex(track, items, index, wrapper) {
        if (!items[index]) {
            return;
        }
        var trackRect = track.getBoundingClientRect();
        var itemRect = getCarouselItemRect(items[index]);
        var delta = isRTL(track) ? trackRect.right - itemRect.right : itemRect.left - trackRect.left;
        var startPosition = getLogicalScroll(track);
        var targetPosition = startPosition + delta;
        var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var duration = wrapper ? Math.max(150, parseInt(wrapper.dataset.transitionSpeed, 10) || 450) : 450;

        if (track._hywScrollAnimation) {
            window.cancelAnimationFrame(track._hywScrollAnimation);
            track._hywScrollAnimation = null;
        }
        if (reducedMotion || duration <= 0 || Math.abs(targetPosition - startPosition) < 1) {
            setLogicalScroll(track, targetPosition, 'auto');
            return;
        }

        var startTime = null;
        function animateScroll(timestamp) {
            if (startTime === null) {
                startTime = timestamp;
            }
            var progress = Math.min(1, (timestamp - startTime) / duration);
            var eased = 1 - Math.pow(1 - progress, 3);
            setLogicalScroll(track, startPosition + (targetPosition - startPosition) * eased, 'auto');
            if (progress < 1) {
                track._hywScrollAnimation = window.requestAnimationFrame(animateScroll);
            } else {
                track._hywScrollAnimation = null;
            }
        }
        track._hywScrollAnimation = window.requestAnimationFrame(animateScroll);
    }

    function updateCarousel(wrapper) {
        var track = getCarouselTrack(wrapper);
        if (!track) {
            return;
        }
        var items = getCarouselItems(track);
        var rtl = isRTL(track);
        wrapper.classList.toggle('hyw-carousel--rtl', rtl);
        wrapper.classList.toggle('hyw-carousel--ltr', !rtl);
        var visibleCount = getVisibleCount(track, items);
        var current = getCurrentIndex(track, items);
        updateCarouselEffect(wrapper, track, items);
        var pageMode = wrapper.dataset.step === 'page';
        var pageStarts = getPageStarts(items.length, visibleCount, pageMode);
        // Flex-basis fixes each card's layout width; measuring scrollWidth here is unreliable
        // because transformed 3D cards can enlarge the scrollable overflow box.
        var hasOverflow = items.length > visibleCount;
        var loop = wrapper.dataset.loop === '1';

        Array.prototype.forEach.call(wrapper.querySelectorAll('.hyw-carousel-controls'), function (controls) {
            controls.hidden = !hasOverflow;
            Array.prototype.forEach.call(controls.querySelectorAll('.hyw-carousel-prev'), function (button) {
                button.disabled = !loop && current <= 0;
            });
            Array.prototype.forEach.call(controls.querySelectorAll('.hyw-carousel-next'), function (button) {
                button.disabled = !loop && current >= Math.max(0, items.length - visibleCount);
            });
        });

        var dots = wrapper.querySelector('.hyw-carousel-dots');
        if (dots) {
            dots.hidden = !hasOverflow;
            while (dots.children.length > pageStarts.length) {
                dots.removeChild(dots.lastChild);
            }
            while (dots.children.length < pageStarts.length) {
                var dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'hyw-carousel-dot';
                dots.appendChild(dot);
            }
            var activePage = 0;
            pageStarts.forEach(function (start, index) {
                if (start <= current) {
                    activePage = index;
                }
            });
            Array.prototype.forEach.call(dots.children, function (dot, index) {
                dot.dataset.slideIndex = pageStarts[index];
                dot.setAttribute('aria-label', 'رفتن به بخش ' + (index + 1));
                dot.setAttribute('aria-current', index === activePage ? 'true' : 'false');
                dot.classList.toggle('is-active', index === activePage);
            });
        }

        wrapper._hywCarouselState = {
            track: track,
            items: items,
            visibleCount: visibleCount,
            pageStarts: pageStarts,
            hasOverflow: hasOverflow,
            pageMode: pageMode,
            loop: loop
        };
    }

    function moveCarousel(wrapper, direction) {
        updateCarousel(wrapper);
        var state = wrapper._hywCarouselState;
        if (!state || !state.hasOverflow) {
            return false;
        }

        var current = getCurrentIndex(state.track, state.items);
        var currentPage = 0;
        state.pageStarts.forEach(function (start, index) {
            if (start <= current) {
                currentPage = index;
            }
        });

        var target;
        if (state.pageMode) {
            var nextPage = currentPage + (direction === 'next' ? 1 : -1);
            if (nextPage < 0 || nextPage >= state.pageStarts.length) {
                if (!state.loop) {
                    return false;
                }
                nextPage = direction === 'next' ? 0 : state.pageStarts.length - 1;
            }
            target = state.pageStarts[nextPage];
        } else {
            target = current + (direction === 'next' ? 1 : -1);
            var maxStart = Math.max(0, state.items.length - state.visibleCount);
            if (target < 0 || target > maxStart) {
                if (!state.loop) {
                    target = Math.max(0, Math.min(maxStart, target));
                } else {
                    target = direction === 'next' ? 0 : maxStart;
                }
            }
        }

        if (target === current) {
            return false;
        }
        scrollToIndex(state.track, state.items, target, wrapper);
        return true;
    }

    function ensureAutoplay(wrapper) {
        var state = wrapper._hywCarouselState;
        if (!state || !state.hasOverflow || wrapper.dataset.autoplay !== '1' || wrapper._hywAutoplayTimer) {
            return;
        }
        var delay = Math.max(1500, parseInt(wrapper.dataset.speed, 10) || 4500);
        wrapper._hywAutoplayTimer = window.setInterval(function () {
            if (wrapper._hywPaused || document.hidden) {
                return;
            }
            if (!moveCarousel(wrapper, 'next') && !state.loop) {
                window.clearInterval(wrapper._hywAutoplayTimer);
                wrapper._hywAutoplayTimer = null;
            }
        }, delay);
    }

    function initCarousel(wrapper) {
        if (wrapper.dataset.hywCarouselReady) {
            updateCarousel(wrapper);
            ensureAutoplay(wrapper);
            return;
        }
        wrapper.dataset.hywCarouselReady = '1';
        updateCarousel(wrapper);
        ensureAutoplay(wrapper);

        wrapper.addEventListener('mouseenter', function () { wrapper._hywPaused = true; });
        wrapper.addEventListener('mouseleave', function () { wrapper._hywPaused = false; });
        wrapper.addEventListener('focusin', function () { wrapper._hywPaused = true; });
        wrapper.addEventListener('focusout', function (event) {
            if (!wrapper.contains(event.relatedTarget)) {
                wrapper._hywPaused = false;
            }
        });

        var track = getCarouselTrack(wrapper);
        if (track) {
            var ticking = false;
            track.addEventListener('scroll', function () {
                if (ticking) {
                    return;
                }
                ticking = true;
                window.requestAnimationFrame(function () {
                    updateCarousel(wrapper);
                    ensureAutoplay(wrapper);
                    ticking = false;
                });
            }, { passive: true });

            if ('MutationObserver' in window) {
                var observer = new MutationObserver(function () {
                    updateCarousel(wrapper);
                    ensureAutoplay(wrapper);
                });
                observer.observe(track, { childList: true });
            }
        }
        carouselInstances.push(wrapper);
    }

    function refreshCarousels(root) {
        var scope = root || document;
        var carousels = [];
        if (scope.matches && scope.matches('[data-hyw-carousel]')) {
            carousels.push(scope);
        }
        if (scope.querySelectorAll) {
            carousels = carousels.concat(Array.prototype.slice.call(scope.querySelectorAll('[data-hyw-carousel]')));
        }
        carousels.forEach(initCarousel);
    }

    $(document).on('click', '.hyw-carousel-prev, .hyw-carousel-next', function () {
        var button = this;
        var direction = button.classList.contains('hyw-carousel-prev') ? 'prev' : 'next';
        var wrapper = button.closest('[data-hyw-carousel]');
        if (wrapper) {
            moveCarousel(wrapper, direction);
        }
    });

    $(document).on('click', '.hyw-carousel-dot', function () {
        var button = this;
        var wrapper = button.closest('[data-hyw-carousel]');
        if (!wrapper) {
            return;
        }
        updateCarousel(wrapper);
        var state = wrapper._hywCarouselState;
        var index = parseInt(button.dataset.slideIndex, 10) || 0;
        if (state) {
            scrollToIndex(state.track, state.items, index, wrapper);
        }
    });

    function initialize(root) {
        updateSaleTimers(root || document);
        initAutoLoad(root || document);
        refreshCarousels(root || document);
    }

    $(function () {
        initialize(document);
        window.addEventListener('resize', function () {
            window.requestAnimationFrame(function () {
                carouselInstances.forEach(function (wrapper) { updateCarousel(wrapper); });
            });
        });
    });

    var elementorHookRegistered = false;
    function registerElementorHook() {
        if (elementorHookRegistered || !window.elementorFrontend || !window.elementorFrontend.hooks) {
            return;
        }
        elementorHookRegistered = true;
        window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function ($scope) {
            if ($scope && $scope[0]) {
                initialize($scope[0]);
            }
        });
    }
    registerElementorHook();
    $(window).on('elementor/frontend/init', registerElementorHook);

    // Instagram-like category story viewer. Each category contributes one slide per newest product.
    var activeStoryTimer = null;

    function closeStory() {
        if (activeStoryTimer) {
            window.clearTimeout(activeStoryTimer);
            activeStoryTimer = null;
        }
        var $modal = $('.hyw-story-modal').last();
        var trigger = $modal.data('hyw-trigger');
        $('.hyw-story-modal').remove();
        $(document).off('.hywstory');
        if (trigger) {
            $(trigger).attr('aria-expanded', 'false');
        }
        if (!$('.hyw-quick-view-modal').length) {
            $('body').removeClass('hyw-modal-open');
        }
        if (trigger && document.documentElement.contains(trigger)) {
            trigger.focus();
        }
    }

    function openStory($widget, requestedIndex) {
        var stories = [];
        try {
            stories = JSON.parse($widget.find('.hyw-story-data').first().text() || '[]');
        } catch (error) {
            stories = [];
        }
        if (!stories.length) {
            return;
        }

        var slides = [];
        stories.forEach(function (story, categoryIndex) {
            var products = Array.isArray(story.products) ? story.products : [];
            if (!products.length) {
                slides.push({ story: story, product: null, categoryIndex: categoryIndex, productIndex: 0, productCount: 1 });
                return;
            }
            products.forEach(function (product, productIndex) {
                slides.push({
                    story: story,
                    product: product,
                    categoryIndex: categoryIndex,
                    productIndex: productIndex,
                    productCount: products.length
                });
            });
        });
        if (!slides.length) {
            return;
        }

        var categoryIndex = Math.max(0, Math.min(stories.length - 1, parseInt(requestedIndex, 10) || 0));
        var initialIndex = slides.findIndex(function (slide) { return slide.categoryIndex === categoryIndex; });
        var index = initialIndex < 0 ? 0 : initialIndex;
        var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var autoplay = String($widget.attr('data-story-autoplay')) === '1' && !reducedMotion;
        var duration = Math.max(2, Math.min(15, parseInt($widget.attr('data-story-duration'), 10) || 5)) * 1000;
        var trigger = $widget.find('.hyw-story').get(categoryIndex);
        closeStory();
        closeQuickView();

        var $modal = $('<div class="hyw-story-modal" role="dialog" aria-modal="true" aria-label="داستان دسته‌بندی"><div class="hyw-story-progress" aria-hidden="true"></div><button type="button" class="hyw-story-close" aria-label="بستن">×</button><button type="button" class="hyw-story-prev" aria-label="قبلی">‹</button><div class="hyw-story-content"><img class="hyw-story-image" alt=""><div class="hyw-story-product-panel"><span class="hyw-story-category"></span><strong class="hyw-story-product-title"></strong><span class="hyw-story-product-price"></span><p class="hyw-story-product-description"></p><a class="hyw-story-product-link"></a></div></div><button type="button" class="hyw-story-next" aria-label="بعدی">›</button></div>');
        $modal.toggleClass('is-autoplay', autoplay);
        $modal.data('hyw-trigger', trigger);
        if (trigger) {
            $(trigger).attr('aria-expanded', 'true');
        }

        function showSlide(nextIndex) {
            if (activeStoryTimer) {
                window.clearTimeout(activeStoryTimer);
                activeStoryTimer = null;
            }
            index = ((nextIndex % slides.length) + slides.length) % slides.length;
            var slide = slides[index];
            var story = slide.story;
            var product = slide.product;
            var image = product && product.image ? product.image : story.image;
            var title = product && product.title ? product.title : story.title;
            var $content = $modal.find('.hyw-story-content');
            $content.toggleClass('has-product', !!product);
            $modal.find('.hyw-story-image').attr({ src: image || '', alt: title || '' });
            $modal.find('.hyw-story-category').text(story.title || '');
            $modal.find('.hyw-story-product-title').text(product ? (product.title || '') : story.title || '').toggle(!!product);
            $modal.find('.hyw-story-product-price').text(product && product.price ? product.price : '').toggle(!!(product && product.price));
            $modal.find('.hyw-story-product-description').text(product && product.description ? product.description : '').toggle(!!(product && product.description));
            var $link = $modal.find('.hyw-story-product-link');
            $link.attr('href', product && product.url ? product.url : (story.url || '#'))
                .text(story.link_text || 'مشاهده محصولات')
                .toggle(!!(product || story.url));

            var categorySlides = slides.filter(function (item) { return item.categoryIndex === slide.categoryIndex; });
            var durationStyle = autoplay ? ' style="--hyw-story-duration:' + duration + 'ms"' : '';
            $modal.find('.hyw-story-progress').html(categorySlides.map(function (item) {
                var state = item.productIndex < slide.productIndex ? 'done' : (item.productIndex === slide.productIndex ? 'current' : '');
                return '<i class="' + state + '"' + (state === 'current' ? durationStyle : '') + '></i>';
            }).join(''));

            if (autoplay) {
                activeStoryTimer = window.setTimeout(function () { showSlide(index + 1); }, duration);
            }
        }

        showSlide(index);
        $('body').append($modal).addClass('hyw-modal-open');
        $modal.find('.hyw-story-close').trigger('focus');
        $modal.on('click', '.hyw-story-close', closeStory);
        $modal.on('click', '.hyw-story-prev', function () { showSlide(index - 1); });
        $modal.on('click', '.hyw-story-next', function () { showSlide(index + 1); });
        $modal.on('click', '.hyw-story-content', function (event) {
            if ($(event.target).closest('a').length) {
                return;
            }
            var rect = this.getBoundingClientRect();
            showSlide(index + (event.clientX - rect.left >= rect.width / 2 ? 1 : -1));
        });
        $modal.on('click', function (event) {
            if (event.target === this) {
                closeStory();
            }
        });
        $(document).on('keydown.hywstory', function (event) {
            if (event.key === 'Escape') {
                closeStory();
            } else if (event.key === 'ArrowLeft') {
                showSlide(index + 1);
            } else if (event.key === 'ArrowRight') {
                showSlide(index - 1);
            }
        });
    }

    $(document).on('click', '.hyw-story', function () {
        openStory($(this).closest('.hyw-story-widget'), parseInt($(this).data('story-index'), 10) || 0);
    });
})(jQuery);
