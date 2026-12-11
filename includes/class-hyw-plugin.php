<?php
if (!defined('ABSPATH')) exit;

/**
 * Plugin bootstrap: requirement checks, asset registration, widget registration and AJAX endpoints.
 * It lives in its own file so that the main plugin file can decide whether to load it at all
 * (see the duplicate-copy check there).
 */
final class HYW_Elements_Plugin {
    const MIN_ELEMENTOR = '3.5.0';
    const MIN_PHP = '7.4';

    private static $instance = null;
    private $missing = [];
    private $rest_json = '';
    private $rest_flushed = false;
    private $rest_served = false;
    private $previous_error_handler = null;

    public static function instance() { return self::$instance ?: (self::$instance = new self()); }

    private function __construct() {
        add_action('before_woocommerce_init', [$this, 'declare_wc_compatibility']);
        add_action('plugins_loaded', [$this, 'init'], 20);
        if (self::is_editor_data_request()) {
            $this->keep_json_clean();
            $this->previous_error_handler = set_error_handler([$this, 'log_php_message']);
            // A response whose headers were cut short by printed text carries no cache rules of its own,
            // and a server cache or CDN may then keep the broken copy. Say "do not store" before anything else.
            if (!headers_sent()) {
                header('Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private');
                header('X-LiteSpeed-Cache-Control: no-cache');
            }
            add_action('init', [$this, 'raise_editor_memory'], 0);
            add_action('rest_api_init', [$this, 'keep_json_clean'], 0);
            // Elementor's own AJAX layer already skips text printed in front of its answers; REST has no such net.
            if (!(defined('DOING_AJAX') && DOING_AJAX)) {
                ob_start([$this, 'finish_rest_response']);
                add_filter('rest_pre_serve_request', [$this, 'collect_rest_json'], PHP_INT_MAX);
            }
        }
    }

    /**
     * Second line of defence for the editor's REST requests. Turning display_errors off does not help
     * when a theme or plugin switches it back on, or simply prints text. Everything printed during the
     * request is therefore held in a buffer; the JSON document WordPress sends is remembered separately,
     * and when the request ends only that document is released. If WordPress never gets to send JSON
     * (a fatal error, a file download, another plugin serving the request) the output is left untouched.
     */
    public function collect_rest_json($served) {
        if (!$served) {
            $this->rest_served = true;
            ob_start([$this, 'remember_rest_json']);
        }
        return $served;
    }

    public function remember_rest_json($buffer, $phase = 0) {
        if (!($phase & PHP_OUTPUT_HANDLER_CLEAN)) $this->rest_json .= $buffer;
        return $buffer;
    }

