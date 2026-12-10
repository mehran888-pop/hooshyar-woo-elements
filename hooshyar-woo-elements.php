<?php
/**
 * Plugin Name: Hooshyar WooCommerce Elements
 * Description: ابزارک‌های حرفه‌ای ووکامرس و محتوایی برای Elementor؛ محصولات، هیرو، مقالات و برندها.
 * Version: 1.3.2
 * Author: Hooshyar
 * Text Domain: hooshyar-woo-elements
 * Requires Plugins: woocommerce, elementor
 */
if (!defined('ABSPATH')) exit;

final class HYW_Elements_Plugin {
    const VERSION = '1.3.2';
    private static $instance = null;

    public static function instance() {
        return self::$instance ?: (self::$instance = new self());
    }

    private function __construct() {
        add_action('plugins_loaded', [$this, 'init'], 20);
    }

    public function init() {
        // Never load Elementor widget classes until Elementor has initialized its API.
        if (!class_exists('WooCommerce') || !did_action('elementor/loaded')) {
            add_action('admin_notices', [$this, 'dependency_notice']);
            return;
        }

        add_action('wp_ajax_hyw_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_nopriv_hyw_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_hyw_load_products', [$this, 'ajax_load_products']);
        add_action('wp_ajax_nopriv_hyw_load_products', [$this, 'ajax_load_products']);
        // Register dependencies immediately so Elementor never resolves an unregistered handle.
        $this->register_assets();
        // Enqueue the shared widget assets on the front end as a reliable fallback for
        // Elementor templates, editor previews, and third-party render pipelines.
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets'], 20);
        add_filter('elementor/fonts/additional_fonts', [$this, 'register_elementor_fonts']);

        if (did_action('elementor/init')) {
            $this->load_elementor_widgets();
        } else {
            add_action('elementor/init', [$this, 'load_elementor_widgets'], 20);
        }
    }

    public function load_elementor_widgets() {
        if (!class_exists('Elementor\\Widget_Base')) {
            add_action('admin_notices', [$this, 'elementor_api_notice']);
            return;
        }

        require_once __DIR__ . '/includes/class-hyw-widget-base.php';
        require_once __DIR__ . '/includes/class-hyw-category-stories.php';
        require_once __DIR__ . '/includes/class-hyw-products.php';
        require_once __DIR__ . '/includes/class-hyw-content-widgets.php';
        add_action('elementor/widgets/register', [$this, 'register_widgets']);
    }

    public function elementor_api_notice() {
        if (!current_user_can('activate_plugins')) return;
        echo '<div class="notice notice-error"><p><strong>Hooshyar WooCommerce Elements:</strong> رابط برنامه‌نویسی ابزارک‌های Elementor در دسترس نیست. لطفاً Elementor را به‌روزرسانی و یک‌بار غیرفعال/فعال کنید.</p></div>';
    }

    public function dependency_notice() {
        if (!current_user_can('activate_plugins')) return;
        echo '<div class="notice notice-warning"><p><strong>Hooshyar WooCommerce Elements:</strong> برای استفاده، افزونه‌های WooCommerce و Elementor باید فعال باشند.</p></div>';
    }

