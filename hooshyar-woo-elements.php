<?php
/**
 * Plugin Name: Hooshyar WooCommerce Elements
 * Description: ابزارک‌های سبک، واکنش‌گرا و فارسی‌محور برای فروشگاه‌های WooCommerce و صفحه‌ساز Elementor.
 * Version: 2.0.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce, elementor
 * Author: Hooshyar
 * Text Domain: hooshyar-woo-elements
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HYW_ELEMENTS_FILE', __FILE__);
define('HYW_ELEMENTS_VERSION', '2.0.0');

require_once __DIR__ . '/includes/class-assets.php';
require_once __DIR__ . '/includes/class-plugin.php';

\Hooshyar\WooElements\Plugin::instance()->boot();