    public function finish_rest_response($buffer, $phase = 0) {
        if (!($phase & PHP_OUTPUT_HANDLER_FINAL)) {
            if (!($phase & PHP_OUTPUT_HANDLER_CLEAN)) $this->rest_flushed = true; // already on its way to the browser
            return $buffer;
        }
        // Not served by WordPress' REST server (fatal error, download, another handler): leave it alone.
        if ($this->rest_flushed || !$this->rest_served || $buffer === $this->rest_json) return $buffer;
        // An empty $rest_json is a response without a body (204, HEAD): then nothing at all may be sent.
        $at = $this->rest_json === '' ? 0 : strpos($buffer, $this->rest_json);
        if ($at === false) return $buffer;
        $extra = substr($buffer, 0, $at) . ' ' . substr($buffer, $at + strlen($this->rest_json));
        $extra = trim((string) preg_replace('/\s+/', ' ', strip_tags($extra)));
        if ($extra !== '') {
            $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
            error_log('Hooshyar WooCommerce Elements: removed text printed around the JSON response of ' . substr($uri, 0, 160) . ' => ' . substr($extra, 0, 400)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
        }
        return $this->rest_json;
    }

    /**
     * True for the background requests the Elementor editor makes while it opens: its REST routes and
     * its "elementor_ajax" calls. They must answer with pure JSON, otherwise the editor never leaves
     * the loading screen.
     */
    public static function is_editor_data_request() {
        if (defined('DOING_AJAX') && DOING_AJAX) {
            return isset($_REQUEST['action']) && $_REQUEST['action'] === 'elementor_ajax'; // phpcs:ignore WordPress.Security.NonceVerification
        }
        $uri = isset($_SERVER['REQUEST_URI']) ? rawurldecode((string) $_SERVER['REQUEST_URI']) : '';
        $prefix = function_exists('rest_get_url_prefix') ? rest_get_url_prefix() : 'wp-json';
        $is_rest = strpos($uri, '/' . $prefix . '/') !== false || strpos($uri, 'rest_route=') !== false;
        if (!$is_rest) return false;
        if (strpos($uri, '/elementor') !== false) return true;
        $referer = isset($_SERVER['HTTP_REFERER']) ? (string) $_SERVER['HTTP_REFERER'] : '';
        return strpos($referer, 'action=elementor') !== false || strpos($referer, 'elementor-preview=') !== false;
    }

    /**
     * WordPress hides PHP messages in AJAX responses and in requests that announce JSON, but the REST
     * requests of the Elementor editor do not announce it. On a server that prints PHP messages, one
     * notice from any plugin or from the theme then lands in front of the JSON and the editor reports
     * "JSON.parse: unexpected character". The messages are still written to the error log.
     */
    public function keep_json_clean() {
        if (function_exists('ini_set')) @ini_set('display_errors', '0'); // phpcs:ignore WordPress.PHP.IniSet, WordPress.PHP.NoSilencedErrors
    }

    /**
     * Third line of defence, for sites where the two others are undone (display_errors switched back
     * on, output buffers closed): during the editor's background requests PHP notices, warnings and
     * deprecations go to the error log only. Real errors keep PHP's own handling.
     */
    public function log_php_message($errno, $errstr, $errfile = '', $errline = 0) {
        if ($errno & (E_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR)) return false;
        if (!(error_reporting() & $errno)) return false; // silenced with @ or not reported at all
        if (is_callable($this->previous_error_handler)) {
            try { call_user_func($this->previous_error_handler, $errno, $errstr, $errfile, $errline); } catch (\Throwable $e) { unset($e); }
        }
        if (ini_get('log_errors')) {
            $label = ($errno & (E_WARNING | E_USER_WARNING | E_CORE_WARNING | E_COMPILE_WARNING)) ? 'Warning' : (($errno & (E_DEPRECATED | E_USER_DEPRECATED)) ? 'Deprecated' : 'Notice');
            error_log(sprintf('PHP %s:  %s in %s on line %d', $label, wp_strip_all_tags((string) $errstr), $errfile, $errline)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
        }
        return true;
    }

    /**
     * Admin screens get the larger admin memory limit from WordPress, the editor's background requests
     * do not, although they build the control lists of every widget on the page. Ask for the same limit.
     */
    public function raise_editor_memory() {
        if (function_exists('wp_raise_memory_limit') && current_user_can('edit_posts')) wp_raise_memory_limit('admin');
    }

    /** The plugin never touches order storage or cart/checkout blocks, so it is safe with both. */
    public function declare_wc_compatibility() {
        if (class_exists('\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', HYW_ELEMENTS_FILE, true);
        }
    }

    public function load_textdomain() {
        load_plugin_textdomain('hooshyar-woo-elements', false, dirname(plugin_basename(HYW_ELEMENTS_FILE)) . '/languages');
    }

    public function init() {
        if (did_action('init')) $this->load_textdomain(); else add_action('init', [$this, 'load_textdomain'], 1);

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
        require_once HYW_ELEMENTS_DIR . '/includes/class-hyw-helpers.php';
        require_once HYW_ELEMENTS_DIR . '/includes/class-hyw-product-card.php';

        add_action('wp_ajax_hyw_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_nopriv_hyw_add_to_cart', [$this, 'ajax_add_to_cart']);
        add_action('wp_ajax_hyw_load_products', [$this, 'ajax_load_products']);
        add_action('wp_ajax_nopriv_hyw_load_products', [$this, 'ajax_load_products']);
        add_action('wp_enqueue_scripts', [$this, 'register_assets'], 5);
        add_action('wp_footer', [$this, 'print_asset_guard'], 100);
        add_action('elementor/frontend/after_register_scripts', [$this, 'register_assets']);
        add_action('elementor/frontend/after_register_styles', [$this, 'register_assets']);
        add_action('elementor/editor/after_enqueue_styles', [$this, 'enqueue_editor_styles']);
        add_action('elementor/preview/enqueue_styles', [$this, 'enqueue_preview_assets']);
        add_action('elementor/elements/categories_registered', [$this, 'register_category']);
        add_action('elementor/editor/wp_head', [$this, 'print_editor_doctor'], 1);

        if (did_action('elementor/init')) {
            $this->load_elementor_widgets();
        } else {
            add_action('elementor/init', [$this, 'load_elementor_widgets'], 20);
        }
    }

    /**
     * Prints the "editor doctor" in the head of the Elementor editor: a small script that stays silent
     * while the editor opens normally and, when the editor is stuck on its loading screen, shows which
     * background response broke it. It is inlined so that it runs before Elementor's own scripts.
     * Switch it off with: add_filter('hyw_elements_editor_doctor', '__return_false');
     */
    public function print_editor_doctor() {
        if (!apply_filters('hyw_elements_editor_doctor', true)) return;
        $file = HYW_ELEMENTS_DIR . '/assets/js/editor-doctor.js';
        $js = is_readable($file) ? (string) file_get_contents($file) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
        if ($js === '' || stripos($js, '</script') !== false) return;
        $theme = wp_get_theme();
        $config = [
            'plugin' => HYW_ELEMENTS_VERSION,
            'wp' => get_bloginfo('version'),
            'elementor' => defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '',
            'pro' => defined('ELEMENTOR_PRO_VERSION') ? ELEMENTOR_PRO_VERSION : '',
            'wc' => defined('WC_VERSION') ? WC_VERSION : '',
            'php' => PHP_VERSION,
            'memory' => (string) ini_get('memory_limit'),
            'wpMemory' => defined('WP_MEMORY_LIMIT') ? (string) WP_MEMORY_LIMIT : '',
            'wpMaxMemory' => defined('WP_MAX_MEMORY_LIMIT') ? (string) WP_MAX_MEMORY_LIMIT : '',
            'display' => (string) ini_get('display_errors'),
            'theme' => $theme->get('Name') . ' ' . $theme->get('Version') . ' (' . get_stylesheet() . ')',
            'wait' => (int) apply_filters('hyw_elements_editor_doctor_wait', 25),
        ];
        echo '<script id="hyw-editor-doctor-config">window.HYWDoctorConfig=' . wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>' . "\n";
        echo '<script id="hyw-editor-doctor-js">' . $js . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own static file.
    }

    /** Widget classes extend \Elementor\Widget_Base, so they are only loaded once Elementor is fully initialised. */
    /**
     * Once after every update of this plugin, drop the CSS files Elementor generated for the pages, so
     * they are rebuilt from the current widget controls on the next visit (the same thing as
     * Elementor > Tools > "Regenerate CSS & Data"). Without it a page keeps the styles of the old
     * version until somebody saves it again, and the live page can differ from the editor.
     * It waits for an ordinary dashboard page, so a visitor's page view never pays for it.
     * Switch it off with: add_filter('hyw_elements_refresh_elementor_css', '__return_false');
     */
    private function refresh_elementor_css_after_update() {
        if (!is_admin() || wp_doing_ajax()) return;
        if (get_option('hyw_elements_version') === HYW_ELEMENTS_VERSION) return;
        update_option('hyw_elements_version', HYW_ELEMENTS_VERSION, true);
        if (!apply_filters('hyw_elements_refresh_elementor_css', true)) return;
        try {
            $elementor = class_exists('\\Elementor\\Plugin') ? \Elementor\Plugin::$instance : null;
            if ($elementor && isset($elementor->files_manager) && is_callable([$elementor->files_manager, 'clear_cache'])) {
                $elementor->files_manager->clear_cache();
            }
        } catch (\Throwable $e) {
            // Never let a housekeeping step break a page; the files can still be regenerated by hand.
        }
    }

    public function load_elementor_widgets() {
        if (!class_exists('\\Elementor\\Widget_Base') || !class_exists('\\Elementor\\Controls_Manager')) {
            add_action('admin_notices', [$this, 'elementor_api_notice']);
            return;
        }
        require_once HYW_ELEMENTS_DIR . '/includes/class-hyw-widget-base.php';
        require_once HYW_ELEMENTS_DIR . '/includes/class-hyw-products.php';
        require_once HYW_ELEMENTS_DIR . '/includes/class-hyw-category-stories.php';
        require_once HYW_ELEMENTS_DIR . '/includes/class-hyw-marketing-widgets.php';
        require_once HYW_ELEMENTS_DIR . '/includes/class-hyw-hero.php';
        require_once HYW_ELEMENTS_DIR . '/includes/class-hyw-articles.php';
        require_once HYW_ELEMENTS_DIR . '/includes/class-hyw-brands.php';
        add_action('elementor/widgets/register', [$this, 'register_widgets']);
        $this->refresh_elementor_css_after_update();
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
        $file = HYW_ELEMENTS_DIR . '/' . $relative;
        return (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG && is_readable($file)) ? HYW_ELEMENTS_VERSION . '.' . filemtime($file) : HYW_ELEMENTS_VERSION;
    }

    /**
     * WordPress accepts registrations only once "init" has started; earlier calls raise the notice
     * "wp_register_style was called incorrectly". Other code can fire the hooks this plugin listens to
     * before that moment, so every registration asks first. Nothing is lost: on a page that prints
     * assets the regular hooks run again later.
     */
    private static function can_register_assets() {
        return did_action('init') || did_action('wp_enqueue_scripts') || did_action('admin_enqueue_scripts') || did_action('login_enqueue_scripts');
    }

    const STYLES = ['hyw-elements' => 'assets/css/frontend.css', 'hyw-hero' => 'assets/css/hero.css', 'hyw-articles' => 'assets/css/articles.css', 'hyw-brands' => 'assets/css/brands.css'];

    public function register_assets() {
        if (!self::can_register_assets()) return;
        if (wp_style_is('hyw-elements', 'registered') && wp_script_is('hyw-elements', 'registered')) return;
        foreach (self::STYLES as $handle => $path) {
            wp_register_style($handle, plugins_url($path, HYW_ELEMENTS_FILE), $handle === 'hyw-elements' ? [] : ['hyw-elements'], $this->asset_version($path));
        }
        // hyw-core: dependency-free engine (carousel, reveal, tilt, hero, story modal).
        wp_register_script('hyw-core', plugins_url('assets/js/hyw-core.js', HYW_ELEMENTS_FILE), [], $this->asset_version('assets/js/hyw-core.js'), true);
        // hyw-elements: WooCommerce interactions (cart, variations, countdown, load more).
        wp_register_script('hyw-elements', plugins_url('assets/js/frontend.js', HYW_ELEMENTS_FILE), ['jquery', 'hyw-core'], $this->asset_version('assets/js/frontend.js'), true);
        wp_localize_script('hyw-elements', 'HYWElements', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'cartUrl' => function_exists('wc_get_cart_url') ? (string) apply_filters('woocommerce_add_to_cart_redirect', wc_get_cart_url(), null) : '',
            'checkoutUrl' => function_exists('wc_get_checkout_url') ? (string) wc_get_checkout_url() : '',
            /* translators: %s: number of items in stock */
            'stockQty' => __('موجودی: %s عدد', 'hooshyar-woo-elements'),
            'inStock' => __('موجود در انبار', 'hooshyar-woo-elements'),
            'backorder' => __('قابل پیش‌سفارش', 'hooshyar-woo-elements'),
            'outOfStock' => __('ناموجود', 'hooshyar-woo-elements'),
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

    /**
     * Guard against plugin files served from an outdated cache (browser, CDN, CSS/JS optimiser) next to
     * fresh markup. That mix is what makes a fix "not arrive" after an update. A few lines of script,
     * printed with the page so they always belong to the installed version, do three things:
     *  - they compare the version written inside frontend.css with the installed one and, when it differs,
     *    load a fresh copy of the plugin's stylesheets on top of the cached one;
     *  - on a WooCommerce-native buy button they hand the chosen quantity to WooCommerce and keep an
     *    outdated frontend.js (which knows nothing about that button) from adding the product a second
     *    time: the old handler leaves a button alone while it carries the class "is-loading";
     *  - they tell an administrator (and nobody else) that the cache needs to be cleared.
     * Switch it off with: add_filter('hyw_elements_asset_guard', '__return_false');
     */
    public function print_asset_guard() {
        if (!self::can_register_assets() || !apply_filters('hyw_elements_asset_guard', true)) return;
        $styles = [];
        foreach (self::STYLES as $handle => $path) {
            if (!wp_style_is($handle, 'done') && !wp_style_is($handle, 'enqueued')) continue;
            $file = HYW_ELEMENTS_DIR . '/' . $path;
            $styles[] = add_query_arg(['ver' => HYW_ELEMENTS_VERSION, 'hyw-fresh' => is_readable($file) ? (string) filemtime($file) : '1'], plugins_url($path, HYW_ELEMENTS_FILE));
        }
        $has_script = wp_script_is('hyw-elements', 'done') || wp_script_is('hyw-elements', 'enqueued');
        if (!$styles && !$has_script) return;
        $config = [
            'v' => HYW_ELEMENTS_VERSION,
            'm' => 'v' . str_replace('.', '-', HYW_ELEMENTS_VERSION),
            'css' => $styles,
            'js' => $has_script,
            'note' => current_user_can('manage_options')
                /* translators: %s: plugin version */
                ? sprintf(__('هوشیار ووکامرس: فایل‌های CSS یا JS این افزونه از کش قدیمی بارگذاری شده‌اند و با نسخه نصب‌شده (%s) یکی نیستند. کش سایت، افزونه بهینه‌ساز و CDN را پاک کنید. این پیام فقط به مدیر سایت نمایش داده می‌شود.', 'hooshyar-woo-elements'), HYW_ELEMENTS_VERSION)
                : '',
        ];
        $script = <<<'JS'
(function(w,d,c){
function onBuy(e){var t=e.target&&e.target.closest?e.target.closest('.hyw-add-cart[data-hyw-native]'):null;if(!t||!w.wc_add_to_cart_params)return;
var k=t.closest('.hyw-product'),i=k?k.querySelector('.hyw-qty-input'):null,q=i?Math.max(1,parseInt(i.value,10)||1):0;
if(q){t.setAttribute('data-quantity',q);if(w.jQuery)w.jQuery(t).data('quantity',q)}
if(w.HYWElementsJS!==c.v){t.classList.add('is-loading');w.setTimeout(function(){t.classList.remove('is-loading')},0)}}
d.addEventListener('click',onBuy,true);
function check(){try{var el=d.querySelector('.hyw-widget'),stale=[];if(!el||!w.getComputedStyle)return;var s=w.getComputedStyle(el);
if(c.css.length&&s.getPropertyValue('--hyw-accent').trim()&&s.getPropertyValue('--hyw-css').trim()!==c.m){stale.push('CSS');c.css.forEach(function(u){var l=d.createElement('link');l.rel='stylesheet';l.href=u;l.setAttribute('data-hyw-fresh','1');d.head.appendChild(l)})}
if(c.js&&((w.HYWElements&&w.HYWElementsJS!==c.v)||(w.HYW&&w.HYW.version!==c.v)))stale.push('JS');
if(!stale.length)return;
if(w.console&&console.warn)console.warn('Hooshyar WooCommerce Elements '+c.v+': outdated '+stale.join(' + ')+' served from a cache. Purge the site, optimiser and CDN caches.');
if(!c.note)return;try{if(w.sessionStorage.getItem('hywStale')===c.v)return}catch(x){}
var n=d.createElement('div'),b=d.createElement('button');n.setAttribute('role','alert');n.setAttribute('dir','rtl');n.style.cssText='position:fixed;z-index:999999;left:12px;right:12px;bottom:12px;max-width:560px;margin:0 auto;padding:12px 14px;border-radius:10px;background:#1f2329;color:#fff;font-size:13px;line-height:1.9;text-align:start;box-shadow:0 10px 30px rgba(0,0,0,.25);display:flex;gap:10px;align-items:flex-start';
n.appendChild(d.createTextNode(c.note+' ['+stale.join(' + ')+']'));b.type='button';b.textContent='×';b.setAttribute('aria-label','close');b.style.cssText='flex:0 0 auto;border:0;background:none;color:inherit;font-size:20px;line-height:1;cursor:pointer;padding:0 4px';
b.addEventListener('click',function(){n.remove();try{w.sessionStorage.setItem('hywStale',c.v)}catch(x){}});n.appendChild(b);d.body.appendChild(n)}catch(x){}}
if(d.readyState==='complete')w.setTimeout(check,0);else w.addEventListener('load',function(){w.setTimeout(check,0)});
})(window,document,
JS;
        echo "\n<script id=\"hyw-asset-guard\">" . $script . wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ");</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static script plus JSON-encoded data.
    }

    /** Preview iframe: load everything so freshly dropped widgets are styled before their depends are resolved. */
    public function enqueue_preview_assets() {
        if (!self::can_register_assets()) return;
        $this->register_assets();
        foreach (['hyw-elements', 'hyw-hero', 'hyw-articles', 'hyw-brands'] as $handle) wp_enqueue_style($handle);
        wp_enqueue_script('hyw-elements');
    }

    /** Editor panel: nothing but a tiny icon tint for our category. */
    public function enqueue_editor_styles() {
        if (!self::can_register_assets()) return;
        wp_register_style('hyw-editor', false, [], HYW_ELEMENTS_VERSION);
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
        // The visitor is sent to the cart / checkout right after this answer: queue WooCommerce's "added to
        // your cart" message for that page, as WooCommerce does for its own redirect.
        $leaving = isset($_POST['after']) && in_array($_POST['after'], ['cart', 'checkout'], true); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput
        if ($leaving && function_exists('wc_add_to_cart_message')) wc_add_to_cart_message([$product_id => $quantity], true);
        WC_AJAX::get_refreshed_fragments();
    }
}
