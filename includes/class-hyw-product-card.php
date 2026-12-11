<?php
/**
 * Product card renderer. Elementor-independent so it can also serve AJAX "load more".
 * Six structurally different templates: stack, tile, row, showcase, editorial, tilt.
 */
if (!defined('ABSPATH')) exit;

final class HYW_Product_Card {

    const TEMPLATES = ['stack', 'tile', 'row', 'showcase', 'editorial', 'tilt'];

    /** Which card template a layout uses for the item at $index. */
    public static function template_for($layout, $index = 0) {
        switch ($layout) {
            case 'asymmetric': return ($index % 5 === 0) ? 'tile' : 'stack';
            case 'slider': return 'showcase';
            case '3d_cards': return 'tilt';
            case 'featured': return $index === 0 ? 'showcase' : 'row';
            case 'editorial': return 'editorial';
            case 'compact_list': return 'row';
            default: return 'stack';
        }
    }

    private static function on($s, $key, $default = 'yes') {
        return (array_key_exists($key, $s) ? $s[$key] : $default) === 'yes';
    }

    /** 'theme' = WooCommerce's own add-to-cart button and events (so the theme's effect runs); 'plugin' = this plugin's feedback. */
    private static function cart_effect($s) {
        return (($s['cart_effect'] ?? 'theme') === 'plugin') ? 'plugin' : 'theme';
    }

    /**
     * Where the visitor goes after a product was added: "cart" (the default), "checkout" or "stay".
     * "wc" follows WooCommerce → Settings → Products → "Redirect to the cart page after successful addition".
     */
    private static function after_add($s) {
        $mode = isset($s['after_add']) && is_string($s['after_add']) ? $s['after_add'] : 'cart';
        if ($mode === 'wc') return self::wc_redirects_to_cart() ? 'cart' : 'stay';
        return in_array($mode, ['stay', 'cart', 'checkout'], true) ? $mode : 'cart';
    }

    private static function wc_redirects_to_cart() {
        return get_option('woocommerce_cart_redirect_after_add') === 'yes';
    }

    /** True when at least one purchasable, in-stock variation carries this value (or accepts any value) for the attribute. */
    private static function option_available($variations, $field, $value) {
        foreach ($variations as $v) {
            if (empty($v['is_in_stock']) || empty($v['is_purchasable'])) continue;
            $have = isset($v['attributes'][$field]) ? (string) $v['attributes'][$field] : '';
            if ($have === '' || $have === (string) $value) return true;
        }
        return false;
    }

    private static function cart_icon() {
        // The drawing spans x 3..22; the view box starts at 0.5 so that it sits exactly in the middle of the icon box.
        return '<svg viewBox="0.5 0 24 24" aria-hidden="true" focusable="false"><path d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>';
    }

