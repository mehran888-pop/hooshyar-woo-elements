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

    function showNotice($card, message, isError) {
        var $notice = $card.find('.hyw-feedback').first();
        if (!$notice.length) {
            $notice = $('<div class="hyw-load-error" role="status"></div>').appendTo($card);
        }
        $notice.text(message).toggleClass('is-error', !!isError).addClass('is-visible');
        window.setTimeout(function () { $notice.removeClass('is-visible'); }, 3200);
    }

    function getVariation($card) {
        var variations = [];
        try {
            variations = JSON.parse($card.attr('data-variations') || '[]');
        } catch (error) {
            variations = [];
        }

        var attributes = {};
        $card.find('.hyw-attribute').each(function () {
            attributes[$(this).data('attribute')] = $(this).val();
        });
        if (!Object.keys(attributes).length) {
            return { id: 0, attributes: {} };
        }
        if (Object.keys(attributes).some(function (key) { return !attributes[key]; })) {
            return null;
        }

        var match = variations.find(function (variation) {
            return Object.keys(variation.attributes).every(function (key) {
                return !variation.attributes[key] || variation.attributes[key] === attributes[key];
            });
        });
        return match && match.is_in_stock && match.is_purchasable
            ? { id: match.variation_id, attributes: attributes }
            : null;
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

    $(document).on('click', '.hyw-add-cart[data-hyw-add-to-cart]', function () {
        var $button = $(this);
        var $card = $button.closest('.hyw-product');
        var productId = parseInt($card.data('product-id'), 10);
        var quantity = Math.max(1, parseInt($card.find('.hyw-qty-input').val(), 10) || 1);
        var variation = { id: 0, attributes: {} };

        if ($card.data('variable')) {
            variation = getVariation($card);
            if (!variation) {
                showNotice($card, config.choose || 'ابتدا ویژگی‌های محصول را انتخاب کنید.', true);
                return;
            }
        }
        if (!config.ajaxUrl) {
            showNotice($card, config.error || 'افزودن محصول انجام نشد. دوباره تلاش کنید.', true);
            return;
        }

        $button.prop('disabled', true).addClass('is-loading');
        $.post(config.ajaxUrl, {
            action: 'hyw_add_to_cart',
            nonce: config.nonce,
            product_id: productId,
            quantity: quantity,
            variation_id: variation.id,
            variation: variation.attributes
        }).done(function (response) {
            if (response && response.fragments) {
                $.each(response.fragments, function (selector, html) {
                    $(selector).replaceWith(html);
                });
                $(document.body).trigger('added_to_cart', [response.fragments, response.cart_hash, $button]);
                showNotice($card, config.added || 'به سبد خرید اضافه شد', false);
            } else if (response && response.success) {
                showNotice($card, config.added || 'به سبد خرید اضافه شد', false);
            } else {
                var message = response && response.data && response.data.message;
                showNotice($card, message || config.error || 'افزودن محصول انجام نشد. دوباره تلاش کنید.', true);
            }
        }).fail(function (xhr) {
            var message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
            showNotice($card, message || config.error || 'افزودن محصول انجام نشد. دوباره تلاش کنید.', true);
        }).always(function () {
            $button.prop('disabled', false).removeClass('is-loading');
        });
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

    // Lightweight shared viewer for category stories.
    function closeStory() {
        $('.hyw-story-modal').remove();
        $('body').removeClass('hyw-modal-open');
        $(document).off('.hywstory');
    }

    function openStory($widget, requestedIndex) {
        var stories = [];
        try {
            stories = JSON.parse($widget.find('.hyw-story-data').text());
        } catch (error) {
            stories = [];
        }
        if (!stories.length) {
            return;
        }

        var index = (requestedIndex + stories.length) % stories.length;
        closeStory();
        var $modal = $('<div class="hyw-story-modal" role="dialog" aria-modal="true" aria-label="داستان دسته‌بندی"><div class="hyw-story-progress"></div><button type="button" class="hyw-story-close" aria-label="بستن">×</button><button type="button" class="hyw-story-prev" aria-label="قبلی">‹</button><div class="hyw-story-content"><img alt=""><strong></strong><a></a></div><button type="button" class="hyw-story-next" aria-label="بعدی">›</button></div>');

        function showStory(nextIndex) {
            index = (nextIndex + stories.length) % stories.length;
            var story = stories[index];
            $modal.find('img').attr({ src: story.image, alt: story.title });
            $modal.find('strong').text(story.title);
            $modal.find('.hyw-story-content a').attr('href', story.url).text(story.link_text || 'مشاهده محصولات');
            $modal.find('.hyw-story-progress').html(stories.map(function (unused, itemIndex) {
                var state = itemIndex < index ? 'done' : (itemIndex === index ? 'current' : '');
                return '<i class="' + state + '"></i>';
            }).join(''));
        }

        showStory(index);
        $('body').append($modal).addClass('hyw-modal-open');
        $modal.find('.hyw-story-close').trigger('focus');
        $modal.on('click', '.hyw-story-close', closeStory);
        $modal.on('click', '.hyw-story-prev', function () { showStory(index - 1); });
        $modal.on('click', '.hyw-story-next', function () { showStory(index + 1); });
        $modal.on('click', function (event) {
            if (event.target === this) {
                closeStory();
            }
        });
        $(document).on('keydown.hywstory', function (event) {
            if (event.key === 'Escape') {
                closeStory();
            } else if (event.key === 'ArrowLeft') {
                showStory(index + 1);
            } else if (event.key === 'ArrowRight') {
                showStory(index - 1);
            }
        });
    }

    $(document).on('click', '.hyw-story', function () {
        openStory($(this).closest('.hyw-story-widget'), parseInt($(this).data('story-index'), 10) || 0);
    });
})(jQuery);