    public function enqueue_assets() {
        // Nonce helpers are pluggable and are guaranteed to be available at this point,
        // while register_assets() intentionally runs early for Elementor dependencies.
        wp_localize_script('hyw-elements', 'HYWElements', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hyw_add_to_cart'),
            'added' => __('به سبد خرید اضافه شد', 'hooshyar-woo-elements'),
            'error' => __('افزودن محصول انجام نشد. دوباره تلاش کنید.', 'hooshyar-woo-elements'),
            'choose' => __('ابتدا ویژگی‌های محصول را انتخاب کنید.', 'hooshyar-woo-elements'),
        ]);
        wp_enqueue_style('hyw-elements');
        wp_enqueue_script('hyw-elements');
    }

    public function register_assets() {
        $style_path = __DIR__ . '/assets/css/frontend.css';
        $script_path = __DIR__ . '/assets/js/frontend.js';
        $style_version = self::VERSION . '.' . (is_file($style_path) ? (string) filemtime($style_path) : '0');
        $script_version = self::VERSION . '.' . (is_file($script_path) ? (string) filemtime($script_path) : '0');
        wp_register_style('hyw-elements', plugins_url('assets/css/frontend.css', __FILE__), [], $style_version);
        wp_register_script('hyw-elements', plugins_url('assets/js/frontend.js', __FILE__), ['jquery'], $script_version, true);
    }

    /**
     * Make common Persian families and single-family names from theme.json selectable
     * in Elementor's native typography controls. Font files remain owned by the theme
     * or Elementor Custom Fonts; this only registers the family names.
     */
    public function register_elementor_fonts($fonts) {
        if (!is_array($fonts)) {
            $fonts = [];
        }

        $persian_fonts = [
            'Vazirmatn',
            'IRANSans',
            'IRANSansX',
            'Yekan Bakh',
            'Dana',
            'Peyda',
            'Estedad',
            'Shabnam',
            'Sahel',
            'Samim',
            'Tanha',
            'Parastoo',
            'Noto Sans Arabic',
            'Noto Naskh Arabic',
        ];
        foreach ($persian_fonts as $font_family) {
            if (!isset($fonts[$font_family])) {
                $fonts[$font_family] = 'system';
            }
        }

        if (function_exists('wp_get_global_settings')) {
            $theme_families = wp_get_global_settings(['typography', 'fontFamilies']);
            $collect_families = function ($items) use (&$collect_families, &$fonts) {
                if (!is_array($items)) {
                    return;
                }
                if (isset($items['fontFamily']) && is_string($items['fontFamily'])) {
                    $family = wp_strip_all_tags($items['fontFamily']);
                    $family = trim(explode(',', $family)[0], " \t\n\r\0\x0B\"'");
                    if ($family !== '' && strlen($family) <= 80 && !preg_match('/^(inherit|initial|unset|serif|sans-serif|monospace|cursive|fantasy|system-ui|var\()/i', $family)) {
                        $fonts[$family] = $fonts[$family] ?? 'system';
                    }
                }
                foreach ($items as $item) {
                    if (is_array($item)) {
                        $collect_families($item);
                    }
                }
            };
            $collect_families($theme_families);
        }

        return $fonts;
    }

    public function register_widgets($manager) {
        // Keep the three core store widgets and add the new hero, editorial and brand widgets.
        $manager->register(new HYW_Category_Stories());
        $manager->register(new HYW_Sale_Products_Widget());
        $manager->register(new HYW_Latest_Products_Widget());
        $manager->register(new HYW_Hero_Widget());
        $manager->register(new HYW_Posts_Widget());
        $manager->register(new HYW_Brands_Widget());
    }

    public function ajax_load_products() {
        check_ajax_referer('hyw_load_products', 'nonce');
        $offset = min(10000, max(0, absint($_POST['offset'] ?? 0)));
        $limit = min(24, max(1, absint($_POST['limit'] ?? 4)));
        $posted_settings = isset($_POST['settings']) && is_array($_POST['settings']) ? wp_unslash($_POST['settings']) : [];

        $settings = [
            'categories' => array_filter(array_map('absint', (array) ($posted_settings['categories'] ?? []))),
            'tags' => array_filter(array_map('absint', (array) ($posted_settings['tags'] ?? []))),
            'stock_status' => sanitize_key($posted_settings['stock_status'] ?? 'instock'),
            'featured' => sanitize_key($posted_settings['featured'] ?? ''),
        ];
        $args = [
            'status' => 'publish',
            'limit' => $limit + 1,
            'offset' => $offset,
            'orderby' => 'date',
            'order' => 'DESC',
            'return' => 'objects',
        ];

        if ($settings['categories']) {
            $category_slugs = [];
            foreach ($settings['categories'] as $term_id) {
                $term = get_term($term_id, 'product_cat');
                if ($term && !is_wp_error($term)) {
                    $category_slugs[] = $term->slug;
                }
            }
            if (!$category_slugs) {
                wp_send_json_success(['html' => '', 'count' => 0, 'has_more' => false]);
            }
            $args['category'] = array_values(array_unique($category_slugs));
        }

        if ($settings['tags']) {
            $tag_slugs = [];
            foreach ($settings['tags'] as $term_id) {
                $term = get_term($term_id, 'product_tag');
                if ($term && !is_wp_error($term)) {
                    $tag_slugs[] = $term->slug;
                }
            }
            if (!$tag_slugs) {
                wp_send_json_success(['html' => '', 'count' => 0, 'has_more' => false]);
            }
            $args['tag'] = array_values(array_unique($tag_slugs));
        }

        if (in_array($settings['stock_status'], ['instock', 'outofstock'], true)) {
            $args['stock_status'] = $settings['stock_status'];
        }
        if ($settings['featured'] === 'yes') {
            $args['featured'] = true;
        }

        $products = wc_get_products($args);
        $has_more = count($products) > $limit;
        $products = array_slice($products, 0, $limit);

        $card_settings = [];
        $switches = [
            'show_image', 'show_title', 'show_price', 'show_rating', 'show_sale_badge',
            'show_favorite', 'show_variations', 'show_quantity', 'show_cart_button', 'show_sale_timer',
        ];
        foreach ($switches as $key) {
            $card_settings[$key] = ($posted_settings[$key] ?? '') === 'yes' ? 'yes' : '';
        }
        $card_settings['sale_end_override'] = sanitize_text_field($posted_settings['sale_end_override'] ?? '');
        $card_template = sanitize_key($posted_settings['card_template'] ?? 'classic');
        $card_settings['card_template'] = in_array($card_template, ['classic', 'minimal', 'horizontal', '3d', 'premium', 'overlay'], true) ? $card_template : 'classic';

        ob_start();
        $widget = new HYW_Latest_Products_Widget();
        foreach ($products as $product) {
            $widget->product_card($product, $card_settings);
        }
        $html = ob_get_clean();

        wp_send_json_success([
            'html' => $html,
            'count' => count($products),
            'has_more' => $has_more,
        ]);
    }

    public function ajax_add_to_cart() {
        check_ajax_referer('hyw_add_to_cart', 'nonce');
        if (!function_exists('WC') || !WC()->cart) {
            wp_send_json_error(['message' => __('ووکامرس در دسترس نیست.', 'hooshyar-woo-elements')], 400);
        }

        $product_id = absint($_POST['product_id'] ?? 0);
        $quantity = max(1, absint($_POST['quantity'] ?? 1));
        $variation_id = absint($_POST['variation_id'] ?? 0);
        $variation = [];
        if (!empty($_POST['variation']) && is_array($_POST['variation'])) {
            foreach (wp_unslash($_POST['variation']) as $key => $value) {
                $variation[sanitize_text_field($key)] = sanitize_text_field($value);
            }
        }

        $product = wc_get_product($product_id);
        if (!$product || !$product->is_purchasable() || !$product->is_in_stock()) {
            wp_send_json_error(['message' => __('این محصول در حال حاضر قابل خرید نیست.', 'hooshyar-woo-elements')], 400);
        }

        $added = WC()->cart->add_to_cart($product_id, $quantity, $variation_id, $variation);
        if (!$added) {
            wp_send_json_error(['message' => __('لطفاً ویژگی‌های محصول را بررسی کنید.', 'hooshyar-woo-elements')], 400);
        }
        WC_AJAX::get_refreshed_fragments();
    }
}

HYW_Elements_Plugin::instance();