    public static function render($product, $s, $template = 'stack') {
        if (!$product instanceof WC_Product) return;
        if (!in_array($template, self::TEMPLATES, true)) $template = 'stack';
        $id = $product->get_id();
        $is_variable = $product->is_type('variable');
        $variations = [];
        $can_buy = $product->is_purchasable() && $product->is_in_stock();
        $with_selects = $is_variable && self::on($s, 'show_variations') && self::on($s, 'show_add_to_cart');
        if ($with_selects) {
            foreach ($product->get_available_variations() as $v) {
                $row = [
                    'variation_id' => (int) $v['variation_id'], 'attributes' => $v['attributes'],
                    'is_in_stock' => (bool) $v['is_in_stock'], 'is_purchasable' => (bool) $v['is_purchasable'],
                    'price_html' => (string) $v['price_html'],
                ];
                // Stock of this variation: "stock" only when WooCommerce counts it, "max_qty" as the purchase limit.
                $variation = wc_get_product($row['variation_id']);
                if ($variation instanceof WC_Product) {
                    if ($variation->managing_stock()) $row['stock'] = max(0, (int) $variation->get_stock_quantity());
                    if ($variation->is_on_backorder(1)) $row['backorder'] = 1;
                    $limit = (int) $variation->get_max_purchase_quantity();
                    if ($limit > 0) $row['max_qty'] = $limit;
                }
                $variations[] = $row;
            }
        }
        $after_add = self::after_add($s);
        $ctx = [
            'product' => $product, 'id' => $id, 's' => $s, 'template' => $template,
            'permalink' => get_permalink($id), 'name' => $product->get_name(),
            'percent' => HYW_Helpers::discount_percent($product),
            'variable' => $is_variable, 'can_buy' => $can_buy, 'with_selects' => $with_selects,
            'variations' => $variations, 'after_add' => $after_add,
        ];
        $effect = self::cart_effect($s);
        $classes = ['hyw-card', 'hyw-product', 'hyw-product-card', 'hyw-card-' . $template];
        // With the theme's cart effect the card is announced as a WooCommerce product, because themes look
        // for the nearest ".product" around the button to find the image they animate towards the cart.
        if ($effect === 'theme') $classes[] = 'product';
        if ($product->is_on_sale()) $classes[] = 'is-on-sale';
        if (!$product->is_in_stock()) $classes[] = 'is-outofstock';
        if ($product->is_featured()) $classes[] = 'is-featured';

        echo '<article class="' . esc_attr(implode(' ', $classes)) . '" data-product-id="' . esc_attr($id) . '" data-cart-effect="' . esc_attr($effect) . '" data-variable="' . ($is_variable ? '1' : '0') . '"' . ($after_add !== 'stay' ? ' data-after-add="' . esc_attr($after_add) . '"' : '') . ' data-variations="' . esc_attr(wp_json_encode($variations)) . '"' . ($template === 'tilt' ? ' data-hyw-tilt="10"' : '') . '>';
        call_user_func([__CLASS__, 'tpl_' . $template], $ctx);
        echo '</article>';
    }

    /* ---------------- Templates (different DOM per template) ---------------- */

    /** Classic vertical card: media on top, stacked info below. */
    private static function tpl_stack($c) {
        self::media($c);
        echo '<div class="hyw-product-body">';
        self::title($c); self::excerpt($c); self::rating($c); self::price($c); self::stock($c); self::countdown($c); self::attr_list($c); self::buy($c); self::feedback();
        echo '</div>';
    }

    /** Full-bleed image tile, information overlaid on a gradient scrim. */
    private static function tpl_tile($c) {
        echo '<div class="hyw-tile-media">'; self::image($c); echo '</div>';
        echo '<div class="hyw-tile-top">'; self::badges($c); self::wishlist($c); echo '</div>';
        echo '<div class="hyw-product-body hyw-tile-overlay">';
        self::countdown($c); self::title($c); self::excerpt($c);
        echo '<div class="hyw-tile-meta">'; self::price($c); self::rating($c); echo '</div>';
        self::stock($c); self::buy($c); self::feedback();
        echo '</div>';
    }

    /** Compact horizontal row: thumb | info | price + action. */
    private static function tpl_row($c) {
        if (self::on($c['s'], 'show_image')) {
            echo '<div class="hyw-row-thumb hyw-product-image">'; self::image($c); self::discount_badge($c); echo '</div>';
        }
        echo '<div class="hyw-product-body hyw-row-main">';
        echo '<div class="hyw-row-info">'; self::labels_inline($c); self::title($c); self::excerpt($c); self::rating($c); self::stock($c); self::countdown($c); echo '</div>';
        echo '<div class="hyw-row-side">'; self::price($c); self::buy($c, true); self::wishlist($c); echo '</div>';
        self::feedback();
        echo '</div>';
    }

