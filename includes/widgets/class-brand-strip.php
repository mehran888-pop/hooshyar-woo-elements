<?php
namespace Hooshyar\WooElements\Widgets;

use Hooshyar\WooElements\Abstract_Widget;

if (!defined('ABSPATH')) {
    exit;
}

final class Brand_Strip extends Abstract_Widget {
    public function get_name() {
        return 'hyw_brand_strip';
    }

    public function get_title() {
        return __('نشان‌های برند', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return 'eicon-logo';
    }

    protected function register_controls() {
        $this->register_section_controls(__('برندهای منتخب', 'hooshyar-woo-elements'));

        $this->start_controls_section('hyw_brands_content', [
            'label' => __('برندها', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $repeater = new \Elementor\Repeater();
        $repeater->add_control('brand_name', [
            'label' => __('نام برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('برند تازه', 'hooshyar-woo-elements'),
            'label_block' => true,
        ]);
        $repeater->add_control('brand_logo', [
            'label' => __('لوگو', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::MEDIA,
            'default' => [],
        ]);
        $repeater->add_control('brand_url', [
            'label' => __('پیوند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::URL,
            'default' => ['url' => ''],
            'placeholder' => 'https://',
        ]);
        $this->add_control('brands', [
            'label' => __('فهرست برندها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::REPEATER,
            'fields' => $repeater->get_controls(),
            'title_field' => '{{{ brand_name }}}',
            'default' => [],
        ]);
        $this->add_responsive_control('brand_columns', [
            'label' => __('تعداد ستون', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶'],
            'default' => '5',
            'tablet_default' => '4',
            'mobile_default' => '2',
            'selectors' => ['{{WRAPPER}} .hyw-brand-grid' => '--hyw-columns: {{VALUE}};'],
        ]);
        $this->add_control('brand_show_name', [
            'label' => __('نمایش نام برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->end_controls_section();
        $this->register_common_style_controls();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $brands = is_array($settings['brands'] ?? null) ? $settings['brands'] : [];

        $this->open_widget('hyw-brand-widget');
        $this->render_section_header($settings, __('برندهای منتخب', 'hooshyar-woo-elements'));
        if (!$brands) {
            $this->render_empty_state(__('برای نمایش، یک یا چند برند اضافه کنید.', 'hooshyar-woo-elements'));
            echo '</section>';
            return;
        }

        echo '<div class="hyw-brand-grid" role="list">';
        foreach ($brands as $brand) {
            if (!is_array($brand)) {
                continue;
            }
            $name = trim((string) ($brand['brand_name'] ?? ''));
            $logo = $brand['brand_logo'] ?? [];
            $logo_id = is_array($logo) ? absint($logo['id'] ?? 0) : 0;
            $link = $brand['brand_url'] ?? [];
            $url = is_array($link) ? ($link['url'] ?? '') : '';
            $target = is_array($link) && !empty($link['is_external']) ? ' target="_blank"' : '';
            $rel = is_array($link) && !empty($link['nofollow']) ? ' rel="nofollow noopener"' : (!empty($target) ? ' rel="noopener"' : '');
            $tag = $url ? 'a' : 'div';

            echo '<' . $tag . ' class="hyw-brand-card" role="listitem"' . ($url ? ' href="' . esc_url($url) . '"' . $target . $rel : '') . '>';
            echo '<span class="hyw-brand-card__logo">';
            if ($logo_id) {
                echo wp_kses_post(wp_get_attachment_image($logo_id, 'medium', false, [
                    'class' => 'hyw-brand-card__image',
                    'alt' => $name,
                    'loading' => 'lazy',
                    'decoding' => 'async',
                ]));
            } else {
                $initial = $name !== '' ? (function_exists('mb_substr') ? mb_substr($name, 0, 1, 'UTF-8') : '✦') : 'H';
                echo '<span class="hyw-brand-card__placeholder" aria-hidden="true">' . esc_html($initial) . '</span>';
            }
            echo '</span>';
            if (($settings['brand_show_name'] ?? 'yes') === 'yes' && $name !== '') {
                echo '<span class="hyw-brand-card__name">' . esc_html($name) . '</span>';
            }
            echo '</' . $tag . '>';
        }
        echo '</div></section>';
    }
}
