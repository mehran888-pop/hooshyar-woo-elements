<?php
/**
 * Shared, Elementor-independent helpers (queries, sanitizing, detection).
 * This file is safe to load before Elementor is ready.
 */
if (!defined('ABSPATH')) exit;

final class HYW_Helpers {

    /** Product card flags that may travel through the load-more request. */
    const CARD_FLAGS = [
        'show_image', 'show_title', 'show_excerpt', 'show_regular_price', 'show_sale_price', 'show_discount_percent',
        'show_discount_badge', 'show_rating', 'show_stock', 'show_countdown', 'show_add_to_cart', 'show_wishlist',
        'show_featured_badge', 'show_attributes', 'show_custom_label', 'show_variations', 'show_quantity', 'show_sale_timer',
        'show_cart_text', 'hover_image', 'show_stock_qty',
    ];

    const LAYOUTS = ['grid', 'masonry', 'asymmetric', 'carousel', 'slider', 'horizontal_scroll', '3d_cards', 'featured', 'editorial', 'compact_list'];

    const ORDERBY = ['', 'date', 'popularity', 'reviews', 'rating', 'discount', 'price', 'title', 'menu_order', 'rand', 'include'];

    public static function is_yes($value) {
        return $value === 'yes' || $value === true || $value === 1 || $value === '1';
    }

    public static function ids($value) {
        if (is_string($value)) $value = preg_split('/[\s,]+/', $value);
        return array_values(array_unique(array_filter(array_map('absint', (array) $value))));
    }

    public static function is_edit_context() {
        if (!class_exists('\\Elementor\\Plugin') || !isset(\Elementor\Plugin::$instance)) return false;
        $plugin = \Elementor\Plugin::$instance;
        if (isset($plugin->editor) && $plugin->editor && $plugin->editor->is_edit_mode()) return true;
        if (isset($plugin->preview) && $plugin->preview && $plugin->preview->is_preview_mode()) return true;
        return false;
    }

    /** Options are only needed while editing; never run these queries for visitors. */
    private static function wants_options() {
        return is_admin() || self::is_edit_context();
    }

    /** Option labels are repeated in the config of every widget that offers the list, so they are kept short. */
    private static function option_label($text, $length = 42) {
        $text = trim(wp_strip_all_tags((string) $text));
        if (function_exists('mb_strlen') && mb_strlen($text) > $length) $text = rtrim(mb_substr($text, 0, $length)) . '…';
        return $text;
    }

