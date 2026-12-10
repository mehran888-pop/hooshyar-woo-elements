<?php
/**
 * Plugin Name: Hooshyar WooCommerce Elements
 * Description: مجموعه ابزارک‌های فروشگاهی ووکامرس و ابزارهای بازاریابی حرفه‌ای برای Elementor.
 * Version: 1.2.1
 * Author: Hooshyar
 * Text Domain: hooshyar-woo-elements
 * Requires Plugins: woocommerce, elementor
 */
if (!defined('ABSPATH')) exit;

final class HYW_Elements_Plugin {
    const VERSION = '1.2.1';
    private static $instance = null;
    public static function instance() { return self::$instance ?: (self::$instance = new self()); }
    private function __construct() {
        add_action('plugins_loaded', [$this, 'init'], 20);
    }
    public function init() {
        // Never load Elementor widget classes until Elementor has initialized its API.
        if (!class_exists('WooCommerce') || !did_action('elementor/loaded')) {
            add_action('admin_notices', [$this, 'dependency_notice']);
            return;
        }

        // Register non-widget functionality independently of Elementor's widget class loader.
        add_action('wp_ajax_hyw_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_nopriv_hyw_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_hyw_load_products', [$this, 'ajax_load_products']);
        add_action('wp_ajax_nopriv_hyw_load_products', [$this, 'ajax_load_products']);
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);

        if (did_action('elementor/init')) {
            $this->load_elementor_widgets();
        } else {
            add_action('elementor/init', [$this, 'load_elementor_widgets'], 20);
        }
    }

    public function load_elementor_widgets() {
        // Elementor can be active while its Widget_Base class is not yet available.
        if (!class_exists('\\Elementor\\Widget_Base')) {
            add_action('admin_notices', [$this, 'elementor_api_notice']);
            return;
        }

        require_once __DIR__ . '/includes/class-hyw-widget-base.php';
        require_once __DIR__ . '/includes/class-hyw-category-stories.php';
        require_once __DIR__ . '/includes/class-hyw-products.php';
        require_once __DIR__ . '/includes/class-hyw-marketing-widgets.php';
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
    public function register_assets() {
        wp_register_style('hyw-elements', plugins_url('assets/css/frontend.css', __FILE__), [], self::VERSION);
        wp_register_script('hyw-elements', plugins_url('assets/js/frontend.js', __FILE__), ['jquery'], self::VERSION, true);
        wp_localize_script('hyw-elements', 'HYWElements', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hyw_add_to_cart'),
            'added' => __('به سبد خرید اضافه شد', 'hooshyar-woo-elements'),
            'error' => __('افزودن محصول انجام نشد. دوباره تلاش کنید.', 'hooshyar-woo-elements'),
            'choose' => __('ابتدا ویژگی‌های محصول را انتخاب کنید.', 'hooshyar-woo-elements'),
        ]);
    }
    public function register_widgets($manager) {
        $manager->register(new HYW_Category_Stories());
        $manager->register(new HYW_Sale_Products_Widget());
        $manager->register(new HYW_Latest_Products_Widget());
        $manager->register(new HYW_Featured_Products_Widget());
        $manager->register(new HYW_Bestselling_Products_Widget());
        $manager->register(new HYW_Top_Rated_Products_Widget());
        $manager->register(new HYW_Category_Filter_Widget());
        $manager->register(new HYW_Hero_Widget());
        $manager->register(new HYW_Banner_Widget());
        $manager->register(new HYW_Content_Slider_Widget());
    }
    public function ajax_load_products() {
        check_ajax_referer('hyw_load_products', 'nonce');
        $offset = max(0, absint($_POST['offset'] ?? 0));
        $limit = min(24, max(1, absint($_POST['limit'] ?? 4)));
        $settings = isset($_POST['settings']) && is_array($_POST['settings']) ? wp_unslash($_POST['settings']) : [];
        $mode = sanitize_key($_POST['mode'] ?? 'latest');
        $allowed_modes = ['latest','sale','featured','bestselling','toprated'];
        if (!in_array($mode, $allowed_modes, true)) $mode = 'latest';
        $args = ['status'=>'publish','limit'=>$limit + 1,'offset'=>$offset,'orderby'=>'date','order'=>'DESC','return'=>'objects'];
        if ($mode === 'sale') { $args['include'] = wc_get_product_ids_on_sale(); }
        if ($mode === 'featured') { $args['featured'] = true; }
        if ($mode === 'bestselling') { $args['orderby'] = 'popularity'; }
        if ($mode === 'toprated') { $args['orderby'] = 'rating'; }
        $categories = array_filter(array_map('absint', (array)($settings['categories'] ?? [])));
        $tags = array_filter(array_map('absint', (array)($settings['tags'] ?? [])));
        if ($categories) { $args['category'] = []; foreach($categories as $id){$term=get_term($id,'product_cat');if($term&&!is_wp_error($term))$args['category'][]=$term->slug;} }
        if ($tags) { $args['tag'] = []; foreach($tags as $id){$term=get_term($id,'product_tag');if($term&&!is_wp_error($term))$args['tag'][]=$term->slug;} }
        if (in_array(($settings['stock_status'] ?? ''), ['instock','outofstock'], true)) $args['stock_status'] = $settings['stock_status'];
        if (($settings['featured'] ?? '') === 'yes') $args['featured'] = true;
        $products = wc_get_products($args); $has_more = count($products) > $limit; $products = array_slice($products, 0, $limit);
        ob_start(); $widget = new HYW_Latest_Products_Widget();
        $card_settings = ['show_variations'=>($settings['show_variations'] ?? 'yes'),'show_quantity'=>($settings['show_quantity'] ?? 'yes'),'show_sale_timer'=>($settings['show_sale_timer'] ?? 'yes')];
        foreach($products as $product) $widget->product_card($product, $card_settings);
        $html = ob_get_clean(); wp_send_json_success(['html'=>$html,'count'=>count($products),'has_more'=>$has_more]);
    }
    public function ajax_add_to_cart() {
        check_ajax_referer('hyw_add_to_cart', 'nonce');
        if (!function_exists('WC')) wp_send_json_error(['message' => __('ووکامرس در دسترس نیست.', 'hooshyar-woo-elements')], 400);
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
        if (!$added) wp_send_json_error(['message' => __('لطفاً ویژگی‌های محصول را بررسی کنید.', 'hooshyar-woo-elements')], 400);
        WC_AJAX::get_refreshed_fragments();
    }
}
HYW_Elements_Plugin::instance();
