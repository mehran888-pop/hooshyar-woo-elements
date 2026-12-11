<?php
/**
 * Plugin Name: Hooshyar WooCommerce Elements
 * Description: مجموعه ابزارک‌های فروشگاهی ووکامرس و بازاریابی برای Elementor — محصولات، استوری دسته‌بندی، هیرو، مقالات و برندها با سیستم یکپارچه Layout، Skin و Carousel.
 * Version: 2.0.0
 * Author: Hooshyar
 * Text Domain: hooshyar-woo-elements
 * Requires Plugins: woocommerce, elementor
 * Requires at least: 6.0
 * Tested up to: 6.8
 * Requires PHP: 7.4
 * Elementor tested up to: 3.33.0
 * WC requires at least: 7.0
 * WC tested up to: 9.8
 */
if (!defined('ABSPATH')) exit;

// Another copy of the plugin is already active. A constant is used on purpose: PHP declares top-level
// classes at compile time, so class_exists() on the class below would always be true in this file.
if (defined('HYW_ELEMENTS_VERSION')) return;
define('HYW_ELEMENTS_VERSION', '2.0.0');
define('HYW_ELEMENTS_FILE', __FILE__);

final class HYW_Elements_Plugin {
    const VERSION = '2.0.0';
    const MIN_ELEMENTOR = '3.5.0';
    const MIN_PHP = '7.4';

    private static $instance = null;
    private $missing = [];

    public static function instance() { return self::$instance ?: (self::$instance = new self()); }

    private function __construct() {
        add_action('before_woocommerce_init', [$this, 'declare_wc_compatibility']);
        add_action('plugins_loaded', [$this, 'init'], 20);
    }

