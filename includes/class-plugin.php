<?php
namespace Hooshyar\WooElements;

if (!defined('ABSPATH')) {
    exit;
}

final class Plugin {
    private static $instance = null;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {}

    public function boot() {
        add_action('plugins_loaded', [$this, 'load'], 20);
    }

    public function load() {
        if (!class_exists('WooCommerce') || !did_action('elementor/loaded')) {
            add_action('admin_notices', [$this, 'dependency_notice']);
            return;
        }

        // WordPress 6.3+ requires registration on an enqueue hook. Register early
        // within both contexts so Elementor resolves widget dependencies safely.
        add_action('wp_enqueue_scripts', [Assets::class, 'register'], 1);
        add_action('admin_enqueue_scripts', [Assets::class, 'register'], 1);
        add_action('login_enqueue_scripts', [Assets::class, 'register'], 1);
        add_action('elementor/elements/categories_registered', [$this, 'register_category']);

        if (did_action('elementor/init')) {
            $this->load_widget_classes();
        } else {
            add_action('elementor/init', [$this, 'load_widget_classes'], 20);
        }
    }

    public function load_widget_classes() {
        if (!class_exists('Elementor\\Widget_Base')) {
            add_action('admin_notices', [$this, 'dependency_notice']);
            return;
        }

        require_once __DIR__ . '/abstract-widget.php';
        require_once __DIR__ . '/widgets/class-product-showcase.php';
        require_once __DIR__ . '/widgets/class-category-circles.php';
        require_once __DIR__ . '/widgets/class-hero-banner.php';
        require_once __DIR__ . '/widgets/class-post-cards.php';
        require_once __DIR__ . '/widgets/class-brand-strip.php';
        add_action('elementor/widgets/register', [$this, 'register_widgets']);
    }

    public function register_category($manager) {
        $manager->add_category('hyw-elements', [
            'title' => __('هوشیار | فروشگاهی', 'hooshyar-woo-elements'),
            'icon' => 'eicon-bag-light',
        ]);
    }

    public function register_widgets($manager) {
        $manager->register(new Widgets\Product_Showcase());
        $manager->register(new Widgets\Category_Circles());
        $manager->register(new Widgets\Hero_Banner());
        $manager->register(new Widgets\Post_Cards());
        $manager->register(new Widgets\Brand_Strip());
    }

    public function dependency_notice() {
        if (!is_admin() || !current_user_can('activate_plugins')) {
            return;
        }

        echo '<div class="notice notice-warning"><p><strong>Hooshyar WooCommerce Elements 2:</strong> ';
        echo esc_html__('برای فعال‌شدن ابزارک‌ها، WooCommerce و Elementor باید نصب و فعال باشند.', 'hooshyar-woo-elements');
        echo '</p></div>';
    }
}
