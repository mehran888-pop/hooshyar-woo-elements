<?php
namespace Hooshyar\WooElements\Widgets;

use Hooshyar\WooElements\Abstract_Widget;

if (!defined('ABSPATH')) {
    exit;
}

final class Hero_Banner extends Abstract_Widget {
    public function get_name() {
        return 'hyw_hero_banner';
    }

    public function get_title() {
        return __('بنر معرفی', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return 'eicon-banner';
    }

    protected function register_controls() {
        $this->start_controls_section('hyw_hero_content', [
            'label' => __('محتوای بنر', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $this->add_control('hero_eyebrow', [
            'label' => __('برچسب کوچک', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('انتخاب امروز', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('hero_title', [
            'label' => __('عنوان اصلی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'rows' => 3,
            'default' => __('برای لحظه‌های بهتر، انتخابی تازه', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('hero_text', [
            'label' => __('توضیح', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'rows' => 3,
            'default' => __('کالکشن منتخب ما را ببینید؛ ساده، کاربردی و ساخته‌شده برای استفادهٔ هر روز.', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('hero_image', [
            'label' => __('تصویر', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::MEDIA,
            'default' => [],
        ]);
        $this->add_control('hero_button_text', [
            'label' => __('متن دکمه', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('مشاهدهٔ مجموعه', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('hero_button_link', [
            'label' => __('پیوند دکمه', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::URL,
            'default' => ['url' => ''],
            'placeholder' => 'https://',
        ]);
        $this->add_control('hero_image_side', [
            'label' => __('جای تصویر', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'start' => __('سمت راست', 'hooshyar-woo-elements'),
                'end' => __('سمت چپ', 'hooshyar-woo-elements'),
            ],
            'default' => 'end',
        ]);
        $this->end_controls_section();
        $this->register_common_style_controls();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $image = $settings['hero_image'] ?? [];
        $image_id = is_array($image) ? absint($image['id'] ?? 0) : 0;
        $side = ($settings['hero_image_side'] ?? 'end') === 'start' ? 'image-start' : 'image-end';
        $button = $settings['hero_button_link'] ?? [];
        $button_url = is_array($button) ? ($button['url'] ?? '') : '';
        $button_target = is_array($button) && !empty($button['is_external']) ? ' target="_blank"' : '';
        $button_rel = is_array($button) && !empty($button['nofollow']) ? ' rel="nofollow noopener"' : (!empty($button_target) ? ' rel="noopener"' : '');

        $this->open_widget('hyw-hero ' . $side);
        echo '<div class="hyw-hero__copy">';
        if (!empty($settings['hero_eyebrow'])) {
            echo '<span class="hyw-hero__eyebrow"><span aria-hidden="true"></span>' . esc_html($settings['hero_eyebrow']) . '</span>';
        }
        if (!empty($settings['hero_title'])) {
            echo '<h2 class="hyw-hero__title">' . nl2br(esc_html($settings['hero_title'])) . '</h2>';
        }
        if (!empty($settings['hero_text'])) {
            echo '<p class="hyw-hero__text">' . nl2br(esc_html($settings['hero_text'])) . '</p>';
        }
        if ($button_url && !empty($settings['hero_button_text'])) {
            echo '<a class="hyw-button" href="' . esc_url($button_url) . '"' . $button_target . $button_rel . '>';
            echo esc_html($settings['hero_button_text']) . '<span aria-hidden="true">←</span></a>';
        }
        echo '</div><div class="hyw-hero__art">';
        echo '<span class="hyw-hero__orb hyw-hero__orb--one" aria-hidden="true"></span><span class="hyw-hero__orb hyw-hero__orb--two" aria-hidden="true"></span>';
        if ($image_id) {
            echo '<figure class="hyw-hero__image">' . wp_kses_post(wp_get_attachment_image($image_id, 'large', false, [
                'loading' => 'eager',
                'fetchpriority' => 'high',
                'decoding' => 'async',
                'alt' => wp_strip_all_tags($settings['hero_title'] ?? ''),
            ])) . '</figure>';
        } else {
            echo '<div class="hyw-hero__placeholder" aria-hidden="true"><span>HYW</span></div>';
        }
        echo '</div></section>';
    }
}
