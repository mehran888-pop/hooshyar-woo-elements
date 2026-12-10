<?php
namespace Hooshyar\WooElements\Widgets;

use Hooshyar\WooElements\Abstract_Widget;

if (!defined('ABSPATH')) {
    exit;
}

final class Category_Circles extends Abstract_Widget {
    public function get_name() {
        return 'hyw_category_circles';
    }

    public function get_title() {
        return __('دسته‌بندی‌های گرد', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return 'eicon-circle';
    }

    protected function register_controls() {
        $this->register_section_controls(__('دسته‌بندی‌های محبوب', 'hooshyar-woo-elements'));

        $this->start_controls_section('hyw_categories_content', [
            'label' => __('دسته‌بندی‌ها', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $this->add_control('category_selection', [
            'label' => __('انتخاب دسته‌های مشخص', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT2,
            'options' => $this->term_options('product_cat', false),
            'multiple' => true,
            'label_block' => true,
            'description' => __('اگر چیزی انتخاب نشود، دسته‌های دارای محصول نمایش داده می‌شوند.', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('category_count', [
            'label' => __('حداکثر تعداد', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 3,
            'max' => 18,
            'step' => 1,
            'default' => 8,
        ]);
        $this->add_responsive_control('category_columns', [
            'label' => __('ستون در هر ردیف', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '8' => '۸'],
            'default' => '6',
            'tablet_default' => '5',
            'mobile_default' => '4',
            'selectors' => ['{{WRAPPER}} .hyw-category-grid' => '--hyw-columns: {{VALUE}};'],
        ]);
        $this->add_control('category_hide_empty', [
            'label' => __('مخفی‌کردن دسته‌های خالی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('category_show_count', [
            'label' => __('نمایش تعداد محصول', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => '',
        ]);
        $this->end_controls_section();
        $this->register_common_style_controls();
    }

    protected function render() {
        if (!taxonomy_exists('product_cat')) {
            return;
        }

        $settings = $this->get_settings_for_display();
        $count = $this->setting_int($settings, 'category_count', 8, 3, 18);
        $selected_ids = $this->selected_ids($settings['category_selection'] ?? []);
        $args = [
            'taxonomy' => 'product_cat',
            'hide_empty' => ($settings['category_hide_empty'] ?? 'yes') === 'yes',
            'number' => $count,
            'orderby' => $selected_ids ? 'include' : 'name',
            'order' => 'ASC',
        ];
        if ($selected_ids) {
            $args['include'] = $selected_ids;
        }
        $terms = get_terms($args);

        $this->open_widget('hyw-category-widget');
        $this->render_section_header($settings, __('دسته‌بندی‌های محبوب', 'hooshyar-woo-elements'));
        if (is_wp_error($terms) || !$terms) {
            $this->render_empty_state(__('دسته‌بندی‌ای برای نمایش پیدا نشد.', 'hooshyar-woo-elements'));
            echo '</section>';
            return;
        }

        echo '<div class="hyw-category-grid" role="list" aria-label="' . esc_attr__('دسته‌بندی محصولات', 'hooshyar-woo-elements') . '">';
        foreach ($terms as $term) {
            $url = get_term_link($term);
            if (is_wp_error($url)) {
                continue;
            }
            $image_id = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
            $image_alt = sprintf(__('تصویر دستهٔ %s', 'hooshyar-woo-elements'), $term->name);

            echo '<a class="hyw-category-card" role="listitem" href="' . esc_url($url) . '">';
            echo '<span class="hyw-category-card__frame">';
            if ($image_id) {
                echo wp_kses_post(wp_get_attachment_image($image_id, 'woocommerce_thumbnail', false, [
                    'class' => 'hyw-category-card__image',
                    'alt' => $image_alt,
                    'loading' => 'lazy',
                    'decoding' => 'async',
                ]));
            } else {
                $initial = function_exists('mb_substr') ? mb_substr($term->name, 0, 1, 'UTF-8') : '✦';
                echo '<span class="hyw-category-card__placeholder" aria-hidden="true">' . esc_html($initial) . '</span>';
            }
            echo '</span><span class="hyw-category-card__name">' . esc_html($term->name) . '</span>';
            if (($settings['category_show_count'] ?? '') === 'yes') {
                echo '<span class="hyw-category-card__count">' . esc_html(sprintf(_n('%s محصول', '%s محصول', (int) $term->count, 'hooshyar-woo-elements'), number_format_i18n((int) $term->count))) . '</span>';
            }
            echo '</a>';
        }
        echo '</div></section>';
    }
}
