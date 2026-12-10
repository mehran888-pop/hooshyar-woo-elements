<?php
namespace Hooshyar\WooElements;

if (!defined('ABSPATH')) {
    exit;
}

final class Assets {
    private static $registered = false;

    const STYLE = 'hyw-elements-v2';
    const SCRIPT = 'hyw-elements-v2';

    public static function register() {
        $allowed_hooks = ['wp_enqueue_scripts', 'admin_enqueue_scripts', 'login_enqueue_scripts'];
        if (self::$registered || !in_array(current_filter(), $allowed_hooks, true)) {
            return;
        }

        $style_path = dirname(HYW_ELEMENTS_FILE) . '/assets/css/frontend.css';
        $script_path = dirname(HYW_ELEMENTS_FILE) . '/assets/js/frontend.js';
        $style_version = HYW_ELEMENTS_VERSION . '.' . (is_file($style_path) ? (string) filemtime($style_path) : '0');
        $script_version = HYW_ELEMENTS_VERSION . '.' . (is_file($script_path) ? (string) filemtime($script_path) : '0');

        wp_register_style(
            self::STYLE,
            plugins_url('assets/css/frontend.css', HYW_ELEMENTS_FILE),
            [],
            $style_version
        );
        wp_register_script(
            self::SCRIPT,
            plugins_url('assets/js/frontend.js', HYW_ELEMENTS_FILE),
            [],
            $script_version,
            true
        );
        self::$registered = true;
    }
}