    public static function term_options($taxonomy, $limit = 200) {
        static $cache = [];
        if (!self::wants_options() || !taxonomy_exists($taxonomy)) return [];
        if (isset($cache[$taxonomy])) return $cache[$taxonomy];
        $options = [];
        try {
            $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => false, 'number' => $limit, 'orderby' => 'count', 'order' => 'DESC', 'update_term_meta_cache' => false]);
            if (is_array($terms)) {
                foreach ($terms as $term) {
                    if (is_object($term) && isset($term->term_id)) $options[$term->term_id] = self::option_label($term->name);
                }
            }
        } catch (\Throwable $e) {
            self::log_error('term_options:' . $taxonomy, $e);
        }
        return $cache[$taxonomy] = $options;
    }

    /**
     * The most recent published posts of a type as [id => title]. One query, no per-post lookups: this
     * runs while Elementor builds the editor configuration, for every widget that has a post picker.
     */
    public static function post_options($post_type, $limit = 100) {
        static $cache = [];
        if (!self::wants_options() || !post_type_exists($post_type)) return [];
        if (isset($cache[$post_type])) return $cache[$post_type];
        $options = [];
        try {
            $posts = get_posts(['post_type' => $post_type, 'post_status' => 'publish', 'numberposts' => $limit, 'orderby' => 'date', 'order' => 'DESC', 'suppress_filters' => false, 'no_found_rows' => true, 'update_post_meta_cache' => false, 'update_post_term_cache' => false]);
            foreach ((array) $posts as $post) {
                if (is_object($post) && isset($post->ID)) $options[$post->ID] = self::option_label($post->post_title) . ' (#' . $post->ID . ')';
            }
        } catch (\Throwable $e) {
            self::log_error('post_options:' . $post_type, $e);
        }
        return $cache[$post_type] = $options;
    }

    /** Errors the plugin recovers from are still recorded, so they can be found and reported. */
    public static function log_error($where, $e) {
        if (!($e instanceof \Throwable)) return;
        error_log(sprintf('Hooshyar WooCommerce Elements [%s]: %s in %s:%d', $where, $e->getMessage(), $e->getFile(), $e->getLine())); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
    }

    /**
     * Force saved settings into the shape their control type guarantees (see HYW_Widget_Base::safe_settings()).
     * Unknown control types and unknown keys are left untouched.
     */
    public static function shape_settings(array $settings, array $controls, $depth = 0) {
        static $scalar = ['text', 'textarea', 'number', 'select', 'switcher', 'choose', 'color', 'date_time', 'hidden', 'wysiwyg', 'code', 'font', 'animation', 'hover_animation', 'exit_animation', 'popover_toggle'];
        static $arrays = [
            'slider' => ['unit' => 'px', 'size' => ''],
            'dimensions' => ['unit' => 'px', 'top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'isLinked' => true],
            'media' => ['url' => '', 'id' => ''],
            'url' => ['url' => '', 'is_external' => '', 'nofollow' => ''],
            'icons' => ['value' => '', 'library' => ''],
            'image_dimensions' => ['width' => '', 'height' => ''],
            'box_shadow' => [], 'text_shadow' => [], 'gallery' => [],
        ];
        foreach ($controls as $id => $control) {
            if (!is_array($control) || !array_key_exists($id, $settings) || $settings[$id] === null) continue;
            $type = isset($control['type']) ? $control['type'] : '';
            $value = $settings[$id];
            $default = array_key_exists('default', $control) ? $control['default'] : null;
            if (in_array($type, $scalar, true)) {
                if (!is_scalar($value)) $settings[$id] = is_scalar($default) ? $default : '';
            } elseif (isset($arrays[$type])) {
                if (!is_array($value)) {
                    $settings[$id] = is_array($default) ? $default : $arrays[$type];
                    // A bare address where a link or an image is expected is still usable.
                    if (($type === 'url' || $type === 'media') && is_string($value) && $value !== '') $settings[$id] = array_merge($arrays[$type], ['url' => $value]);
                }
            } elseif ($type === 'select2') {
                if (!empty($control['multiple'])) {
                    $settings[$id] = array_values(array_filter(is_array($value) ? $value : [$value], 'is_scalar'));
                } elseif (!is_scalar($value)) {
                    $settings[$id] = is_scalar($default) ? $default : '';
                }
            } elseif ($type === 'repeater') {
                $rows = [];
                $fields = [];
                foreach ((isset($control['fields']) && is_array($control['fields'])) ? $control['fields'] : [] as $key => $field) {
                    if (is_array($field)) $fields[isset($field['name']) ? $field['name'] : $key] = $field;
                }
                foreach (is_array($value) ? $value : [] as $row) {
                    if (is_array($row)) $rows[] = ($depth < 2 && $fields) ? self::shape_settings($row, $fields, $depth + 1) : $row;
                }
                $settings[$id] = $rows;
            }
        }
        return $settings;
    }

    /** Active Elementor breakpoints as [name => ['value' => px, 'direction' => max|min]]. */
    public static function breakpoints() {
        static $cache = null;
        if ($cache !== null) return $cache;
        $cache = [];
        if (class_exists('\\Elementor\\Plugin') && isset(\Elementor\Plugin::$instance->breakpoints)) {
            foreach (\Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() as $name => $bp) {
                $cache[$name] = ['value' => (int) $bp->get_value(), 'direction' => $bp->get_direction() === 'min' ? 'min' : 'max'];
            }
        }
        if (!$cache) $cache = ['tablet' => ['value' => 1024, 'direction' => 'max'], 'mobile' => ['value' => 767, 'direction' => 'max']];
        return $cache;
    }

    public static function local_datetime_to_ts($value) {
        if (empty($value) || !is_string($value)) return 0;
        $dt = date_create($value, wp_timezone());
        return $dt ? (int) $dt->getTimestamp() : 0;
    }

    public static function link_attrs($url, $fallback = '') {
        $href = is_array($url) ? ($url['url'] ?? '') : (string) $url;
        if ($href === '') $href = $fallback;
        if ($href === '') return '';
        $out = ' href="' . esc_url($href) . '"';
        $rel = [];
        if (is_array($url)) {
            if (!empty($url['is_external'])) { $out .= ' target="_blank"'; $rel[] = 'noopener'; }
            if (!empty($url['nofollow'])) $rel[] = 'nofollow';
        }
        if ($rel) $out .= ' rel="' . esc_attr(implode(' ', $rel)) . '"';
        return $out;
    }

    /** Render an Elementor icon control value; falls back to the given inline SVG. */
    public static function icon_html($icon, $fallback = '') {
        if (is_array($icon) && !empty($icon['value']) && class_exists('\\Elementor\\Icons_Manager')) {
            ob_start();
            \Elementor\Icons_Manager::render_icon($icon, ['aria-hidden' => 'true']);
            $html = trim((string) ob_get_clean());
            if ($html !== '') return $html;
        }
        return $fallback;
    }

    public static function chevron_svg() {
        return '<svg class="hyw-chevron" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    public static function stars_html($rating) {
        $rating = max(0, min(5, (float) $rating));
        $percent = round(($rating / 5) * 100);
        return '<span class="hyw-stars" role="img" aria-label="' . esc_attr(sprintf(__('امتیاز %s از ۵', 'hooshyar-woo-elements'), number_format_i18n($rating, 1))) . '"><span class="hyw-stars-fill" style="width:' . esc_attr($percent) . '%"></span></span>';
    }

    /* ------------------------------------------------------------------ */
    /* Products                                                            */
    /* ------------------------------------------------------------------ */

    public static function discount_percent($product) {
        if (!$product instanceof WC_Product || !$product->is_on_sale()) return 0;
        if ($product->is_type('variable')) {
            $max = 0;
            $prices = $product->get_variation_prices(true);
            if (!empty($prices['regular_price'])) {
                foreach ($prices['regular_price'] as $vid => $regular) {
                    $sale = isset($prices['price'][$vid]) ? (float) $prices['price'][$vid] : 0;
                    $regular = (float) $regular;
                    if ($regular > 0 && $sale < $regular) $max = max($max, (int) round((($regular - $sale) / $regular) * 100));
                }
            }
            return $max;
        }
        $regular = (float) $product->get_regular_price();
        $sale = (float) $product->get_price();
        if ($regular <= 0 || $sale >= $regular) return 0;
        return (int) round((($regular - $sale) / $regular) * 100);
    }

    /** Whitelist + sanitize everything that describes how a product card looks / is queried. */
    public static function sanitize_product_settings($raw) {
        $raw = is_array($raw) ? $raw : [];
        $out = [];
        foreach (self::CARD_FLAGS as $flag) {
            // A missing flag (e.g. a page cached before an update) falls back to the control default.
            $default = in_array($flag, ['show_excerpt', 'show_custom_label', 'show_rating', 'show_stock', 'show_attributes', 'show_featured_badge', 'show_discount_percent'], true) ? '' : 'yes';
            $out[$flag] = array_key_exists($flag, $raw) ? (self::is_yes($raw[$flag]) ? 'yes' : '') : $default;
        }
        $layout = isset($raw['layout']) ? sanitize_key($raw['layout']) : 'grid';
        $out['layout'] = in_array($layout, self::LAYOUTS, true) ? $layout : 'grid';
        $orderby = isset($raw['orderby']) ? sanitize_key($raw['orderby']) : '';
        $out['orderby'] = in_array($orderby, self::ORDERBY, true) ? $orderby : '';
        $out['order'] = (isset($raw['order']) && strtoupper((string) $raw['order']) === 'ASC') ? 'ASC' : 'DESC';
        $out['categories'] = self::ids($raw['categories'] ?? []);
        $out['tags'] = self::ids($raw['tags'] ?? []);
        $out['include_products'] = array_slice(self::ids($raw['include_products'] ?? []), 0, 200);
        $out['exclude_products'] = array_slice(self::ids($raw['exclude_products'] ?? []), 0, 200);
        $stock = isset($raw['stock_status']) ? sanitize_key($raw['stock_status']) : '';
        $out['stock_status'] = in_array($stock, ['instock', 'outofstock'], true) ? $stock : '';
        $out['hide_out_of_stock'] = (isset($raw['hide_out_of_stock']) && self::is_yes($raw['hide_out_of_stock'])) ? 'yes' : '';
        $out['featured'] = (isset($raw['featured']) && self::is_yes($raw['featured'])) ? 'yes' : '';
        $out['total_limit'] = isset($raw['total_limit']) ? min(500, absint($raw['total_limit'])) : 0;
        $out['custom_label_text'] = isset($raw['custom_label_text']) && is_scalar($raw['custom_label_text']) ? sanitize_text_field((string) $raw['custom_label_text']) : '';
        $cart_text = isset($raw['cart_text']) && is_scalar($raw['cart_text']) ? sanitize_text_field((string) $raw['cart_text']) : '';
        $out['cart_text'] = function_exists('mb_substr') ? mb_substr($cart_text, 0, 60) : substr($cart_text, 0, 120);
        $out['cart_effect'] = (isset($raw['cart_effect']) && $raw['cart_effect'] === 'plugin') ? 'plugin' : 'theme';
        $out['after_add'] = (isset($raw['after_add']) && in_array($raw['after_add'], ['stay', 'cart', 'checkout', 'wc'], true)) ? $raw['after_add'] : 'cart';
        $out['sale_end_override'] = isset($raw['sale_end_override']) ? preg_replace('/[^0-9:\- ]/', '', (string) $raw['sale_end_override']) : '';
        $size = isset($raw['image_size']) ? sanitize_key($raw['image_size']) : 'woocommerce_thumbnail';
        $out['image_size'] = in_array($size, ['woocommerce_thumbnail', 'woocommerce_single', 'medium', 'medium_large', 'large', 'full'], true) ? $size : 'woocommerce_thumbnail';
        $out['excerpt_words'] = isset($raw['excerpt_words']) ? max(3, min(60, absint($raw['excerpt_words']))) : 14;
        $out['attributes_limit'] = isset($raw['attributes_limit']) ? max(1, min(6, absint($raw['attributes_limit']))) : 2;
        return $out;
    }

    /**
     * Query products for a widget mode.
     * @return array{products: WC_Product[], has_more: bool}
     */
    public static function query_products($mode, $s, $offset = 0, $limit = 8) {
        $empty = ['products' => [], 'has_more' => false];
        if (!function_exists('wc_get_product')) return $empty;
        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);
        $total = (int) ($s['total_limit'] ?? 0);
        if ($total > 0) {
            if ($offset >= $total) return $empty;
            $limit = min($limit, $total - $offset);
        }
        $orderby = $s['orderby'] ?? '';
        if ($orderby === '') {
            $defaults = ['bestselling' => 'popularity', 'toprated' => 'rating'];
            $orderby = $defaults[$mode] ?? 'date';
        }
        $order = (($s['order'] ?? 'DESC') === 'ASC') ? 'ASC' : 'DESC';
        $args = self::product_filter_args($mode, $s);
        if ($args === null) return $empty;

        if ($orderby === 'discount') {
            $all = self::discount_ordered_ids($mode, $args, $order);
            $ids = array_slice($all, $offset, $limit + 1);
        } else {
            $args['posts_per_page'] = $limit + 1;
            $args['offset'] = $offset;
            $uses_wc_ordering = false;
            switch ($orderby) {
                case 'popularity':
                case 'rating':
                case 'price':
                    if (function_exists('WC') && WC()->query) {
                        $ordering = WC()->query->get_catalog_ordering_args($orderby, $order);
                        $args['orderby'] = $ordering['orderby'];
                        $args['order'] = $ordering['order'];
                        if (!empty($ordering['meta_key'])) $args['meta_key'] = $ordering['meta_key'];
                        $uses_wc_ordering = true;
                    } else {
                        $keys = ['popularity' => 'total_sales', 'rating' => '_wc_average_rating', 'price' => '_price'];
                        $args['meta_key'] = $keys[$orderby];
                        $args['orderby'] = ['meta_value_num' => $order, 'ID' => 'DESC'];
                    }
                    break;
                case 'reviews':
                    $args['meta_key'] = '_wc_review_count';
                    $args['orderby'] = ['meta_value_num' => $order, 'ID' => 'DESC'];
                    break;
                case 'title':
                    $args['orderby'] = 'title';
                    $args['order'] = $order;
                    break;
                case 'menu_order':
                    $args['orderby'] = ['menu_order' => 'ASC', 'title' => 'ASC'];
                    break;
                case 'rand':
                    $args['orderby'] = 'rand';
                    break;
                case 'include':
                    $args['orderby'] = !empty($args['post__in']) ? 'post__in' : 'date';
                    $args['order'] = $order;
                    break;
                default:
                    $args['orderby'] = ['date' => $order, 'ID' => $order];
            }
            $query = new WP_Query($args);
            if ($uses_wc_ordering) WC()->query->remove_ordering_args();
            $ids = array_map('absint', (array) $query->posts);
        }

        $has_more = count($ids) > $limit;
        $ids = array_slice($ids, 0, $limit);
        if ($total > 0 && ($offset + count($ids)) >= $total) $has_more = false;
        $products = [];
        foreach ($ids as $id) {
            $product = wc_get_product($id);
            if ($product instanceof WC_Product) $products[] = $product;
        }
        return ['products' => $products, 'has_more' => $has_more];
    }

    /** Filter part of the query (no ordering / paging). Returns null when nothing can match. */
    private static function product_filter_args($mode, $s) {
        $args = [
            'post_type' => 'product', 'post_status' => 'publish', 'fields' => 'ids',
            'no_found_rows' => true, 'ignore_sticky_posts' => true,
            'tax_query' => [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => ['exclude-from-catalog'], 'operator' => 'NOT IN']],
            'meta_query' => [],
        ];
        $include = self::ids($s['include_products'] ?? []);
        $exclude = self::ids($s['exclude_products'] ?? []);
        if ($mode === 'sale') {
            $sale_ids = array_map('absint', (array) wc_get_product_ids_on_sale());
            $include = $include ? array_values(array_intersect($include, $sale_ids)) : $sale_ids;
            if (!$include) return null;
        }
        if ($exclude) {
            if ($include) {
                $include = array_values(array_diff($include, $exclude));
                if (!$include) return null;
            } else {
                $args['post__not_in'] = $exclude;
            }
        }
        if ($include) $args['post__in'] = $include;
        if ($mode === 'featured' || ($s['featured'] ?? '') === 'yes') {
            $args['tax_query'][] = ['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => ['featured'], 'operator' => 'IN'];
        }
        $cats = self::ids($s['categories'] ?? []);
        if ($cats) $args['tax_query'][] = ['taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $cats, 'operator' => 'IN'];
        $tags = self::ids($s['tags'] ?? []);
        if ($tags) $args['tax_query'][] = ['taxonomy' => 'product_tag', 'field' => 'term_id', 'terms' => $tags, 'operator' => 'IN'];
        $stock = $s['stock_status'] ?? '';
        if ($stock === '' && ($s['hide_out_of_stock'] ?? '') === 'yes') $stock = 'instock';
        if ($stock === 'instock') {
            $args['meta_query'][] = ['key' => '_stock_status', 'value' => 'outofstock', 'compare' => '!='];
        } elseif ($stock === 'outofstock') {
            $args['meta_query'][] = ['key' => '_stock_status', 'value' => 'outofstock'];
        }
        return $args;
    }

    /** Full, discount-sorted ID list (cached briefly) so paging stays consistent. */
    private static function discount_ordered_ids($mode, $args, $order) {
        $key = 'hyw_disc_' . md5(wp_json_encode([$mode, $args, $order]));
        $cached = get_transient($key);
        if (is_array($cached)) return $cached;
        $sale_ids = array_map('absint', (array) wc_get_product_ids_on_sale());
        $pool = isset($args['post__in']) ? array_values(array_intersect($args['post__in'], $sale_ids)) : $sale_ids;
        $scored = [];
        if ($pool) {
            $q = new WP_Query(array_merge($args, ['post__in' => $pool, 'posts_per_page' => 400, 'orderby' => 'date', 'order' => 'DESC']));
            foreach ((array) $q->posts as $id) {
                $scored[(int) $id] = self::discount_percent(wc_get_product($id));
            }
            if ($order === 'ASC') asort($scored, SORT_NUMERIC); else arsort($scored, SORT_NUMERIC);
        }
        $ids = array_keys($scored);
        if ($mode !== 'sale' && count($ids) < 400) {
            $rest = $args;
            $rest['posts_per_page'] = 400 - count($ids);
            $rest['orderby'] = 'date';
            $rest['order'] = 'DESC';
            if (isset($rest['post__in'])) {
                $rest['post__in'] = array_values(array_diff($rest['post__in'], $ids));
                $skip = !$rest['post__in'];
            } else {
                $rest['post__not_in'] = array_values(array_unique(array_merge($rest['post__not_in'] ?? [], $sale_ids)));
                $skip = false;
            }
            if (!$skip) {
                $q = new WP_Query($rest);
                $ids = array_merge($ids, array_map('absint', (array) $q->posts));
            }
        }
        set_transient($key, $ids, 10 * MINUTE_IN_SECONDS);
        return $ids;
    }

    /* ------------------------------------------------------------------ */
    /* Articles                                                            */
    /* ------------------------------------------------------------------ */

    public static function reading_time($post) {
        $post = get_post($post);
        if (!$post) return 1;
        $text = wp_strip_all_tags(strip_shortcodes($post->post_content));
        $words = count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY));
        return max(1, (int) ceil($words / 200));
    }

    /* ------------------------------------------------------------------ */
    /* Brands                                                              */
    /* ------------------------------------------------------------------ */

    /**
     * Brand taxonomies that really exist on this site. Nothing is assumed:
     * well-known slugs are only returned when registered, and any product
     * taxonomy whose slug/label looks like "brand" is added as well.
     * @return array<string,string> taxonomy => label
     */
    public static function detect_brand_taxonomies() {
        static $cache = null;
        if ($cache !== null) return $cache;
        $cache = [];
        $known = [
            'product_brand' => 'WooCommerce Brands',
            'pwb-brand' => 'Perfect Brands for WooCommerce',
            'yith_product_brand' => 'YITH WooCommerce Brands',
            'berocket_brand' => 'BeRocket Brands',
            'pa_brand' => __('ویژگی محصول «brand»', 'hooshyar-woo-elements'),
        ];
        foreach ($known as $taxonomy => $label) {
            if (taxonomy_exists($taxonomy)) $cache[$taxonomy] = $label . ' (' . $taxonomy . ')';
        }
        foreach (self::product_taxonomies() as $taxonomy => $label) {
            if (isset($cache[$taxonomy])) continue;
            if (stripos($taxonomy, 'brand') !== false || stripos($label, 'brand') !== false || strpos((string) $label, 'برند') !== false) {
                $cache[$taxonomy] = $label . ' (' . $taxonomy . ')';
            }
        }
        return (array) apply_filters('hyw_brand_taxonomies', $cache);
    }

    /** All public taxonomies attached to products. */
    public static function product_taxonomies() {
        static $cache = null;
        if ($cache !== null) return $cache;
        $cache = [];
        if (!post_type_exists('product')) return $cache;
        foreach (get_object_taxonomies('product', 'objects') as $taxonomy) {
            if (in_array($taxonomy->name, ['product_type', 'product_visibility', 'product_shipping_class'], true)) continue;
            $cache[$taxonomy->name] = $taxonomy->label ? $taxonomy->label : $taxonomy->name;
        }
        return $cache;
    }

    /** Find a term image attachment ID using the meta keys brand plugins really use. */
    public static function term_image_id($term_id, $custom_key = '') {
        $keys = array_filter(array_unique(array_merge([$custom_key], ['thumbnail_id', 'pwb_brand_image', 'brand_image', 'brand_thumbnail_id', 'brand_logo', 'logo', 'image'])));
        foreach ($keys as $key) {
            $value = get_term_meta($term_id, sanitize_key($key), true);
            if (is_array($value)) $value = $value['id'] ?? ($value['ID'] ?? 0);
            if (is_numeric($value) && (int) $value > 0 && wp_attachment_is_image((int) $value)) return (int) $value;
        }
        return 0;
    }
}
