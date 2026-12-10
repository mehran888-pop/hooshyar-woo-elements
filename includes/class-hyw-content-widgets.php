<?php
if (!defined('ABSPATH')) exit;

/** A fully editable hero with structurally different Elementor layouts. */
class HYW_Hero_Widget extends HYW_Widget_Base {
    public function get_name() {
        return 'hyw-hero';
    }

    public function get_title() {
        return __('هیرو فروشگاهی (هوشیار)', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return 'eicon-banner';
    }

    protected function register_controls() {
        $this->start_controls_section('hero_content', [
            'label' => __('محتوای هیرو', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('eyebrow', [
            'label' => __('متن بالای عنوان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('مجموعه تازه', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('hero_title', [
            'label' => __('عنوان اصلی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'rows' => 3,
            'default' => __('تجربه‌ای تازه برای انتخاب‌های روزمره', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('hero_description', [
            'label' => __('توضیحات', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'rows' => 4,
            'default' => __('محصولات منتخب را با طراحی و کیفیتی که برای زندگی امروز ساخته شده‌اند، کشف کنید.', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('hero_image', [
            'label' => __('تصویر اصلی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::MEDIA,
        ]);
        $this->add_control('show_eyebrow', [
            'label' => __('نمایش متن بالای عنوان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_hero_image', [
            'label' => __('نمایش تصویر', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('hero_template', [
            'label' => __('قالب چیدمان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'split' => __('دو ستونه', 'hooshyar-woo-elements'),
                'overlay' => __('تصویر تمام‌قاب با متن روی تصویر', 'hooshyar-woo-elements'),
                'centered' => __('متن مرکزی و تصویر زیر آن', 'hooshyar-woo-elements'),
                'editorial' => __('تحریریه‌ای نامتقارن', 'hooshyar-woo-elements'),
            ],
            'default' => 'split',
            'render_type' => 'template',
        ]);
        $this->add_control('image_position', [
            'label' => __('جایگاه تصویر در قالب دو ستونه', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['1' => __('سمت راست', 'hooshyar-woo-elements'), '2' => __('سمت چپ', 'hooshyar-woo-elements')],
            'default' => '1',
            'condition' => ['hero_template' => 'split'],
            'render_type' => 'template',
        ]);
        $this->add_control('text_align', [
            'label' => __('تراز متن', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::CHOOSE,
            'options' => [
                'right' => ['title' => __('راست', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-right'],
                'center' => ['title' => __('وسط', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-center'],
                'left' => ['title' => __('چپ', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-left'],
            ],
            'default' => 'right',
            'selectors' => ['{{WRAPPER}} .hyw-hero-copy' => 'text-align: {{VALUE}};'],
        ]);

        $this->add_control('primary_button_text', [
            'label' => __('متن دکمه اصلی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('مشاهده محصولات', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('primary_button_url', [
            'label' => __('لینک دکمه اصلی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::URL,
            'default' => ['url' => ''],
        ]);
        $this->add_control('secondary_button_text', [
            'label' => __('متن دکمه دوم', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
        ]);
        $this->add_control('secondary_button_url', [
            'label' => __('لینک دکمه دوم', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::URL,
            'default' => ['url' => ''],
        ]);
        $this->end_controls_section();

        $this->start_controls_section('hero_style', [
            'label' => __('استایل هیرو', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        $this->add_control('hero_background', [
            'label' => __('رنگ پس‌زمینه', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#f2eee8',
            'selectors' => ['{{WRAPPER}} .hyw-hero' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('hero_text_color', [
            'label' => __('رنگ متن', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#202329',
            'selectors' => ['{{WRAPPER}} .hyw-hero' => 'color: {{VALUE}};'],
        ]);
        $this->add_control('hero_accent', [
            'label' => __('رنگ تأکیدی هیرو', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#c49a52',
            'selectors' => ['{{WRAPPER}} .hyw-hero' => '--hyw-hero-accent: {{VALUE}};'],
        ]);
        $this->add_responsive_control('hero_height', [
            'label' => __('حداقل ارتفاع', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'vh'],
            'range' => ['px' => ['min' => 260, 'max' => 900], 'vh' => ['min' => 30, 'max' => 100]],
            'default' => ['size' => 440, 'unit' => 'px'],
            'selectors' => ['{{WRAPPER}} .hyw-hero' => 'min-height: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('hero_padding', [
            'label' => __('فاصله داخلی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', '%'],
            'default' => ['top' => '56', 'right' => '56', 'bottom' => '56', 'left' => '56', 'unit' => 'px'],
            'selectors' => ['{{WRAPPER}} .hyw-hero' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_control('hero_radius', [
            'label' => __('گردی قاب', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range' => ['px' => ['min' => 0, 'max' => 60]],
            'default' => ['size' => 24],
            'selectors' => ['{{WRAPPER}} .hyw-hero' => 'border-radius: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_hero_title_typography',
            'label' => __('تایپوگرافی عنوان هیرو', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-hero-title',
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_hero_description_typography',
            'label' => __('تایپوگرافی توضیحات', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-hero-description',
        ]);
        $this->add_control('hero_primary_background', [
            'label' => __('پس‌زمینه دکمه اصلی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#202329',
            'selectors' => ['{{WRAPPER}} .hyw-hero-primary' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('hero_primary_color', [
            'label' => __('رنگ متن دکمه اصلی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#ffffff',
            'selectors' => ['{{WRAPPER}} .hyw-hero-primary' => 'color: {{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'hyw_hero_border',
            'label' => __('حاشیه قاب', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-hero',
        ]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'hyw_hero_shadow',
            'label' => __('سایه قاب', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-hero',
        ]);
        $this->register_layout_direction_control();
        $this->register_font_controls('{{WRAPPER}} .hyw-widget');
        $this->end_controls_section();
    }

    private function render_hero_link($text, $link, $class) {
        if (trim((string) $text) === '') {
            return;
        }
        $link = is_array($link) ? $link : [];
        $url = $link['url'] ?? '';
        if ($url === '') {
            return;
        }
        $target = !empty($link['is_external']) ? ' target="_blank" rel="noopener noreferrer"' : '';
        echo '<a class="' . esc_attr($class) . '" href="' . esc_url($url) . '"' . $target . '>' . esc_html($text) . '</a>';
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $template = $settings['hero_template'] ?? 'split';
        if (!in_array($template, ['split', 'overlay', 'centered', 'editorial'], true)) {
            $template = 'split';
        }
        $hero_image = is_array($settings['hero_image'] ?? null) ? $settings['hero_image'] : [];
        $image = ($settings['show_hero_image'] ?? 'yes') === 'yes' ? ($hero_image['url'] ?? '') : '';
        $image_position_class = ($settings['image_position'] ?? '1') === '2' ? 'hyw-hero-image-left' : 'hyw-hero-image-right';
        $image_state_class = $image !== '' ? 'hyw-hero--has-image' : 'hyw-hero--no-image';
        echo '<section class="hyw-widget hyw-hero hyw-hero--' . esc_attr($template) . ' ' . esc_attr($image_position_class) . ' ' . esc_attr($image_state_class) . ' ' . esc_attr($this->get_widget_layout_classes($settings)) . '">';

        if ($image !== '') {
            echo '<div class="hyw-hero-media"><img src="' . esc_url($image) . '" alt="' . esc_attr($settings['hero_title'] ?? '') . '" loading="lazy" decoding="async"></div>';
        }
        echo '<div class="hyw-hero-copy">';
        if (($settings['show_eyebrow'] ?? 'yes') === 'yes' && !empty($settings['eyebrow'])) {
            echo '<span class="hyw-hero-eyebrow">' . esc_html($settings['eyebrow']) . '</span>';
        }
        if (!empty($settings['hero_title'])) {
            echo '<h2 class="hyw-hero-title">' . nl2br(esc_html($settings['hero_title'])) . '</h2>';
        }
        if (!empty($settings['hero_description'])) {
            echo '<p class="hyw-hero-description">' . nl2br(esc_html($settings['hero_description'])) . '</p>';
        }
        echo '<div class="hyw-hero-actions">';
        $this->render_hero_link($settings['primary_button_text'] ?? '', $settings['primary_button_url'] ?? [], 'hyw-hero-button hyw-hero-primary');
        $this->render_hero_link($settings['secondary_button_text'] ?? '', $settings['secondary_button_url'] ?? [], 'hyw-hero-button hyw-hero-secondary');
        echo '</div></div></section>';
    }
}

/** Posts and news cards sourced from the WordPress posts table. */
class HYW_Posts_Widget extends HYW_Widget_Base {
    public function get_name() {
        return 'hyw-posts-news';
    }

    public function get_title() {
        return __('مقالات و اخبار (هوشیار)', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return 'eicon-posts-grid';
    }

    protected function register_controls() {
        $this->start_controls_section('posts_content', [
            'label' => __('محتوا و فیلترها', 'hooshyar-woo-elements'),
        ]);
        $this->add_heading_controls();
        $categories = get_categories(['hide_empty' => false]);
        $category_options = [];
        if (!is_wp_error($categories)) {
            foreach ($categories as $category) {
                $category_options[$category->term_id] = $category->name;
            }
        }
        $this->add_control('category_ids', [
            'label' => __('دسته‌بندی نوشته‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT2,
            'multiple' => true,
            'options' => $category_options,
            'label_block' => true,
        ]);
        $this->add_control('post_limit', [
            'label' => __('تعداد نوشته‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1,
            'max' => 30,
            'default' => 6,
        ]);
        $this->add_control('show_post_image', [
            'label' => __('نمایش تصویر شاخص', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_post_category', [
            'label' => __('نمایش دسته نوشته', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_post_date', [
            'label' => __('نمایش تاریخ', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_post_excerpt', [
            'label' => __('نمایش چکیده', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('excerpt_length', [
            'label' => __('تعداد واژه‌های چکیده', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 5,
            'max' => 80,
            'default' => 22,
            'condition' => ['show_post_excerpt' => 'yes'],
        ]);
        $this->add_control('show_post_link', [
            'label' => __('نمایش لینک ادامه مطلب', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('read_more_text', [
            'label' => __('متن لینک ادامه مطلب', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('ادامه مطلب', 'hooshyar-woo-elements'),
            'condition' => ['show_post_link' => 'yes'],
        ]);
        $this->end_controls_section();

        $this->start_controls_section('posts_layout', [
            'label' => __('چیدمان و حرکت', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $this->add_control('layout_mode', [
            'label' => __('نوع چیدمان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'cards' => __('کارت تحریریه‌ای', 'hooshyar-woo-elements'),
                'grid' => __('گرید', 'hooshyar-woo-elements'),
                'masonry' => __('گرید نامنظم', 'hooshyar-woo-elements'),
                'slider' => __('اسلایدر صفحه‌ای', 'hooshyar-woo-elements'),
                'carousel' => __('کاروسل', 'hooshyar-woo-elements'),
            ],
            'default' => 'grid',
            'render_type' => 'template',
        ]);
        $this->add_responsive_control('items_per_view', [
            'label' => __('تعداد کارت در دسکتاپ / تبلت / موبایل', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶'],
            'desktop_default' => '3',
            'tablet_default' => '2',
            'mobile_default' => '1',
            'selectors' => ['{{WRAPPER}} .hyw-posts-track' => '--hyw-items: {{VALUE}};'],
        ]);
        $carousel_condition = ['layout_mode' => ['slider', 'carousel']];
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

        $this->start_controls_section('posts_style', [
            'label' => __('استایل کارت نوشته', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        $this->add_control('post_card_style', [
            'label' => __('طرح کارت نوشته', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'default' => __('پیش‌فرض تحریریه‌ای', 'hooshyar-woo-elements'),
                '3d' => __('کارت سه‌بعدی', 'hooshyar-woo-elements'),
                'premium' => __('لوکس و برجسته', 'hooshyar-woo-elements'),
                'overlay' => __('تصویرمحور با متن روی تصویر', 'hooshyar-woo-elements'),
            ],
            'default' => 'default',
            'render_type' => 'template',
        ]);
        $this->add_control('post_3d_tilt', [
            'label' => __('زاویه چرخش کارت سه‌بعدی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 0,
            'max' => 10,
            'step' => 1,
            'default' => 4,
            'selectors' => ['{{WRAPPER}} .hyw-post-card--3d' => '--hyw-3d-tilt: {{VALUE}}deg;'],
            'condition' => ['post_card_style' => '3d'],
        ]);
        $this->add_responsive_control('post_3d_depth', [
            'label' => __('عمق حرکت کارت سه‌بعدی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range' => ['px' => ['min' => 0, 'max' => 28]],
            'default' => ['size' => 12],
            'selectors' => ['{{WRAPPER}} .hyw-post-card--3d' => '--hyw-3d-depth: {{SIZE}}{{UNIT}};'],
            'condition' => ['post_card_style' => '3d'],
        ]);
        $this->add_responsive_control('column_gap', [
            'label' => __('فاصله افقی کارت‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 0, 'max' => 60], 'em' => ['min' => 0, 'max' => 4]],
            'default' => ['size' => 18],
            'selectors' => ['{{WRAPPER}} .hyw-posts-track' => 'column-gap: {{SIZE}}{{UNIT}}; --hyw-gap-x: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('row_gap', [
            'label' => __('فاصله عمودی کارت‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 0, 'max' => 60], 'em' => ['min' => 0, 'max' => 4]],
            'default' => ['size' => 18],
            'selectors' => ['{{WRAPPER}} .hyw-posts-track' => 'row-gap: {{SIZE}}{{UNIT}}; --hyw-gap-y: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_control('post_image_ratio', [
            'label' => __('نسبت تصویر شاخص', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['4 / 3' => __('افقی ۴:۳', 'hooshyar-woo-elements'), '1 / 1' => __('مربع ۱:۱', 'hooshyar-woo-elements'), '3 / 4' => __('عمودی ۳:۴', 'hooshyar-woo-elements'), '16 / 9' => __('عریض ۱۶:۹', 'hooshyar-woo-elements')],
            'default' => '4 / 3',
            'selectors' => ['{{WRAPPER}} .hyw-post-media' => 'aspect-ratio: {{VALUE}};'],
        ]);
        $this->add_control('post_card_background', [
            'label' => __('پس‌زمینه کارت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#ffffff',
            'selectors' => ['{{WRAPPER}} .hyw-post-card' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('post_card_radius', [
            'label' => __('گردی کارت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range' => ['px' => ['min' => 0, 'max' => 40]],
            'default' => ['size' => 16],
            'selectors' => ['{{WRAPPER}} .hyw-post-card' => 'border-radius: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'hyw_post_border',
            'label' => __('حاشیه کارت', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-post-card',
        ]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'hyw_post_shadow',
            'label' => __('سایه کارت', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-post-card',
        ]);
        $this->add_control('post_title_color', [
            'label' => __('رنگ عنوان نوشته', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .hyw-post-title a' => 'color: {{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_post_title_typography',
            'label' => __('تایپوگرافی عنوان نوشته', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-post-title',
        ]);
        $this->add_control('post_meta_color', [
            'label' => __('رنگ اطلاعات و چکیده', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#7d838c',
            'selectors' => ['{{WRAPPER}} .hyw-post-meta, {{WRAPPER}} .hyw-post-excerpt' => 'color: {{VALUE}};'],
        ]);
        $this->add_control('post_link_color', [
            'label' => __('رنگ لینک ادامه مطلب', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#b2853f',
            'selectors' => ['{{WRAPPER}} .hyw-post-readmore' => 'color: {{VALUE}};'],
        ]);
        $this->end_controls_section();

        $this->register_common_style_controls();
    }

    private function render_post_card($post, $settings) {
        $permalink = get_permalink($post);
        $image_enabled = ($settings['show_post_image'] ?? 'yes') === 'yes';
        $categories = get_the_category($post->ID);
        $card_style = $settings['post_card_style'] ?? 'default';
        if (!in_array($card_style, ['default', '3d', 'premium', 'overlay'], true)) {
            $card_style = 'default';
        }
        echo '<article class="hyw-post-card hyw-post-card--' . esc_attr($card_style) . '" role="listitem">';
        if ($image_enabled) {
            echo '<div class="hyw-post-media"><a href="' . esc_url($permalink) . '" aria-label="' . esc_attr(get_the_title($post)) . '">';
            if (has_post_thumbnail($post)) {
                echo wp_kses_post(get_the_post_thumbnail($post->ID, 'large', ['loading' => 'lazy', 'decoding' => 'async']));
            } else {
                echo '<span class="hyw-post-placeholder" aria-hidden="true">' . esc_html__('مقاله', 'hooshyar-woo-elements') . '</span>';
            }
            echo '</a></div>';
        }
        echo '<div class="hyw-post-body">';
        if (($settings['show_post_category'] ?? 'yes') === 'yes' && !empty($categories)) {
            $category_link = get_category_link($categories[0]->term_id);
            echo '<a class="hyw-post-category" href="' . esc_url($category_link) . '">' . esc_html($categories[0]->name) . '</a>';
        }
        if (($settings['show_post_date'] ?? 'yes') === 'yes') {
            echo '<time class="hyw-post-meta" datetime="' . esc_attr(get_the_date('c', $post)) . '">' . esc_html(get_the_date('', $post)) . '</time>';
        }
        echo '<h3 class="hyw-post-title"><a href="' . esc_url($permalink) . '">' . esc_html(get_the_title($post)) . '</a></h3>';
        if (($settings['show_post_excerpt'] ?? 'yes') === 'yes') {
            $excerpt = wp_trim_words(wp_strip_all_tags(get_the_excerpt($post)), max(5, min(80, (int) ($settings['excerpt_length'] ?? 22))), '…');
            if ($excerpt !== '') {
                echo '<p class="hyw-post-excerpt">' . esc_html($excerpt) . '</p>';
            }
        }
        if (($settings['show_post_link'] ?? 'yes') === 'yes') {
            echo '<a class="hyw-post-readmore" href="' . esc_url($permalink) . '">' . esc_html($settings['read_more_text'] ?? __('ادامه مطلب', 'hooshyar-woo-elements')) . '<span aria-hidden="true"> ←</span></a>';
        }
        echo '</div></article>';
    }

    private function render_posts_track($posts, $settings, $layout) {
        $is_carousel = in_array($layout, ['slider', 'carousel'], true);
        $navigation = $settings['navigation_position'] ?? 'bottom';
        $autoplay = ($settings['autoplay'] ?? '') === 'yes';
        $loop = ($settings['infinite_loop'] ?? 'yes') === 'yes';
        $speed = max(1500, min(12000, (int) ($settings['autoplay_speed'] ?? 4500)));
        $show_dots = ($settings['show_dots'] ?? 'yes') === 'yes';
        $transition_speed = max(150, min(2000, (int) ($settings['transition_speed'] ?? 450)));

        if ($is_carousel) {
            echo '<div class="hyw-carousel hyw-post-carousel" data-hyw-carousel="1" data-effect="' . esc_attr($this->get_carousel_effect($settings)) . '" data-autoplay="' . ($autoplay ? '1' : '0') . '" data-loop="' . ($loop ? '1' : '0') . '" data-speed="' . esc_attr($speed) . '" data-transition-speed="' . esc_attr($transition_speed) . '" style="--hyw-transition-duration:' . esc_attr($transition_speed) . 'ms" data-step="' . ($layout === 'slider' ? 'page' : 'card') . '">';
            if (in_array($navigation, ['top', 'both'], true)) {
                $this->render_carousel_navigation('top');
            }
        }
        echo '<div class="hyw-posts-track hyw-carousel-track hyw-layout-' . esc_attr($layout) . '" data-carousel-track role="list">';
        foreach ($posts as $post) {
            $this->render_post_card($post, $settings);
        }
        echo '</div>';
        if ($is_carousel) {
            if (in_array($navigation, ['bottom', 'both'], true)) {
                $this->render_carousel_navigation('bottom');
            }
            if ($show_dots) {
                $this->render_carousel_dots(__('انتخاب اسلاید نوشته‌ها', 'hooshyar-woo-elements'));
            }
            echo '</div>';
        }
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $query = [
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => max(1, min(30, (int) ($settings['post_limit'] ?? 6))),
            'orderby' => 'date',
            'order' => 'DESC',
            'ignore_sticky_posts' => true,
            'no_found_rows' => true,
        ];
        if (!empty($settings['category_ids'])) {
            $query['category__in'] = array_filter(array_map('absint', (array) $settings['category_ids']));
        }
        $posts = get_posts($query);
        if (!$posts) {
            echo '<div class="hyw-widget hyw-empty">' . esc_html__('نوشته‌ای برای نمایش پیدا نشد.', 'hooshyar-woo-elements') . '</div>';
            return;
        }

        $layout = $settings['layout_mode'] ?? 'grid';
        if (!in_array($layout, ['cards', 'grid', 'masonry', 'slider', 'carousel'], true)) {
            $layout = 'grid';
        }
        echo '<div class="hyw-widget hyw-posts-widget ' . esc_attr($this->get_widget_layout_classes($settings)) . '">';
        $this->render_heading($settings, __('مقالات و اخبار', 'hooshyar-woo-elements'));
        $this->render_posts_track($posts, $settings, $layout);
        echo '</div>';
    }
}

/** Brand strip with user-managed logo, name and optional destination URL. */
class HYW_Brands_Widget extends HYW_Widget_Base {
    public function get_name() {
        return 'hyw-brands';
    }

    public function get_title() {
        return __('برندها (هوشیار)', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return 'eicon-logo';
    }

    protected function register_controls() {
        $this->start_controls_section('brands_content', [
            'label' => __('برندها', 'hooshyar-woo-elements'),
        ]);
        $this->add_heading_controls();
        $repeater = new \Elementor\Repeater();
        $repeater->add_control('name', [
            'label' => __('نام برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('نام برند', 'hooshyar-woo-elements'),
            'label_block' => true,
        ]);
        $repeater->add_control('logo', [
            'label' => __('لوگوی برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::MEDIA,
        ]);
        $repeater->add_control('url', [
            'label' => __('لینک برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::URL,
            'default' => ['url' => ''],
        ]);
        $this->add_control('brands', [
            'label' => __('فهرست برندها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::REPEATER,
            'fields' => $repeater->get_controls(),
            'default' => [],
            'title_field' => '{{{ name }}}',
        ]);
        $this->add_control('show_brand_logo', [
            'label' => __('نمایش لوگو', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_brand_name', [
            'label' => __('نمایش نام برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->end_controls_section();

        $this->start_controls_section('brands_layout', [
            'label' => __('چیدمان و حرکت', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $this->add_control('layout_mode', [
            'label' => __('نوع چیدمان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['grid' => __('گرید', 'hooshyar-woo-elements'), 'slider' => __('اسلایدی', 'hooshyar-woo-elements'), 'carousel' => __('کاروسل', 'hooshyar-woo-elements')],
            'default' => 'carousel',
            'render_type' => 'template',
        ]);
        $this->add_responsive_control('items_per_view', [
            'label' => __('تعداد برند در دسکتاپ / تبلت / موبایل', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸'],
            'desktop_default' => '6',
            'tablet_default' => '4',
            'mobile_default' => '2',
            'selectors' => ['{{WRAPPER}} .hyw-brands-track' => '--hyw-items: {{VALUE}};'],
        ]);
        $carousel_condition = ['layout_mode' => ['slider', 'carousel']];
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
            'default' => 'none',
            'condition' => $carousel_condition,
        ]);
        $this->add_control('autoplay', [
            'label' => __('پخش خودکار', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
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
            'default' => 4000,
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
            'default' => '',
            'condition' => $carousel_condition,
        ]);
        $this->end_controls_section();

        $this->start_controls_section('brands_style', [
            'label' => __('استایل برندها', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        $this->add_control('brand_card_style', [
            'label' => __('طرح کارت برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'default' => __('پیش‌فرض', 'hooshyar-woo-elements'),
                '3d' => __('کارت سه‌بعدی', 'hooshyar-woo-elements'),
                'premium' => __('لوکس و برجسته', 'hooshyar-woo-elements'),
                'minimal' => __('مینیمال', 'hooshyar-woo-elements'),
            ],
            'default' => 'default',
            'render_type' => 'template',
        ]);
        $this->add_control('brand_3d_tilt', [
            'label' => __('زاویه چرخش کارت سه‌بعدی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 0,
            'max' => 10,
            'step' => 1,
            'default' => 4,
            'selectors' => ['{{WRAPPER}} .hyw-brand--3d' => '--hyw-3d-tilt: {{VALUE}}deg;'],
            'condition' => ['brand_card_style' => '3d'],
        ]);
        $this->add_responsive_control('brand_gap', [
            'label' => __('فاصله بین برندها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 0, 'max' => 60], 'em' => ['min' => 0, 'max' => 4]],
            'default' => ['size' => 16],
            'selectors' => ['{{WRAPPER}} .hyw-brands-track' => 'column-gap: {{SIZE}}{{UNIT}}; --hyw-gap-x: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('brand_logo_height', [
            'label' => __('بیشینه ارتفاع لوگو', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range' => ['px' => ['min' => 24, 'max' => 160]],
            'default' => ['size' => 72],
            'selectors' => ['{{WRAPPER}} .hyw-brand img' => 'max-height: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_control('brand_card_background', [
            'label' => __('پس‌زمینه قاب برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#ffffff',
            'selectors' => ['{{WRAPPER}} .hyw-brand' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('brand_card_radius', [
            'label' => __('گردی قاب برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range' => ['px' => ['min' => 0, 'max' => 40]],
            'default' => ['size' => 14],
            'selectors' => ['{{WRAPPER}} .hyw-brand' => 'border-radius: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'hyw_brand_border',
            'label' => __('حاشیه قاب برند', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-brand',
        ]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'hyw_brand_shadow',
            'label' => __('سایه قاب برند', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-brand',
        ]);
        $this->add_control('brand_name_color', [
            'label' => __('رنگ نام برند', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .hyw-brand-name' => 'color: {{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_brand_name_typography',
            'label' => __('تایپوگرافی نام برند', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-brand-name',
        ]);
        $this->end_controls_section();

        $this->register_common_style_controls();
    }

    private function render_brands_track($brands, $settings, $layout) {
        $is_carousel = in_array($layout, ['slider', 'carousel'], true);
        $navigation = $settings['navigation_position'] ?? 'none';
        $autoplay = ($settings['autoplay'] ?? '') === 'yes';
        $loop = ($settings['infinite_loop'] ?? 'yes') === 'yes';
        $speed = max(1500, min(12000, (int) ($settings['autoplay_speed'] ?? 4000)));
        $show_dots = ($settings['show_dots'] ?? '') === 'yes';
        $transition_speed = max(150, min(2000, (int) ($settings['transition_speed'] ?? 450)));
        if ($is_carousel) {
            echo '<div class="hyw-carousel hyw-brand-carousel" data-hyw-carousel="1" data-effect="' . esc_attr($this->get_carousel_effect($settings)) . '" data-autoplay="' . ($autoplay ? '1' : '0') . '" data-loop="' . ($loop ? '1' : '0') . '" data-speed="' . esc_attr($speed) . '" data-transition-speed="' . esc_attr($transition_speed) . '" style="--hyw-transition-duration:' . esc_attr($transition_speed) . 'ms" data-step="' . ($layout === 'slider' ? 'page' : 'card') . '">';
            if (in_array($navigation, ['top', 'both'], true)) {
                $this->render_carousel_navigation('top');
            }
        }
        echo '<div class="hyw-brands-track hyw-carousel-track hyw-layout-' . esc_attr($layout) . '" data-carousel-track role="list">';
        foreach ($brands as $brand) {
            if (!is_array($brand)) {
                continue;
            }
            $name = trim((string) ($brand['name'] ?? ''));
            $logo = $brand['logo']['url'] ?? '';
            if ($name === '' && $logo === '') {
                continue;
            }
            $url = $brand['url']['url'] ?? '';
            $external = !empty($brand['url']['is_external']);
            $target = $external ? ' target="_blank" rel="noopener noreferrer"' : '';
            $tag = $url !== '' ? 'a' : 'div';
            $card_style = $settings['brand_card_style'] ?? 'default';
            if (!in_array($card_style, ['default', '3d', 'premium', 'minimal'], true)) {
                $card_style = 'default';
            }
            echo '<' . $tag . ' class="hyw-brand hyw-brand--' . esc_attr($card_style) . '" role="listitem"' . ($url !== '' ? ' href="' . esc_url($url) . '"' . $target : '') . '>';
            if (($settings['show_brand_logo'] ?? 'yes') === 'yes' && $logo !== '') {
                echo '<span class="hyw-brand-logo"><img src="' . esc_url($logo) . '" alt="' . esc_attr($name) . '" loading="lazy" decoding="async"></span>';
            }
            if (($settings['show_brand_name'] ?? 'yes') === 'yes' && $name !== '') {
                echo '<span class="hyw-brand-name">' . esc_html($name) . '</span>';
            }
            echo '</' . $tag . '>';
        }
        echo '</div>';
        if ($is_carousel) {
            if (in_array($navigation, ['bottom', 'both'], true)) {
                $this->render_carousel_navigation('bottom');
            }
            if ($show_dots) {
                $this->render_carousel_dots(__('انتخاب اسلاید برندها', 'hooshyar-woo-elements'));
            }
            echo '</div>';
        }
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $brands = $settings['brands'] ?? [];
        if (!is_array($brands) || empty($brands)) {
            echo '<div class="hyw-widget hyw-empty">' . esc_html__('برای نمایش، حداقل یک برند اضافه کنید.', 'hooshyar-woo-elements') . '</div>';
            return;
        }
        $layout = $settings['layout_mode'] ?? 'carousel';
        if (!in_array($layout, ['grid', 'slider', 'carousel'], true)) {
            $layout = 'carousel';
        }
        echo '<div class="hyw-widget hyw-brands-widget ' . esc_attr($this->get_widget_layout_classes($settings)) . '">';
        $this->render_heading($settings, __('برندهای منتخب', 'hooshyar-woo-elements'));
        $this->render_brands_track($brands, $settings, $layout);
        echo '</div>';
    }
}