    /** Large split presentation for sliders / featured product. */
    private static function tpl_showcase($c) {
        echo '<div class="hyw-showcase-media">'; self::image($c); self::badges($c); self::wishlist($c); echo '</div>';
        echo '<div class="hyw-product-body hyw-showcase-body">';
        self::stock($c);
        self::title($c, 'h3');
        self::rating($c); self::excerpt($c); self::attr_list($c);
        echo '<div class="hyw-showcase-price">'; self::price($c); echo '</div>';
        self::countdown($c); self::buy($c);
        if (self::on($c['s'], 'show_title')) {
            echo '<a class="hyw-showcase-link" href="' . esc_url($c['permalink']) . '">' . esc_html__('مشاهده جزئیات محصول', 'hooshyar-woo-elements') . '</a>';
        }
        self::feedback();
        echo '</div>';
    }

    /** Magazine style: numbered figure with caption and a text column. */
    private static function tpl_editorial($c) {
        echo '<figure class="hyw-editorial-figure">';
        echo '<span class="hyw-editorial-index" aria-hidden="true"></span>';
        self::image($c);
        echo '<figcaption>'; self::badges($c); echo '</figcaption>';
        echo '</figure>';
        echo '<div class="hyw-product-body hyw-editorial-text">';
        self::rating($c);
        self::title($c, 'h3');
        self::excerpt($c);
        echo '<div class="hyw-editorial-foot">'; self::price($c); self::stock($c); echo '</div>';
        self::countdown($c); self::attr_list($c);
        echo '<div class="hyw-editorial-actions">'; self::buy($c); self::wishlist($c); echo '</div>';
        self::feedback();
        echo '</div>';
    }

    /** 3D card: independent depth layers moved by pointer tracking. */
    private static function tpl_tilt($c) {
        echo '<div class="hyw-tilt-inner">';
        echo '<div class="hyw-tilt-layer hyw-tilt-glow" aria-hidden="true"></div>';
        echo '<div class="hyw-tilt-layer hyw-tilt-media">'; self::image($c); echo '</div>';
        echo '<div class="hyw-tilt-layer hyw-tilt-badges">'; self::badges($c); self::wishlist($c); echo '</div>';
        echo '<div class="hyw-tilt-layer hyw-product-body hyw-tilt-info">';
        self::title($c); self::rating($c); self::excerpt($c); self::price($c); self::stock($c); self::countdown($c); self::buy($c); self::feedback();
        echo '</div></div>';
    }

    /* ---------------- Parts ---------------- */

    private static function image($c) {
        if (!self::on($c['s'], 'show_image')) return;
        $size = $c['s']['image_size'] ?? 'woocommerce_thumbnail';
        if (in_array($c['template'], ['showcase', 'tile', 'editorial'], true) && $size === 'woocommerce_thumbnail') $size = 'woocommerce_single';
        $image_id = $c['product']->get_image_id();
        echo '<a class="hyw-product-thumb" href="' . esc_url($c['permalink']) . '" tabindex="-1" aria-hidden="true">';
        if ($image_id) {
            echo wp_get_attachment_image($image_id, $size, false, ['class' => 'hyw-product-img', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => $c['name']]);
        } else {
            echo '<img class="hyw-product-img" loading="lazy" decoding="async" src="' . esc_url(wc_placeholder_img_src($size)) . '" alt="' . esc_attr($c['name']) . '">';
        }
        self::hover_image($c, $size, (int) $image_id);
        echo '</a>';
    }