    /** The plugin never touches order storage or cart/checkout blocks, so it is safe with both. */
    public function declare_wc_compatibility() {
        if (class_exists('\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        }
    }

    public function init() {
        load_plugin_textdomain('hooshyar-woo-elements', false, dirname(plugin_basename(__FILE__)) . '/languages');

        if (version_compare(PHP_VERSION, self::MIN_PHP, '<')) $this->missing[] = 'PHP ' . self::MIN_PHP . '+';
        if (!class_exists('WooCommerce')) $this->missing[] = 'WooCommerce';
        if (!did_action('elementor/loaded')) {
            $this->missing[] = 'Elementor';
        } elseif (defined('ELEMENTOR_VERSION') && version_compare(ELEMENTOR_VERSION, self::MIN_ELEMENTOR, '<')) {
            $this->missing[] = 'Elementor ' . self::MIN_ELEMENTOR . '+';
        }
        if ($this->missing) {
            add_action('admin_notices', [$this, 'dependency_notice']);
            return;
        }

        // Elementor-independent classes: needed by AJAX requests too.
        require_once __DIR__ . '/includes/class-hyw-helpers.php';
        require_once __DIR__ . '/includes/class-hyw-product-card.php';

        add_action('wp_ajax_hyw_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_nopriv_hyw_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_hyw_load_products', [$this, 'ajax_load_products']);
        add_action('wp_ajax_nopriv_hyw_load_products', [$this, 'ajax_load_products']);
        add_action('wp_enqueue_scripts', [$this, 'register_assets'], 5);
        add_action('elementor/frontend/after_register_scripts', [$this, 'register_assets']);
        add_action('elementor/frontend/after_register_styles', [$this, 'register_assets']);
        add_action('elementor/editor/after_enqueue_styles', [$this, 'enqueue_editor_styles']);
        add_action('elementor/preview/enqueue_styles', [$this, 'enqueue_preview_assets']);
        add_action('elementor/elements/categories_registered', [$this, 'register_category']);

        if (did_action('elementor/init')) {
            $this->load_elementor_widgets();
        } else {
            add_action('elementor/init', [$this, 'load_elementor_widgets'], 20);
        }
    }

    /** Widget classes extend \Elementor\Widget_Base, so they are only loaded once Elementor is fully initialised. */
    public function load_elementor_widgets() {
        if (!class_exists('\\Elementor\\Widget_Base') || !class_exists('\\Elementor\\Controls_Manager')) {
            add_action('admin_notices', [$this, 'elementor_api_notice']);
            return;
        }
        require_once __DIR__ . '/includes/class-hyw-widget-base.php';
        require_once __DIR__ . '/includes/class-hyw-products.php';
        require_once __DIR__ . '/includes/class-hyw-category-stories.php';
        require_once __DIR__ . '/includes/class-hyw-marketing-widgets.php';
        require_once __DIR__ . '/includes/class-hyw-hero.php';
        require_once __DIR__ . '/includes/class-hyw-articles.php';
        require_once __DIR__ . '/includes/class-hyw-brands.php';
        add_action('elementor/widgets/register', [$this, 'register_widgets']);
    }

    public static function widget_classes() {
        return [
            'HYW_Category_Stories', 'HYW_Sale_Products_Widget', 'HYW_Latest_Products_Widget', 'HYW_Featured_Products_Widget',
            'HYW_Bestselling_Products_Widget', 'HYW_Top_Rated_Products_Widget', 'HYW_Hero_Widget', 'HYW_Articles_Widget', 'HYW_Brands_Widget',
            'HYW_Category_Filter_Widget', 'HYW_Banner_Widget', 'HYW_Content_Slider_Widget',
        ];
    }

    public function register_widgets($manager) {
        if (!is_object($manager) || !method_exists($manager, 'register')) return;
        foreach (self::widget_classes() as $class) {
            if (!class_exists($class) || !is_subclass_of($class, '\\Elementor\\Widget_Base')) continue;
            $manager->register(new $class());
        }
    }

    public function register_category($manager) {
        if (!is_object($manager) || !method_exists($manager, 'add_category')) return;
        $manager->add_category('hyw-elements', ['title' => __('هوشیار — فروشگاه', 'hooshyar-woo-elements'), 'icon' => 'eicon-woocommerce']);
    }

    public function elementor_api_notice() {
        if (!current_user_can('activate_plugins')) return;
        echo '<div class="notice notice-error"><p><strong>Hooshyar WooCommerce Elements:</strong> ' . esc_html__('رابط برنامه‌نویسی ابزارک‌های Elementor در دسترس نیست. لطفاً Elementor را به‌روزرسانی و یک‌بار غیرفعال/فعال کنید.', 'hooshyar-woo-elements') . '</p></div>';
    }

    public function dependency_notice() {
        if (!current_user_can('activate_plugins')) return;
        /* translators: %s: list of missing requirements */
        $message = sprintf(__('برای فعال شدن ابزارک‌ها این پیش‌نیازها باید نصب و فعال باشند: %s', 'hooshyar-woo-elements'), implode('، ', $this->missing));
        echo '<div class="notice notice-warning"><p><strong>Hooshyar WooCommerce Elements:</strong> ' . esc_html($message) . '</p></div>';
    }

    /* ------------------------------------------------------------------ */
    /* Assets                                                              */
    /* ------------------------------------------------------------------ */

    private function asset_version($relative) {
        $file = __DIR__ . '/' . $relative;
        return (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG && is_readable($file)) ? self::VERSION . '.' . filemtime($file) : self::VERSION;
    }

    public function register_assets() {
        if (wp_style_is('hyw-elements', 'registered') && wp_script_is('hyw-elements', 'registered')) return;
        $styles = ['hyw-elements' => 'assets/css/frontend.css', 'hyw-hero' => 'assets/css/hero.css', 'hyw-articles' => 'assets/css/articles.css', 'hyw-brands' => 'assets/css/brands.css'];
        foreach ($styles as $handle => $path) {
            wp_register_style($handle, plugins_url($path, __FILE__), $handle === 'hyw-elements' ? [] : ['hyw-elements'], $this->asset_version($path));
        }
        // hyw-core: dependency-free engine (carousel, reveal, tilt, hero, story modal).
        wp_register_script('hyw-core', plugins_url('assets/js/hyw-core.js', __FILE__), [], $this->asset_version('assets/js/hyw-core.js'), true);
        // hyw-elements: WooCommerce interactions (cart, variations, countdown, load more).
        wp_register_script('hyw-elements', plugins_url('assets/js/frontend.js', __FILE__), ['jquery', 'hyw-core'], $this->asset_version('assets/js/frontend.js'), true);
        wp_localize_script('hyw-elements', 'HYWElements', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hyw_add_to_cart'),
            'added' => __('به سبد خرید اضافه شد', 'hooshyar-woo-elements'),
            'error' => __('افزودن محصول انجام نشد. دوباره تلاش کنید.', 'hooshyar-woo-elements'),
            'choose' => __('ابتدا ویژگی‌های محصول را انتخاب کنید.', 'hooshyar-woo-elements'),
            'unavailable' => __('این ترکیب از ویژگی‌ها موجود نیست.', 'hooshyar-woo-elements'),
            'loadError' => __('بارگذاری محصولات انجام نشد. دوباره تلاش کنید.', 'hooshyar-woo-elements'),
            'loading' => __('در حال بارگذاری…', 'hooshyar-woo-elements'),
            'ended' => __('پایان تخفیف', 'hooshyar-woo-elements'),
            'units' => ['d' => __('روز', 'hooshyar-woo-elements'), 'h' => __('ساعت', 'hooshyar-woo-elements'), 'm' => __('دقیقه', 'hooshyar-woo-elements'), 's' => __('ثانیه', 'hooshyar-woo-elements')],
        ]);
    }

    /** Preview iframe: load everything so freshly dropped widgets are styled before their depends are resolved. */
    public function enqueue_preview_assets() {
        $this->register_assets();
        foreach (['hyw-elements', 'hyw-hero', 'hyw-articles', 'hyw-brands'] as $handle) wp_enqueue_style($handle);
        wp_enqueue_script('hyw-elements');
    }

    /** Editor panel: nothing but a tiny icon tint for our category. */
    public function enqueue_editor_styles() {
        wp_register_style('hyw-editor', false, [], self::VERSION);
        wp_enqueue_style('hyw-editor');
        wp_add_inline_style('hyw-editor', '#elementor-panel-category-hyw-elements .elementor-element .icon{color:#e11d48}');
    }

    /* ------------------------------------------------------------------ */
    /* AJAX                                                                */
    /* ------------------------------------------------------------------ */

    /**
     * Public, read-only product list for "load more".
     * Every setting is whitelisted by HYW_Helpers::sanitize_product_settings(); only published,
     * catalog-visible products are returned, so no nonce is required (and cached pages keep working).
     */
    public function ajax_load_products() {
        if (!function_exists('wc_get_product') || !class_exists('HYW_Helpers') || !class_exists('HYW_Product_Card')) {
            wp_send_json_error(['message' => __('ووکامرس در دسترس نیست.', 'hooshyar-woo-elements')], 400);
        }
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- public read-only endpoint, see docblock.
        $offset = isset($_POST['offset']) ? min(2000, absint(wp_unslash($_POST['offset']))) : 0;
        $limit = isset($_POST['limit']) ? min(24, max(1, absint(wp_unslash($_POST['limit'])))) : 4;
        $mode = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'latest';
        if (!in_array($mode, ['latest', 'sale', 'featured', 'bestselling', 'toprated'], true)) $mode = 'latest';
        $raw = [];
        if (isset($_POST['settings'])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- whitelisted field by field below.
            $posted = wp_unslash($_POST['settings']);
            if (is_string($posted)) {
                if (strlen($posted) > 20000) wp_send_json_error(['message' => 'payload'], 400);
                $decoded = json_decode($posted, true);
                $raw = is_array($decoded) ? $decoded : [];
            } elseif (is_array($posted)) {
                $raw = $posted;
            }
        }
        // phpcs:enable
        $settings = HYW_Helpers::sanitize_product_settings($raw);
        $result = HYW_Helpers::query_products($mode, $settings, $offset, $limit);
        ob_start();
        foreach ($result['products'] as $i => $product) {
            HYW_Product_Card::render($product, $settings, HYW_Product_Card::template_for($settings['layout'], $offset + $i));
        }
        $html = ob_get_clean();
        wp_send_json_success(['html' => $html, 'count' => count($result['products']), 'has_more' => (bool) $result['has_more'], 'offset' => $offset + count($result['products'])]);
    }

    public function ajax_add_to_cart() {
        // Guests may be served a cached page with an expired nonce; WooCommerce itself adds to cart without one.
        if (is_user_logged_in()) check_ajax_referer('hyw_add_to_cart', 'nonce');
        if (!function_exists('WC') || !WC()->cart) wp_send_json_error(['message' => __('ووکامرس در دسترس نیست.', 'hooshyar-woo-elements')], 400);
        // phpcs:disable WordPress.Security.NonceVerification.Missing
        $product_id = isset($_POST['product_id']) ? absint(wp_unslash($_POST['product_id'])) : 0;
        $quantity = isset($_POST['quantity']) ? max(1, min(999, absint(wp_unslash($_POST['quantity'])))) : 1;
        $variation_id = isset($_POST['variation_id']) ? absint(wp_unslash($_POST['variation_id'])) : 0;
        $variation = [];
        if (!empty($_POST['variation']) && is_array($_POST['variation'])) {
            foreach (wp_unslash($_POST['variation']) as $key => $value) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
                if (!is_scalar($value)) continue;
                $variation[sanitize_title((string) $key)] = sanitize_text_field((string) $value);
            }
        }
        // phpcs:enable
        $product = wc_get_product($product_id);
        if (!$product || $product->get_status() !== 'publish' || !$product->is_purchasable() || !$product->is_in_stock()) {
            wp_send_json_error(['message' => __('این محصول در حال حاضر قابل خرید نیست.', 'hooshyar-woo-elements')], 400);
        }
        if ($product->is_type('variable') && !$variation_id) {
            wp_send_json_error(['message' => __('ابتدا ویژگی‌های محصول را انتخاب کنید.', 'hooshyar-woo-elements')], 400);
        }
        if (!apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variation)) {
            $notices = function_exists('wc_get_notices') ? wc_get_notices('error') : [];
            $message = $notices ? wp_strip_all_tags((string) (is_array($notices[0]) ? ($notices[0]['notice'] ?? '') : $notices[0])) : '';
            if (function_exists('wc_clear_notices')) wc_clear_notices();
            wp_send_json_error(['message' => $message !== '' ? $message : __('افزودن محصول انجام نشد. دوباره تلاش کنید.', 'hooshyar-woo-elements')], 400);
        }
        $added = WC()->cart->add_to_cart($product_id, $quantity, $variation_id, $variation);
        if (!$added) {
            $notices = function_exists('wc_get_notices') ? wc_get_notices('error') : [];
            $message = $notices ? wp_strip_all_tags((string) (is_array($notices[0]) ? ($notices[0]['notice'] ?? '') : $notices[0])) : '';
            if (function_exists('wc_clear_notices')) wc_clear_notices();
            wp_send_json_error(['message' => $message !== '' ? $message : __('لطفاً ویژگی‌های محصول را بررسی کنید.', 'hooshyar-woo-elements')], 400);
        }
        do_action('woocommerce_ajax_added_to_cart', $product_id);
        WC_AJAX::get_refreshed_fragments();
    }
}
HYW_Elements_Plugin::instance();
