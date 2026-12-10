<?php
namespace Hooshyar\WooElements\Widgets;

use Hooshyar\WooElements\Abstract_Widget;

if (!defined('ABSPATH')) {
    exit;
}

final class Product_Showcase extends Abstract_Widget {
    public function get_name() {
        return 'hyw_product_showcase';
    }

    public function get_title() {
        return __('منتخب محصولات', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return 'eicon-products';
    }

    protected function register_controls() {
        $this->register_section_controls(__('پیشنهادهای فروشگاه', 'hooshyar-woo-elements'));

        $this->start_controls_section('hyw_products_query', [
            'label' => __('نمایش محصولات', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $this->add_control('product_source', [
            'label' => __('نوع محصولات', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'latest' => __('تازه‌ترین', 'hooshyar-woo-elements'),
                'sale' => __('تخفیف‌دار', 'hooshyar-woo-elements'),
                'featured' => __('ویژه', 'hooshyar-woo-elements'),
                'popular' => __('پرفروش', 'hooshyar-woo-elements'),
                'top_rated' => __('محبوب‌ترین', 'hooshyar-woo-elements'),
            ],
            'default' => 'latest',
        ]);
        $this->add_control('product_categories', [
            'label' => __('محدود به دسته‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT2,
            'options' => $this->term_options('product_cat', false),
            'multiple' => true,
            'label_block' => true,
        ]);
        $this->add_control('product_count', [
            'label' => __('تعداد محصولات', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 2,
            'max' => 16,
            'step' => 1,
            'default' => 8,
        ]);
        $this->add_responsive_control('product_columns', [
            'label' => __('ستون در هر ردیف', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵'],
            'default' => '4',
            'tablet_default' => '3',
            'mobile_default' => '2',
            'selectors' => ['{{WRAPPER}} .hyw-product-showcase__track' => '--hyw-columns: {{VALUE}};'],
        ]);
        $this->add_control('product_layout', [
            'label' => __('چیدمان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'grid' => __('شبکه‌ای', 'hooshyar-woo-elements'),
                'rail' => __('ردیف پیمایشی', 'hooshyar-woo-elements'),
            ],
            'default' => 'grid',
        ]);
        $this->add_control('show_product_rating', [
            'label' => __('نمایش امتیاز', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_sale_badge', [
            'label' => __('نشان تخفیف', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_product_button', [
            'label' => __('دکمه خرید', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->end_controls_section();
        $this->register_common_style_controls();
    }

    protected function render() {
        if (!function_exists('wc_get_products')) {
            return;
        }

        $settings = $this->get_settings_for_display();
        $products = $this->query_products($settings);
        $layout = ($settings['product_layout'] ?? 'grid') === 'rail' ? 'rail' : 'grid';

        $this->open_widget('hyw-product-showcase');
        $this->render_section_header($settings, __('پیشنهادهای فروشگاه', 'hooshyar-woo-elements'));

        if (!$products) {
            $this->render_empty_state(__('محصولی برای نمایش پیدا نشد.', 'hooshyar-woo-elements'));
            echo '</section>';
            return;
        }

        if ($layout === 'rail') {
            echo '<div class="hyw-carousel" data-hyw-carousel>';
            $this->render_carousel_controls(__('محصولات فروشگاه', 'hooshyar-woo-elements'));
        }

        $track_class = 'hyw-product-showcase__track' . ($layout === 'rail' ? ' is-rail' : '');
        echo '<div class="' . esc_attr($track_class) . '" role="list" aria-label="' . esc_attr__('محصولات فروشگاه', 'hooshyar-woo-elements') . '"' . ($layout === 'rail' ? ' tabindex="0" data-hyw-track' : '') . '>';
        $first_product = true;
        foreach ($products as $product) {
            if ($product instanceof \WC_Product) {
                $this->render_product_card($product, $settings, $first_product);
                $first_product = false;
            }
        }
        echo '</div>';
        if ($layout === 'rail') {
            echo '</div>';
        }
        echo '</section>';
    }

    private function query_products($settings) {
        $count = $this->setting_int($settings, 'product_count', 8, 2, 16);
        $args = [
            'status' => 'publish',
            'limit' => $count,
            'return' => 'objects',
            'orderby' => 'date',
            'order' => 'DESC',
        ];

        $source = $settings['product_source'] ?? 'latest';
        if ($source === 'sale') {
            $args['on_sale'] = true;
        } elseif ($source === 'featured') {
            $args['featured'] = true;
        } elseif ($source === 'popular') {
            $args['orderby'] = 'popularity';
        } elseif ($source === 'top_rated') {
            $args['orderby'] = 'rating';
        }

        $category_ids = $this->selected_ids($settings['product_categories'] ?? []);
        if ($category_ids) {
            $terms = get_terms([
                'taxonomy' => 'product_cat',
                'hide_empty' => false,
                'include' => $category_ids,
            ]);
            if (is_wp_error($terms) || !$terms) {
                return [];
            }
            $slugs = wp_list_pluck($terms, 'slug');
            $args['category'] = array_values(array_unique($slugs));
        }

        $products = wc_get_products($args);
        return is_array($products) ? $products : [];
    }

    private function render_product_card($product, $settings, $is_first = false) {
        $product_id = $product->get_id();
        $permalink = get_permalink($product_id);
        $main_image_id = (int) $product->get_image_id();
        $gallery_ids = $product->get_gallery_image_ids();
        $alternate_image_id = !empty($gallery_ids[0]) ? (int) $gallery_ids[0] : 0;
        $image_attributes = [
            'class' => 'hyw-product-card__image hyw-product-card__image--main',
            'loading' => $is_first ? 'eager' : 'lazy',
            'decoding' => 'async',
        ];
        if ($is_first) {
            $image_attributes['fetchpriority'] = 'high';
        }

        echo '<article class="hyw-product-card" role="listitem">';
        echo '<a class="hyw-product-card__media" href="' . esc_url($permalink) . '" aria-label="' . esc_attr($product->get_name()) . '">';
        if ($main_image_id) {
            echo wp_kses_post(wp_get_attachment_image($main_image_id, 'woocommerce_thumbnail', false, $image_attributes));
        } else {
            echo wp_kses_post(wc_placeholder_img('woocommerce_thumbnail', $image_attributes));
        }
        if ($alternate_image_id && $alternate_image_id !== $main_image_id) {
            echo wp_kses_post(wp_get_attachment_image($alternate_image_id, 'woocommerce_thumbnail', false, [
                'class' => 'hyw-product-card__image hyw-product-card__image--alternate',
                'alt' => '',
                'aria-hidden' => 'true',
                'loading' => 'lazy',
                'decoding' => 'async',
            ]));
        }
        if (($settings['show_sale_badge'] ?? 'yes') === 'yes' && $product->is_on_sale()) {
            echo '<span class="hyw-product-card__badge">' . esc_html__('تخفیف ویژه', 'hooshyar-woo-elements') . '</span>';
        }
        echo '<span class="hyw-product-card__view" aria-hidden="true">' . esc_html__('مشاهده', 'hooshyar-woo-elements') . '<span>←</span></span>';
        echo '</a><div class="hyw-product-card__body">';
        echo '<h3 class="hyw-product-card__title"><a href="' . esc_url($permalink) . '">' . esc_html($product->get_name()) . '</a></h3>';
        if (($settings['show_product_rating'] ?? 'yes') === 'yes') {
            $rating = wc_get_rating_html($product->get_average_rating(), $product->get_rating_count());
            if ($rating) {
                echo '<div class="hyw-product-card__rating">' . wp_kses_post($rating) . '</div>';
            }
        }
        echo '<div class="hyw-product-card__footer"><div class="hyw-product-card__price">' . wp_kses_post($product->get_price_html()) . '</div>';
        if (($settings['show_product_button'] ?? 'yes') === 'yes') {
            $can_purchase = $product->is_purchasable() && $product->is_in_stock();
            $button_url = $can_purchase ? $product->add_to_cart_url() : $permalink;
            $button_label = $can_purchase ? $product->add_to_cart_text() : __('مشاهده محصول', 'hooshyar-woo-elements');
            $button_class = 'hyw-product-card__cta' . ($can_purchase ? '' : ' is-unavailable');
            $icon = $can_purchase ? '＋' : '↗';
            echo '<a class="' . esc_attr($button_class) . '" href="' . esc_url($button_url) . '" aria-label="' . esc_attr($button_label . ': ' . $product->get_name()) . '"><span aria-hidden="true">' . esc_html($icon) . '</span></a>';
        }
        echo '</div></div></article>';
    }

    private function render_carousel_controls($label) {
        echo '<div class="hyw-carousel__controls" aria-label="' . esc_attr($label) . '">';
        echo '<button type="button" class="hyw-carousel__button" data-hyw-scroll="next" aria-label="' . esc_attr__('بعدی', 'hooshyar-woo-elements') . '"><span aria-hidden="true">←</span></button>';
        echo '<button type="button" class="hyw-carousel__button" data-hyw-scroll="previous" aria-label="' . esc_attr__('قبلی', 'hooshyar-woo-elements') . '"><span aria-hidden="true">→</span></button>';
        echo '</div>';
    }
}