    /**
     * Second picture shown while the pointer is over the card: the first gallery image of the product.
     * Its address is kept in data attributes and the file is fetched on the first hover only, so touch
     * devices and visitors who never hover do not download it.
     */
    private static function hover_image($c, $size, $main_id) {
        if (!self::on($c['s'], 'hover_image')) return;
        $alt_id = 0;
        foreach ((array) $c['product']->get_gallery_image_ids() as $gallery_id) {
            $gallery_id = (int) $gallery_id;
            if ($gallery_id && $gallery_id !== $main_id) { $alt_id = $gallery_id; break; }
        }
        if (!$alt_id) return;
        $src = wp_get_attachment_image_src($alt_id, $size);
        if (!$src || empty($src[0])) return;
        $srcset = (string) wp_get_attachment_image_srcset($alt_id, $size);
        $sizes = $srcset !== '' ? (string) wp_get_attachment_image_sizes($alt_id, $size) : '';
        echo '<img class="hyw-product-img hyw-product-img-alt" alt="" aria-hidden="true" decoding="async" data-hyw-src="' . esc_url($src[0]) . '"'
            . ($srcset !== '' ? ' data-hyw-srcset="' . esc_attr($srcset) . '"' : '') . ($sizes !== '' ? ' sizes="' . esc_attr($sizes) . '"' : '') . '>';
    }

    private static function media($c) {
        if (!self::on($c['s'], 'show_image')) return;
        echo '<div class="hyw-product-image">';
        self::image($c); self::badges($c); self::wishlist($c);
        echo '</div>';
    }

    private static function discount_badge($c) {
        if (self::on($c['s'], 'show_discount_badge') && $c['percent'] > 0) {
            echo '<span class="hyw-badge">' . esc_html(number_format_i18n($c['percent'])) . '<b>٪</b></span>';
        }
    }

    private static function badges($c) {
        $s = $c['s'];
        ob_start();
        self::discount_badge($c);
        if (self::on($s, 'show_featured_badge') && $c['product']->is_featured()) {
            echo '<span class="hyw-featured-badge">' . esc_html__('ویژه', 'hooshyar-woo-elements') . '</span>';
        }
        if (self::on($s, 'show_custom_label', '') && !empty($s['custom_label_text'])) {
            echo '<span class="hyw-custom-label">' . esc_html($s['custom_label_text']) . '</span>';
        }
        $html = ob_get_clean();
        if ($html !== '') echo '<div class="hyw-badges">' . $html . '</div>';
    }

    private static function labels_inline($c) {
        $s = $c['s'];
        ob_start();
        if (self::on($s, 'show_featured_badge') && $c['product']->is_featured()) {
            echo '<span class="hyw-featured-badge">' . esc_html__('ویژه', 'hooshyar-woo-elements') . '</span>';
        }
        if (self::on($s, 'show_custom_label', '') && !empty($s['custom_label_text'])) {
            echo '<span class="hyw-custom-label">' . esc_html($s['custom_label_text']) . '</span>';
        }
        $html = ob_get_clean();
        if ($html !== '') echo '<div class="hyw-badges hyw-badges-inline">' . $html . '</div>';
    }

    private static function wishlist($c) {
        if (!self::on($c['s'], 'show_wishlist')) return;
        echo '<button class="hyw-fav" type="button" data-product-id="' . esc_attr($c['id']) . '" aria-pressed="false" aria-label="' . esc_attr__('افزودن به علاقه‌مندی‌ها', 'hooshyar-woo-elements') . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg></button>';
    }

    private static function title($c, $tag = 'div') {
        if (!self::on($c['s'], 'show_title')) return;
        $tag = in_array($tag, ['h3', 'h4', 'div'], true) ? $tag : 'div';
        echo '<' . $tag . ' class="hyw-product-title"><a class="hyw-product-name" href="' . esc_url($c['permalink']) . '">' . esc_html($c['name']) . '</a></' . $tag . '>';
    }

    private static function excerpt($c) {
        if (!self::on($c['s'], 'show_excerpt', '')) return;
        $text = $c['product']->get_short_description();
        if ($text === '') return;
        $words = (int) ($c['s']['excerpt_words'] ?? 14);
        if (in_array($c['template'], ['showcase', 'editorial'], true)) $words = max($words, 26);
        echo '<p class="hyw-product-excerpt">' . esc_html(wp_trim_words(wp_strip_all_tags(strip_shortcodes($text)), $words, '…')) . '</p>';
    }

