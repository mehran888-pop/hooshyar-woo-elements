<?php
if (!defined('ABSPATH')) exit;

class HYW_Category_Stories extends HYW_Widget_Base {
    public function get_name() {
        return 'hyw-category-stories';
    }

    public function get_title() {
        return __('استوری دسته‌بندی محصولات (هوشیار)', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return 'eicon-instagram-post';
    }

    protected function register_controls() {
        $this->start_controls_section('content', [
            'label' => __('محتوا', 'hooshyar-woo-elements'),
        ]);
        $this->add_heading_controls();

        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
        $options = [];
        if (!is_wp_error($terms)) {
            foreach ($terms as $term) {
                $options[$term->term_id] = $term->name;
            }
        }

        $this->add_control('category_ids', [
            'label' => __('انتخاب دسته‌بندی‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT2,
            'multiple' => true,
            'options' => $options,
            'label_block' => true,
        ]);
        $this->add_control('limit', [
            'label' => __('تعداد دسته‌بندی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1,
            'max' => 50,
            'default' => 12,
        ]);
        $this->add_control('hide_empty', [
            'label' => __('عدم نمایش دسته‌های خالی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('story_content_mode', [
            'label' => __('محتوای داخل استوری', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'latest_products' => __('محصولات جدید هر دسته (استوری اینستاگرامی)', 'hooshyar-woo-elements'),
                'category_cover' => __('تصویر دسته‌بندی و لینک مشاهده', 'hooshyar-woo-elements'),
            ],
            'default' => 'latest_products',
            'render_type' => 'template',
        ]);
        $this->add_control('story_product_limit', [
            'label' => __('تعداد محصولات جدید در هر دسته', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1,
            'max' => 12,
            'default' => 5,
            'condition' => ['story_content_mode' => 'latest_products'],
        ]);
        $this->add_control('story_autoplay', [
            'label' => __('پخش خودکار اسلایدهای استوری', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
            'condition' => ['story_content_mode' => 'latest_products'],
        ]);
        $this->add_control('story_duration', [
            'label' => __('زمان نمایش هر محصول (ثانیه)', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 2,
            'max' => 15,
            'default' => 5,
            'condition' => [
                'story_content_mode' => 'latest_products',
                'story_autoplay' => 'yes',
            ],
        ]);
        $this->add_control('image_size', [
            'label' => __('اندازه تصویر دسته', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['thumbnail' => __('کوچک', 'hooshyar-woo-elements'), 'medium' => __('متوسط', 'hooshyar-woo-elements'), 'large' => __('بزرگ', 'hooshyar-woo-elements')],
            'default' => 'medium',
            'condition' => ['story_content_mode' => 'category_cover'],
        ]);
        $this->add_control('show_title', [
            'label' => __('نمایش نام دسته‌بندی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('story_link_text', [
            'label' => __('متن دکمه مشاهده دسته', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('مشاهده محصولات', 'hooshyar-woo-elements'),
            'condition' => ['story_content_mode' => 'category_cover'],
        ]);
        $this->add_control('story_product_link_text', [
            'label' => __('متن لینک خرید در استوری محصول', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('مشاهده و خرید', 'hooshyar-woo-elements'),
            'condition' => ['story_content_mode' => 'latest_products'],
        ]);
        $this->end_controls_section();

        $this->start_controls_section('story_layout', [
            'label' => __('چیدمان و حرکت', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $this->add_control('story_layout_mode', [
            'label' => __('نوع چیدمان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'ring' => __('حلقه‌ای', 'hooshyar-woo-elements'),
                'carousel' => __('کاروسل', 'hooshyar-woo-elements'),
                'slider' => __('اسلایدی', 'hooshyar-woo-elements'),
            ],
            'default' => 'ring',
            'render_type' => 'template',
        ]);
        $this->add_responsive_control('items_per_view', [
            'label' => __('تعداد آیتم در هر ردیف / نما', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹'],
            'desktop_default' => '8',
            'tablet_default' => '5',
            'mobile_default' => '3',
            'selectors' => ['{{WRAPPER}} .hyw-stories' => '--hyw-items: {{VALUE}};'],
        ]);
        $this->add_control('story_alignment', [
            'label' => __('تراز افقی استوری‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::CHOOSE,
            'options' => [
                'flex-start' => ['title' => __('راست', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-right'],
                'center' => ['title' => __('وسط', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-center'],
                'flex-end' => ['title' => __('چپ', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-left'],
            ],
            'default' => 'center',
            'render_type' => 'template',
            'selectors' => ['{{WRAPPER}} .hyw-stories' => 'justify-content: {{VALUE}};'],
        ]);
        $carousel_condition = ['story_layout_mode' => ['carousel', 'slider']];
        $this->add_carousel_effect_control($carousel_condition);
        $this->add_control('navigation_position', [
            'label' => __('جایگاه فلش‌های ناوبری', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'none' => __('غیرفعال', 'hooshyar-woo-elements'),
                'top' => __('بالای اسلاید', 'hooshyar-woo-elements'),
                'bottom' => __('پایین اسلاید', 'hooshyar-woo-elements'),
                'both' => __('بالا و پایین', 'hooshyar-woo-elements'),
            ],
            'default' => 'bottom',
            'condition' => $carousel_condition,
        ]);
        $this->add_control('autoplay', [
            'label' => __('پخش خودکار', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => '',
            'condition' => $carousel_condition,
        ]);
        $this->add_control('infinite_loop', [
            'label' => __('حلقه بی‌نهایت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
            'condition' => $carousel_condition,
        ]);
        $this->add_control('autoplay_speed', [
            'label' => __('فاصله پخش خودکار (میلی‌ثانیه)', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1500,
            'max' => 12000,
            'step' => 500,
            'default' => 4500,
            'condition' => array_merge($carousel_condition, ['autoplay' => 'yes']),
        ]);
        $this->add_control('transition_speed', [
            'label' => __('سرعت انتقال اسلاید (میلی‌ثانیه)', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 150,
            'max' => 2000,
            'step' => 50,
            'default' => 450,
            'condition' => $carousel_condition,
        ]);
        $this->add_control('show_dots', [
            'label' => __('نمایش نقطه‌های پیمایش', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
            'condition' => $carousel_condition,
        ]);
        $this->end_controls_section();

        $this->start_controls_section('story_style', [
            'label' => __('استایل استوری', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        $this->add_responsive_control('story_size', [
            'label' => __('قطر تصویر استوری', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range' => ['px' => ['min' => 48, 'max' => 180]],
            'default' => ['size' => 82],
            'selectors' => ['{{WRAPPER}} .hyw-story-thumb' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_control('story_radius', [
            'label' => __('گردی تصویر', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['%', 'px'],
            'range' => ['%' => ['min' => 0, 'max' => 50], 'px' => ['min' => 0, 'max' => 40]],
            'default' => ['size' => 50, 'unit' => '%'],
            'selectors' => ['{{WRAPPER}} .hyw-story-thumb img' => 'border-radius: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_control('story_ring', [
            'label' => __('رنگ حلقه استوری', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#c49a52',
            'selectors' => ['{{WRAPPER}} .hyw-story-thumb' => 'border-color: {{VALUE}};'],
        ]);
        $this->add_control('story_ring_width', [
            'label' => __('ضخامت حلقه', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range' => ['px' => ['min' => 0, 'max' => 8]],
            'default' => ['size' => 2],
            'selectors' => ['{{WRAPPER}} .hyw-story-thumb' => 'border-width: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('story_gap_x', [
            'label' => __('فاصله افقی استوری‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 0, 'max' => 50], 'em' => ['min' => 0, 'max' => 3]],
            'default' => ['size' => 16],
            'selectors' => ['{{WRAPPER}} .hyw-stories' => 'column-gap: {{SIZE}}{{UNIT}}; --hyw-story-gap-x: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('story_gap_y', [
            'label' => __('فاصله عمودی استوری‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 0, 'max' => 50], 'em' => ['min' => 0, 'max' => 3]],
            'default' => ['size' => 16],
            'selectors' => ['{{WRAPPER}} .hyw-stories' => 'row-gap: {{SIZE}}{{UNIT}}; --hyw-story-gap-y: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_control('story_title_color', [
            'label' => __('رنگ نام دسته', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .hyw-story-title' => 'color: {{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_story_title_typography',
            'label' => __('تایپوگرافی نام دسته', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-story-title',
        ]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'hyw_story_shadow',
            'label' => __('سایه تصویر استوری', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-story-thumb',
        ]);
        $this->end_controls_section();

        $this->register_common_style_controls();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $layout = $settings['story_layout_mode'] ?? 'ring';
        if (!in_array($layout, ['ring', 'carousel', 'slider'], true)) {
            $layout = 'ring';
        }
        $story_content_mode = $settings['story_content_mode'] ?? 'latest_products';
        if (!in_array($story_content_mode, ['latest_products', 'category_cover'], true)) {
            $story_content_mode = 'latest_products';
        }
        $story_product_limit = max(1, min(12, (int) ($settings['story_product_limit'] ?? 5)));
        $story_autoplay = ($settings['story_autoplay'] ?? 'yes') === 'yes';
        $story_duration = max(2, min(15, (int) ($settings['story_duration'] ?? 5)));
        $story_link_text = trim((string) ($settings['story_link_text'] ?? __('مشاهده محصولات', 'hooshyar-woo-elements')));
        $story_product_link_text = trim((string) ($settings['story_product_link_text'] ?? __('مشاهده و خرید', 'hooshyar-woo-elements')));
        if ($story_link_text === '') {
            $story_link_text = __('مشاهده محصولات', 'hooshyar-woo-elements');
        }
        if ($story_product_link_text === '') {
            $story_product_link_text = __('مشاهده و خرید', 'hooshyar-woo-elements');
        }

        $args = [
            'taxonomy' => 'product_cat',
            'hide_empty' => ($settings['hide_empty'] ?? 'yes') === 'yes',
            'number' => max(1, min(50, (int) ($settings['limit'] ?? 12))),
            'orderby' => 'name',
            'order' => 'ASC',
        ];
        if (!empty($settings['category_ids'])) {
            $args['include'] = array_filter(array_map('absint', (array) $settings['category_ids']));
        }

        $terms = get_terms($args);
        if (is_wp_error($terms) || empty($terms)) {
            echo '<div class="hyw-widget hyw-empty">' . esc_html__('دسته‌بندی‌ای برای نمایش وجود ندارد.', 'hooshyar-woo-elements') . '</div>';
            return;
        }

        $stories = [];
        $story_alignments = [
            'flex-start' => 'start',
            'center' => 'center',
            'flex-end' => 'end',
        ];
        $story_alignment = $story_alignments[$settings['story_alignment'] ?? 'center'] ?? 'center';
        $is_carousel = in_array($layout, ['carousel', 'slider'], true);
        $navigation = $settings['navigation_position'] ?? 'bottom';
        $autoplay = ($settings['autoplay'] ?? '') === 'yes';
        $loop = ($settings['infinite_loop'] ?? 'yes') === 'yes';
        $speed = max(1500, min(12000, (int) ($settings['autoplay_speed'] ?? 4500)));
        $show_dots = ($settings['show_dots'] ?? 'yes') === 'yes';
        $transition_speed = max(150, min(2000, (int) ($settings['transition_speed'] ?? 450)));

        echo '<div class="hyw-widget hyw-story-widget ' . esc_attr($this->get_widget_layout_classes($settings)) . '" data-story-autoplay="' . ($story_autoplay ? '1' : '0') . '" data-story-duration="' . esc_attr($story_duration) . '">';
        $this->render_heading($settings, __('دسته‌بندی‌های محبوب', 'hooshyar-woo-elements'));

        if ($is_carousel) {
            echo '<div class="hyw-carousel hyw-story-carousel" data-hyw-carousel="1" data-effect="' . esc_attr($this->get_carousel_effect($settings)) . '" data-autoplay="' . ($autoplay ? '1' : '0') . '" data-loop="' . ($loop ? '1' : '0') . '" data-speed="' . esc_attr($speed) . '" data-transition-speed="' . esc_attr($transition_speed) . '" style="--hyw-transition-duration:' . esc_attr($transition_speed) . 'ms" data-step="' . ($layout === 'slider' ? 'page' : 'card') . '">';
            if (in_array($navigation, ['top', 'both'], true)) {
                $this->render_carousel_navigation('top');
            }
        }

        $stories_markup = '<div class="hyw-stories hyw-carousel-track hyw-layout-' . esc_attr($layout) . ' hyw-story-align-' . esc_attr($story_alignment) . '" data-carousel-track role="list" aria-label="' . esc_attr__('استوری دسته‌بندی محصولات', 'hooshyar-woo-elements') . '">';
        echo $stories_markup;
        foreach ($terms as $term) {
            $url = get_term_link($term);
            if (is_wp_error($url)) {
                continue;
            }

            $thumbnail_id = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
            $category_image = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, $settings['image_size'] ?? 'medium') : false;
            if (!$category_image) {
                $category_image = wc_placeholder_img_src();
            }

            $story_products = [];
            if ($story_content_mode === 'latest_products') {
                $products = wc_get_products([
                    'status' => 'publish',
                    'limit' => $story_product_limit,
                    'orderby' => 'date',
                    'order' => 'DESC',
                    'category' => [$term->slug],
                    'visibility' => 'visible',
                    'return' => 'objects',
                ]);
                foreach ($products as $product) {
                    if (!$product instanceof WC_Product) {
                        continue;
                    }
                    $product_image = $product->get_image_id()
                        ? wp_get_attachment_image_url($product->get_image_id(), 'large')
                        : false;
                    if (!$product_image) {
                        $product_image = $category_image;
                    }
                    $story_products[] = [
                        'id' => (int) $product->get_id(),
                        'title' => $product->get_name(),
                        'image' => $product_image,
                        'url' => get_permalink($product->get_id()),
                        'price' => trim(wp_strip_all_tags($product->get_price_html())),
                        'description' => wp_trim_words(wp_strip_all_tags($product->get_short_description()), 18),
                    ];
                }
            }

            $cover_image = !empty($story_products[0]['image']) ? $story_products[0]['image'] : $category_image;
            $stories[] = [
                'title' => $term->name,
                'image' => $cover_image,
                'url' => $url,
                'link_text' => $story_content_mode === 'latest_products' ? $story_product_link_text : $story_link_text,
                'products' => $story_products,
            ];
            $index = count($stories) - 1;
            $product_count = count($story_products);
            echo '<button type="button" class="hyw-story" role="listitem" data-story-index="' . esc_attr($index) . '" aria-label="' . esc_attr($term->name) . '">';
            echo '<span class="hyw-story-thumb"><img loading="lazy" decoding="async" src="' . esc_url($cover_image) . '" alt="' . esc_attr($term->name) . '">';
            if ($product_count > 0) {
                echo '<span class="hyw-story-count" aria-label="' . esc_attr(sprintf(__('%d محصول جدید', 'hooshyar-woo-elements'), $product_count)) . '">' . esc_html($product_count) . '</span>';
            }
            echo '</span>';
            if (($settings['show_title'] ?? 'yes') === 'yes') {
                echo '<span class="hyw-story-title">' . esc_html($term->name) . '</span>';
            }
            echo '</button>';
        }
        echo '</div>';

        if ($is_carousel) {
            if (in_array($navigation, ['bottom', 'both'], true)) {
                $this->render_carousel_navigation('bottom');
            }
            if ($show_dots) {
                $this->render_carousel_dots(__('انتخاب اسلاید استوری', 'hooshyar-woo-elements'));
            }
            echo '</div>';
        }

        echo '<script type="application/json" class="hyw-story-data">' . wp_json_encode($stories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . '</script>';
        echo '</div>';
    }
}
