<?php
namespace Hooshyar\WooElements\Widgets;

use Hooshyar\WooElements\Abstract_Widget;

if (!defined('ABSPATH')) {
    exit;
}

final class Post_Cards extends Abstract_Widget {
    public function get_name() {
        return 'hyw_post_cards';
    }

    public function get_title() {
        return __('تازه‌های مجله', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return 'eicon-posts-grid';
    }

    protected function register_controls() {
        $this->register_section_controls(__('از مجلهٔ ما', 'hooshyar-woo-elements'));

        $this->start_controls_section('hyw_posts_content', [
            'label' => __('نوشته‌ها', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $this->add_control('post_categories', [
            'label' => __('محدود به دسته‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT2,
            'options' => $this->term_options('category', false),
            'multiple' => true,
            'label_block' => true,
        ]);
        $this->add_control('post_count', [
            'label' => __('تعداد نوشته‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 2,
            'max' => 12,
            'step' => 1,
            'default' => 3,
        ]);
        $this->add_responsive_control('post_columns', [
            'label' => __('ستون در هر ردیف', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴'],
            'default' => '3',
            'tablet_default' => '2',
            'mobile_default' => '1',
            'selectors' => ['{{WRAPPER}} .hyw-post-grid' => '--hyw-columns: {{VALUE}};'],
        ]);
        $this->add_control('post_excerpt_words', [
            'label' => __('تعداد واژهٔ چکیده', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 0,
            'max' => 36,
            'step' => 1,
            'default' => 16,
        ]);
        $this->add_control('post_show_date', [
            'label' => __('نمایش تاریخ', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('post_read_more', [
            'label' => __('متن ادامه مطلب', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('ادامهٔ مطلب', 'hooshyar-woo-elements'),
        ]);
        $this->end_controls_section();
        $this->register_common_style_controls();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $count = $this->setting_int($settings, 'post_count', 3, 2, 12);
        $category_ids = $this->selected_ids($settings['post_categories'] ?? []);
        $query_args = [
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => $count,
            'ignore_sticky_posts' => true,
            'no_found_rows' => true,
        ];
        if ($category_ids) {
            $query_args['category__in'] = $category_ids;
        }
        $query = new \WP_Query($query_args);

        $this->open_widget('hyw-posts-widget');
        $this->render_section_header($settings, __('از مجلهٔ ما', 'hooshyar-woo-elements'));
        if (!$query->have_posts()) {
            $this->render_empty_state(__('نوشته‌ای برای نمایش پیدا نشد.', 'hooshyar-woo-elements'));
            echo '</section>';
            return;
        }

        echo '<div class="hyw-post-grid" role="list">';
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();
            $permalink = get_permalink($post_id);
            $categories = get_the_category($post_id);
            echo '<article class="hyw-post-card" role="listitem">';
            echo '<a class="hyw-post-card__media" href="' . esc_url($permalink) . '" aria-label="' . esc_attr(get_the_title($post_id)) . '">';
            if (has_post_thumbnail($post_id)) {
                echo wp_kses_post(get_the_post_thumbnail($post_id, 'large', [
                    'class' => 'hyw-post-card__image',
                    'loading' => 'lazy',
                    'decoding' => 'async',
                ]));
            } else {
                echo '<span class="hyw-post-card__placeholder" aria-hidden="true">' . esc_html__('مجله', 'hooshyar-woo-elements') . '</span>';
            }
            echo '</a><div class="hyw-post-card__body">';
            if (!empty($categories[0]) && !is_wp_error($categories[0])) {
                echo '<span class="hyw-post-card__category">' . esc_html($categories[0]->name) . '</span>';
            }
            if (($settings['post_show_date'] ?? 'yes') === 'yes') {
                echo '<time class="hyw-post-card__date" datetime="' . esc_attr(get_the_date(DATE_W3C, $post_id)) . '">' . esc_html(get_the_date('', $post_id)) . '</time>';
            }
            echo '<h3 class="hyw-post-card__title"><a href="' . esc_url($permalink) . '">' . esc_html(get_the_title($post_id)) . '</a></h3>';
            $words = $this->setting_int($settings, 'post_excerpt_words', 16, 0, 36);
            if ($words > 0) {
                $excerpt = wp_trim_words(wp_strip_all_tags(get_the_excerpt($post_id)), $words);
                if ($excerpt !== '') {
                    echo '<p class="hyw-post-card__excerpt">' . esc_html($excerpt) . '</p>';
                }
            }
            if (!empty($settings['post_read_more'])) {
                echo '<a class="hyw-post-card__more" href="' . esc_url($permalink) . '">' . esc_html($settings['post_read_more']) . '<span aria-hidden="true">←</span></a>';
            }
            echo '</div></article>';
        }
        echo '</div></section>';
        wp_reset_postdata();
    }
}