    private static function rating($c) {
        if (!self::on($c['s'], 'show_rating')) return;
        $rating = (float) $c['product']->get_average_rating();
        if ($rating <= 0) return;
        $count = (int) $c['product']->get_review_count();
        echo '<div class="hyw-rating">' . HYW_Helpers::stars_html($rating) . '<span class="hyw-rating-value">' . esc_html(number_format_i18n($rating, 1)) . '</span>';
        if ($count > 0) echo '<span class="hyw-rating-count">(' . esc_html(number_format_i18n($count)) . ')</span>';
        echo '</div>';
    }

    private static function price($c) {
        $s = $c['s'];
        $show_regular = self::on($s, 'show_regular_price');
        $show_sale = self::on($s, 'show_sale_price');
        $on_sale = $c['product']->is_on_sale();
        $html = (string) $c['product']->get_price_html();
        $classes = 'hyw-price';
        if ($on_sale) {
            if (!$show_regular && !$show_sale) {
                $html = '';
            } elseif (!$show_regular) {
                // Only the discounted price.
                $html = preg_replace('#<del\b[^>]*>.*?</del>#si', '', $html);
                $html = preg_replace('#<span class="screen-reader-text">.*?</span>#si', '', $html);
                $classes .= ' hyw-price-sale-only';
            } elseif (!$show_sale) {
                // Only the original price (no strike-through because nothing replaces it).
                $html = preg_replace('#<ins\b[^>]*>.*?</ins>#si', '', $html);
                $html = preg_replace('#<span class="screen-reader-text">.*?</span>#si', '', $html);
                $html = preg_replace('#<(/?)del\b[^>]*>#i', '<$1span>', $html);
                $classes .= ' hyw-price-regular-only';
            }
        } elseif (!$show_regular) {
            $html = '';
        } else {
            $classes .= ' is-regular';
        }
        if (trim((string) $html) !== '') {
            echo '<div class="' . esc_attr($classes) . '" data-price-wrap>' . wp_kses_post($html) . '</div>';
        }
        if ($on_sale && $c['percent'] > 0 && self::on($s, 'show_discount_percent')) {
            /* translators: %s: discount percent */
            echo '<span class="hyw-discount-percent">' . esc_html(sprintf(__('%s٪ تخفیف', 'hooshyar-woo-elements'), number_format_i18n($c['percent']))) . '</span>';
        }
    }

    private static function stock($c) {
        if (!self::on($c['s'], 'show_stock')) return;
        $status = $c['product']->get_stock_status();
        $labels = [
            'instock' => __('موجود', 'hooshyar-woo-elements'),
            'outofstock' => __('ناموجود', 'hooshyar-woo-elements'),
            'onbackorder' => __('پیش‌سفارش', 'hooshyar-woo-elements'),
        ];
        if (!isset($labels[$status])) return;
        $label = $labels[$status];
        if ($status === 'instock' && $c['product']->managing_stock()) {
            $qty = (int) $c['product']->get_stock_quantity();
            $low = (int) wc_get_low_stock_amount($c['product']);
            if ($qty > 0 && $qty <= max(1, $low)) {
                /* translators: %s: remaining stock */
                $label = sprintf(__('تنها %s عدد باقی مانده', 'hooshyar-woo-elements'), number_format_i18n($qty));
                $status = 'lowstock';
            }
        }
        echo '<span class="hyw-stock is-' . esc_attr($status) . '">' . esc_html($label) . '</span>';
    }

    private static function countdown($c) {
        $s = $c['s'];
        if (!$c['product']->is_on_sale() || !self::on($s, 'show_countdown') || !self::on($s, 'show_sale_timer')) return;
        $end = $c['product']->get_date_on_sale_to();
        $ts = $end ? (int) $end->getTimestamp() : HYW_Helpers::local_datetime_to_ts($s['sale_end_override'] ?? '');
        if (!$ts || $ts <= time()) return;
        echo '<div class="hyw-sale-countdown" data-sale-end="' . esc_attr($ts) . '"><span>' . esc_html__('پایان تخفیف:', 'hooshyar-woo-elements') . '</span> <b>--:--:--</b></div>';
    }

