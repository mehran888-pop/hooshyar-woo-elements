<?php
/**
 * Plugin Name: Hooshyar WooCommerce Elements
 * Description: مجموعه ابزارک‌های فروشگاهی ووکامرس و بازاریابی برای Elementor — محصولات، استوری دسته‌بندی، هیرو، مقالات و برندها با سیستم یکپارچه Layout، Skin و Carousel.
 * Version: 2.0.7
 * Author: Hooshyar
 * Text Domain: hooshyar-woo-elements
 * Requires Plugins: woocommerce, elementor
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Elementor tested up to: 4.4.3
 * WC requires at least: 7.0
 * WC tested up to: 11.3
 */
if (!defined('ABSPATH')) exit;

/*
 * Only one copy of the plugin can run. A second copy appears when the 2.x ZIP is installed next to an
 * older copy that sits in a differently named folder (for example "hooshyar-woo-elements-main" from a
 * GitHub download): both would declare the same classes and PHP would stop with a fatal error.
 * The copy that loads second stays dormant and tells the administrator what to do.
 * The class is kept in a separate file on purpose: PHP declares the classes of a file as soon as the
 * file is compiled, so class_exists() could not tell "declared by another copy" from "declared below".
 */
if (defined('HYW_ELEMENTS_VERSION') || class_exists('HYW_Elements_Plugin', false)) {
    if (!function_exists('hyw_elements_duplicate_notice')) {
        function hyw_elements_duplicate_notice() {
            if (!current_user_can('activate_plugins')) return;
            $running = defined('HYW_ELEMENTS_VERSION') ? HYW_ELEMENTS_VERSION : '1.x';
            echo '<div class="notice notice-error"><p><strong>Hooshyar WooCommerce Elements:</strong> '
                . esc_html(sprintf('دو نسخه از این افزونه هم‌زمان فعال است و فقط نسخه %s اجرا می‌شود. از صفحه «افزونه‌ها» نسخه قدیمی را غیرفعال و حذف کنید تا نسخه جدید فعال شود.', $running))
                . '</p></div>';
        }
        add_action('admin_notices', 'hyw_elements_duplicate_notice');
    }
    return;
}

define('HYW_ELEMENTS_VERSION', '2.0.7');
define('HYW_ELEMENTS_FILE', __FILE__);
define('HYW_ELEMENTS_DIR', __DIR__);

require_once __DIR__ . '/includes/class-hyw-plugin.php';
HYW_Elements_Plugin::instance();