    /** Read-only attribute chips (e.g. "رنگ: مشکی، سفید"). */
    private static function attr_list($c) {
        if (!self::on($c['s'], 'show_attributes', '')) return;
        $limit = (int) ($c['s']['attributes_limit'] ?? 2);
        $rows = [];
        foreach ($c['product']->get_attributes() as $attribute) {
            if (!is_object($attribute) || !$attribute->get_visible()) continue;
            if ($c['with_selects'] && $attribute->get_variation()) continue; // shown as select below
            $values = [];
            if ($attribute->is_taxonomy()) {
                $terms = wc_get_product_terms($c['id'], $attribute->get_name(), ['fields' => 'names']);
                if (!is_wp_error($terms)) $values = $terms;
            } else {
                $values = $attribute->get_options();
            }
            $values = array_filter(array_map('wp_strip_all_tags', (array) $values));
            if (!$values) continue;
            $rows[] = '<li><span>' . esc_html(wc_attribute_label($attribute->get_name())) . '</span><b>' . esc_html(implode('، ', array_slice($values, 0, 4))) . '</b></li>';
            if (count($rows) >= $limit) break;
        }
        if ($rows) echo '<ul class="hyw-attr-list">' . implode('', $rows) . '</ul>';
    }

    private static function buy($c, $compact = false) {
        $s = $c['s'];
        if (!self::on($s, 'show_add_to_cart')) return;
        $product = $c['product'];
        if (!$c['can_buy']) {
            if (!$product->is_in_stock() && !self::on($s, 'show_stock')) {
                echo '<div class="hyw-outofstock-note">' . esc_html__('ناموجود', 'hooshyar-woo-elements') . '</div>';
            }
            return;
        }
        // Types that cannot be added from a card go to the product page.
        $needs_page = $product->is_type(['grouped', 'external']) || ($c['variable'] && !$c['with_selects']);
        if ($needs_page) {
            $label = $product->is_type('external') ? $product->add_to_cart_text() : __('انتخاب گزینه‌ها', 'hooshyar-woo-elements');
            $href = $product->is_type('external') ? $product->add_to_cart_url() : $c['permalink'];
            echo '<div class="hyw-buy-row"><a class="hyw-select-options" href="' . esc_url($href) . '"' . ($product->is_type('external') ? ' target="_blank" rel="noopener nofollow"' : '') . '>' . esc_html($label) . '</a></div>';
            return;
        }
        // Filled by the script once a variation is chosen: how many of it are in stock. It is the last line of
        // the buy row (under quantity and button); in the one-line list card it sits under the selects instead.
        $stock_line = ($c['with_selects'] && self::on($s, 'show_stock_qty')) ? '<div class="hyw-variation-stock" role="status" aria-live="polite"></div>' : '';
        if ($c['with_selects']) {
            echo '<div class="hyw-attributes">';
            foreach ($product->get_variation_attributes() as $attribute_name => $options) {
                $label = wc_attribute_label($attribute_name);
                $field = 'attribute_' . sanitize_title($attribute_name);
                /* translators: %s: attribute label */
                echo '<select class="hyw-attribute" data-attribute="' . esc_attr($field) . '" aria-label="' . esc_attr($label) . '"><option value="">' . esc_html(sprintf(__('انتخاب %s', 'hooshyar-woo-elements'), $label)) . '</option>';
                foreach ($options as $option) {
                    $term = taxonomy_exists($attribute_name) ? get_term_by('slug', $option, $attribute_name) : false;
                    $name = $term && !is_wp_error($term) ? $term->name : $option;
                    // A value no in-stock variation offers cannot be chosen. The script repeats this check after
                    // every choice, against the values picked for the other attributes.
                    $available = self::option_available($c['variations'], $field, $option);
                    echo '<option value="' . esc_attr($option) . '" data-label="' . esc_attr($name) . '"' . ($available ? '' : ' disabled') . '>' . esc_html($available ? $name : $name . ' — ' . __('ناموجود', 'hooshyar-woo-elements')) . '</option>';
                }
                echo '</select>';
            }
            echo ($compact ? $stock_line : '') . '</div>';
        }
        $sold_individually = $product->is_sold_individually();
        echo '<div class="hyw-buy-row' . ($compact ? ' is-compact' : '') . '">';
        if (self::on($s, 'show_quantity') && !$sold_individually && !$compact) {
            $max = $product->get_max_purchase_quantity();
            echo '<div class="hyw-qty"><button type="button" class="hyw-qty-minus" aria-label="' . esc_attr__('کاهش تعداد', 'hooshyar-woo-elements') . '">−</button><input type="number" class="hyw-qty-input" min="1"' . ($max > 0 ? ' max="' . esc_attr($max) . '"' : '') . ' value="1" inputmode="numeric" aria-label="' . esc_attr__('تعداد', 'hooshyar-woo-elements') . '"><button type="button" class="hyw-qty-plus" aria-label="' . esc_attr__('افزایش تعداد', 'hooshyar-woo-elements') . '">+</button></div>';
        }
        $text = isset($s['cart_text']) && is_string($s['cart_text']) && trim($s['cart_text']) !== '' ? trim($s['cart_text']) : __('افزودن به سبد', 'hooshyar-woo-elements');
        $icon_only = !self::on($s, 'show_cart_text');
        /* translators: %s: product name */
        $aria = sprintf(__('افزودن «%s» به سبد خرید', 'hooshyar-woo-elements'), $c['name']);
        $inner = self::cart_icon() . '<span class="hyw-add-cart-text">' . esc_html($text) . '</span>';
        $class = 'hyw-add-cart' . ($icon_only ? ' is-icon-only' : '');
        // WooCommerce's own script either stays on the page or goes to the cart, as set in WooCommerce. When
        // this widget asks for something else, the plugin's own button does the adding and the redirect.
        $native_fits = $c['after_add'] === (self::wc_redirects_to_cart() ? 'cart' : 'stay');
        if (self::cart_effect($s) === 'theme' && $native_fits && !$c['variable'] && $product->supports('ajax_add_to_cart')) {
            // The same markup WooCommerce prints in its product loops: its script adds the product and fires
            // the events the theme listens to (cart drawer, fly-to-cart, notices, redirect to cart, ...).
            // In an AJAX answer ("load more") WooCommerce would build this link on admin-ajax.php.
            $href = wp_doing_ajax() ? add_query_arg('add-to-cart', $c['id'], $c['permalink']) : $product->add_to_cart_url();
            echo '<a href="' . esc_url($href) . '" class="' . esc_attr($class . ' add_to_cart_button ajax_add_to_cart product_type_' . $product->get_type()) . '" data-hyw-native="1" data-quantity="1" data-product_id="' . esc_attr($c['id']) . '" data-product_sku="' . esc_attr($product->get_sku()) . '" rel="nofollow" role="button" aria-label="' . esc_attr($aria) . '">' . $inner . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $inner is built from a static icon and an escaped label.
        } else {
            echo '<button type="button" class="' . esc_attr($class) . '" aria-label="' . esc_attr($aria) . '"' . ($c['variable'] ? ' data-requires-variation="1"' : '') . '>' . $inner . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- see above.
        }
        echo ($compact ? '' : $stock_line) . '</div>';
    }

    private static function feedback() {
        echo '<div class="hyw-feedback" role="status" aria-live="polite"></div>';
    }
}
