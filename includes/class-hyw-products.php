<?php
if (!defined('ABSPATH')) exit;

/** Shared product-card and product-layout implementation for the two core product widgets. */
class HYW_Products_Widget extends HYW_Widget_Base {
    protected $mode = 'latest';

    public function get_name() {
        return 'hyw-' . $this->mode . '-products';
    }

    public function get_title() {
        $titles = [
            'sale' => __('محصولات تخفیف‌دار (هوشیار)', 'hooshyar-woo-elements'),
            'latest' => __('جدیدترین محصولات با بارگذاری بیشتر (هوشیار)', 'hooshyar-woo-elements'),
        ];
        return $titles[$this->mode] ?? __('محصولات ووکامرس', 'hooshyar-woo-elements');
    }

    public function get_icon() {
        return $this->mode === 'sale' ? 'eicon-price-list' : 'eicon-products';
    }

    protected function register_controls() {
        $this->start_controls_section('content', [
            'label' => __('محتوا و فیلترها', 'hooshyar-woo-elements'),
        ]);
        $this->add_heading_controls();
        $this->add_control('source_note', [
            'type' => \Elementor\Controls_Manager::RAW_HTML,
            'raw' => $this->mode === 'sale'
                ? __('این بخش فقط محصولاتی را نمایش می‌دهد که قیمت تخفیف فعال ووکامرس دارند.', 'hooshyar-woo-elements')
                : __('محصولات بر اساس تاریخ انتشار، از جدیدترین به قدیمی‌ترین مرتب می‌شوند.', 'hooshyar-woo-elements'),
        ]);

        $categories = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
        $category_options = [];
        if (!is_wp_error($categories)) {
            foreach ($categories as $term) {
                $category_options[$term->term_id] = $term->name;
            }
        }
        $tags = get_terms(['taxonomy' => 'product_tag', 'hide_empty' => false]);
        $tag_options = [];
        if (!is_wp_error($tags)) {
            foreach ($tags as $term) {
                $tag_options[$term->term_id] = $term->name;
            }
        }

        $this->add_control('categories', [
            'label' => __('فیلتر دسته‌بندی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT2,
            'multiple' => true,
            'options' => $category_options,
            'label_block' => true,
        ]);
        $this->add_control('tags', [
            'label' => __('فیلتر برچسب محصول', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT2,
            'multiple' => true,
            'options' => $tag_options,
            'label_block' => true,
        ]);
        $this->add_control('featured', [
            'label' => __('فقط محصولات ویژه ووکامرس', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => '',
        ]);
        $this->add_control('stock_status', [
            'label' => __('وضعیت موجودی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                '' => __('همه', 'hooshyar-woo-elements'),
                'instock' => __('فقط موجود', 'hooshyar-woo-elements'),
                'outofstock' => __('فقط ناموجود', 'hooshyar-woo-elements'),
            ],
            'default' => 'instock',
        ]);
        $this->add_control('limit_desktop', [
            'label' => __('تعداد نمایش اولیه در دسکتاپ', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1,
            'max' => 48,
            'default' => 8,
        ]);
        $this->add_control('limit_mobile', [
            'label' => __('تعداد نمایش اولیه در موبایل', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1,
            'max' => 24,
            'default' => 4,
        ]);

        if ($this->mode === 'sale') {
            $this->add_control('sale_grouping', [
                'label' => __('گروه‌بندی محصولات تخفیف‌دار', 'hooshyar-woo-elements'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'none' => __('بدون گروه‌بندی', 'hooshyar-woo-elements'),
                    'category' => __('گروه‌بندی بر اساس دسته', 'hooshyar-woo-elements'),
                ],
                'default' => 'none',
            ]);
            $this->add_control('group_limit', [
                'label' => __('تعداد محصول در هر گروه', 'hooshyar-woo-elements'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 1,
                'max' => 24,
                'default' => 4,
                'condition' => ['sale_grouping' => 'category'],
            ]);
            $this->add_control('show_group_title', [
                'label' => __('نمایش عنوان هر گروه', 'hooshyar-woo-elements'),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => 'yes',
                'condition' => ['sale_grouping' => 'category'],
            ]);
            $this->add_control('sale_end_override', [
                'label' => __('زمان پایان کمپین', 'hooshyar-woo-elements'),
                'type' => \Elementor\Controls_Manager::DATE_TIME,
                'default' => '',
                'description' => __('اگر برای محصول زمان پایان تخفیف ثبت نشده باشد، این زمان برای تایمر استفاده می‌شود.', 'hooshyar-woo-elements'),
            ]);
        }

        $this->add_control('show_image', [
            'label' => __('نمایش تصویر', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_title', [
            'label' => __('نمایش نام محصول', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_price', [
            'label' => __('نمایش قیمت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_rating', [
            'label' => __('نمایش امتیاز محصول', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => '',
        ]);
        $this->add_control('show_sale_badge', [
            'label' => __('نمایش نشان تخفیف', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_favorite', [
            'label' => __('نمایش دکمه علاقه‌مندی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_hover_image', [
            'label' => __('تعویض به تصویر دوم هنگام هاور', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
            'condition' => ['show_image' => 'yes'],
        ]);
        $this->add_control('show_quick_view', [
            'label' => __('نمایش دکمه مشاهده سریع و خرید پاپ‌آپی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
            'condition' => ['show_image' => 'yes'],
        ]);
        $this->add_control('quick_view_button_style', [
            'label' => __('نمایش دکمه مشاهده سریع', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'icon' => __('فقط آیکن', 'hooshyar-woo-elements'),
                'text' => __('فقط متن', 'hooshyar-woo-elements'),
                'both' => __('آیکن و متن', 'hooshyar-woo-elements'),
            ],
            'default' => 'icon',
            'condition' => ['show_quick_view' => 'yes'],
        ]);
        $this->add_control('quick_view_button_text', [
            'label' => __('متن دکمه مشاهده سریع', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('مشاهده سریع', 'hooshyar-woo-elements'),
            'condition' => [
                'show_quick_view' => 'yes',
                'quick_view_button_style' => ['text', 'both'],
            ],
        ]);
        $this->add_control('quick_view_show_description', [
            'label' => __('نمایش توضیحات در پاپ‌آپ', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
            'condition' => ['show_quick_view' => 'yes'],
        ]);
        $this->add_control('quick_view_show_attributes', [
            'label' => __('نمایش مشخصات محصول در پاپ‌آپ', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
            'condition' => ['show_quick_view' => 'yes'],
        ]);
        $this->add_control('show_variations', [
            'label' => __('نمایش انتخاب ویژگی محصول متغیر', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_quantity', [
            'label' => __('نمایش کنترل تعداد', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_cart_button', [
            'label' => __('نمایش دکمه خرید', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('show_sale_timer', [
            'label' => __('نمایش تایمر پایان تخفیف', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'return_value' => 'yes',
            'default' => 'yes',
        ]);

        if ($this->mode === 'latest') {
            $this->add_control('load_amount', [
                'label' => __('تعداد محصول در هر بار بارگذاری', 'hooshyar-woo-elements'),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 1,
                'max' => 24,
                'default' => 4,
            ]);
            $this->add_control('load_mode', [
                'label' => __('روش بارگذاری بیشتر', 'hooshyar-woo-elements'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'button' => __('با دکمه', 'hooshyar-woo-elements'),
                    'scroll' => __('با اسکرول خودکار', 'hooshyar-woo-elements'),
                ],
                'default' => 'button',
            ]);
            $this->add_control('load_text', [
                'label' => __('متن دکمه بارگذاری', 'hooshyar-woo-elements'),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __('بارگذاری محصولات بیشتر', 'hooshyar-woo-elements'),
            ]);
        }
        $this->end_controls_section();

        $this->start_controls_section('layout', [
            'label' => __('چیدمان واکنش‌گرا', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
        ]);
        $this->add_control('layout_mode', [
            'label' => __('نوع چیدمان محصولات', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'grid' => __('گرید منظم', 'hooshyar-woo-elements'),
                'masonry' => __('گرید نامنظم', 'hooshyar-woo-elements'),
                'slider' => __('اسلایدر صفحه‌ای', 'hooshyar-woo-elements'),
                'carousel' => __('کاروسل', 'hooshyar-woo-elements'),
            ],
            'default' => 'grid',
            'render_type' => 'template',
        ]);
        $this->add_responsive_control('items_per_view', [
            'label' => __('تعداد آیتم در دسکتاپ / تبلت / موبایل', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶'],
            'desktop_default' => '4',
            'tablet_default' => '3',
            'mobile_default' => '2',
            'selectors' => ['{{WRAPPER}} .hyw-products-track' => '--hyw-items: {{VALUE}};'],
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

        $this->start_controls_section('product_style', [
            'label' => __('استایل کارت محصول', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);
        $this->add_control('card_template', [
            'label' => __('طرح کارت محصول', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'classic' => __('پیش‌فرض فروشگاهی', 'hooshyar-woo-elements'),
                '3d' => __('کارت سه‌بعدی', 'hooshyar-woo-elements'),
                'premium' => __('لوکس و برجسته', 'hooshyar-woo-elements'),
                'overlay' => __('تصویرمحور با متن روی تصویر', 'hooshyar-woo-elements'),
                'minimal' => __('مینیمال', 'hooshyar-woo-elements'),
                'horizontal' => __('افقی / تحریریه‌ای', 'hooshyar-woo-elements'),
            ],
            'default' => 'classic',
            'render_type' => 'template',
        ]);
        $this->add_control('quick_view_layout', [
            'label' => __('چیدمان پاپ‌آپ مشاهده سریع', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'split' => __('تصویر و مشخصات کنار هم', 'hooshyar-woo-elements'),
                'stacked' => __('تصویر بالا و مشخصات پایین', 'hooshyar-woo-elements'),
            ],
            'default' => 'split',
            'condition' => ['show_quick_view' => 'yes'],
        ]);
        $this->add_control('card_3d_tilt', [
            'label' => __('زاویه چرخش کارت سه‌بعدی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 0,
            'max' => 10,
            'step' => 1,
            'default' => 4,
            'selectors' => ['{{WRAPPER}} .hyw-product--3d' => '--hyw-3d-tilt: {{VALUE}}deg;'],
            'condition' => ['card_template' => '3d'],
        ]);
        $this->add_responsive_control('card_3d_depth', [
            'label' => __('عمق حرکت کارت سه‌بعدی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px'],
            'range' => ['px' => ['min' => 0, 'max' => 28]],
            'default' => ['size' => 12],
            'selectors' => ['{{WRAPPER}} .hyw-product--3d' => '--hyw-3d-depth: {{SIZE}}{{UNIT}};'],
            'condition' => ['card_template' => '3d'],
        ]);
        $this->add_responsive_control('column_gap', [
            'label' => __('فاصله افقی کارت‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 0, 'max' => 60], 'em' => ['min' => 0, 'max' => 4]],
            'default' => ['size' => 16],
            'selectors' => ['{{WRAPPER}} .hyw-products-track' => 'column-gap: {{SIZE}}{{UNIT}}; --hyw-gap-x: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_responsive_control('row_gap', [
            'label' => __('فاصله عمودی کارت‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'em'],
            'range' => ['px' => ['min' => 0, 'max' => 60], 'em' => ['min' => 0, 'max' => 4]],
            'default' => ['size' => 16],
            'selectors' => ['{{WRAPPER}} .hyw-products-track' => 'row-gap: {{SIZE}}{{UNIT}}; --hyw-gap-y: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_control('image_ratio', [
            'label' => __('نسبت تصویر', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                '1 / 1' => __('مربع ۱:۱', 'hooshyar-woo-elements'),
                '4 / 3' => __('افقی ۴:۳', 'hooshyar-woo-elements'),
                '3 / 4' => __('عمودی ۳:۴', 'hooshyar-woo-elements'),
                '16 / 9' => __('عریض ۱۶:۹', 'hooshyar-woo-elements'),
            ],
            'default' => '1 / 1',
            'selectors' => ['{{WRAPPER}} .hyw-product-image' => 'aspect-ratio: {{VALUE}};'],
        ]);
        $this->add_responsive_control('card_min_height', [
            'label' => __('حداقل ارتفاع کارت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', 'vh'],
            'range' => ['px' => ['min' => 180, 'max' => 700], 'vh' => ['min' => 20, 'max' => 90]],
            'selectors' => ['{{WRAPPER}} .hyw-product' => 'min-height: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_control('card_background', [
            'label' => __('رنگ پس‌زمینه کارت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#ffffff',
            'selectors' => ['{{WRAPPER}} .hyw-product' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('card_radius', [
            'label' => __('گردی کارت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SLIDER,
            'size_units' => ['px', '%'],
            'range' => ['px' => ['min' => 0, 'max' => 36], '%' => ['min' => 0, 'max' => 50]],
            'default' => ['size' => 14],
            'selectors' => ['{{WRAPPER}} .hyw-product' => 'border-radius: {{SIZE}}{{UNIT}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), [
            'name' => 'hyw_card_border',
            'label' => __('حاشیه کارت', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-product',
        ]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), [
            'name' => 'hyw_card_shadow',
            'label' => __('سایه کارت', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-product',
        ]);
        $this->add_responsive_control('card_inner_padding', [
            'label' => __('فاصله داخلی کارت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', '%'],
            'selectors' => ['{{WRAPPER}} .hyw-product-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};'],
        ]);
        $this->add_control('product_title_color', [
            'label' => __('رنگ نام محصول', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .hyw-product-name' => 'color: {{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_product_name_typography',
            'label' => __('تایپوگرافی نام محصول', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-product-name',
        ]);
        $this->add_control('product_price_color', [
            'label' => __('رنگ قیمت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .hyw-price' => 'color: {{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_product_price_typography',
            'label' => __('تایپوگرافی قیمت', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-price',
        ]);
        $this->add_control('sale_badge_background', [
            'label' => __('پس‌زمینه نشان تخفیف', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#d94d4d',
            'selectors' => ['{{WRAPPER}} .hyw-badge' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('sale_badge_color', [
            'label' => __('رنگ متن نشان تخفیف', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#ffffff',
            'selectors' => ['{{WRAPPER}} .hyw-badge' => 'color: {{VALUE}};'],
        ]);
        $this->add_control('cart_button_background', [
            'label' => __('پس‌زمینه دکمه خرید', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#c49a52',
            'selectors' => ['{{WRAPPER}} .hyw-add-cart' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('cart_button_color', [
            'label' => __('رنگ دکمه خرید', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#ffffff',
            'selectors' => ['{{WRAPPER}} .hyw-add-cart' => 'color: {{VALUE}};'],
        ]);
        $this->end_controls_section();

        $this->register_common_style_controls();
    }

    private function selected_term_slugs($ids, $taxonomy) {
        $slugs = [];
        foreach (array_filter(array_map('absint', (array) $ids)) as $id) {
            $term = get_term($id, $taxonomy);
            if ($term && !is_wp_error($term)) {
                $slugs[] = $term->slug;
            }
        }
        return array_values(array_unique($slugs));
    }

    private function query_args($settings, $offset = 0, $limit = null, $group_term = null) {
        $args = [
            'status' => 'publish',
            'limit' => max(1, (int) ($limit ?: ($settings['limit_desktop'] ?? 8))),
            'orderby' => 'date',
            'order' => 'DESC',
            'return' => 'objects',
            'paginate' => false,
        ];

        if ($this->mode === 'sale') {
            $sale_ids = array_filter(array_map('absint', (array) wc_get_product_ids_on_sale()));
            // An empty include can be interpreted as an unfiltered query by some WooCommerce versions.
            $args['include'] = $sale_ids ?: [0];
        }

        if ($group_term instanceof WP_Term) {
            $args['category'] = [$group_term->slug];
        } else {
            $selected_categories = array_filter(array_map('absint', (array) ($settings['categories'] ?? [])));
            $category_slugs = $this->selected_term_slugs($selected_categories, 'product_cat');
            if ($selected_categories && !$category_slugs) {
                $args['include'] = [0];
            } elseif ($category_slugs) {
                $args['category'] = $category_slugs;
            }
        }

        $selected_tags = array_filter(array_map('absint', (array) ($settings['tags'] ?? [])));
        $tag_slugs = $this->selected_term_slugs($selected_tags, 'product_tag');
        if ($selected_tags && !$tag_slugs) {
            $args['include'] = [0];
        } elseif ($tag_slugs) {
            $args['tag'] = $tag_slugs;
        }

        $stock_status = $settings['stock_status'] ?? '';
        if (in_array($stock_status, ['instock', 'outofstock'], true)) {
            $args['stock_status'] = $stock_status;
        }
        if (($settings['featured'] ?? '') === 'yes') {
            $args['featured'] = true;
        }
        if ($offset > 0) {
            $args['offset'] = absint($offset);
        }
        return $args;
    }

    private function get_grouped_sale_products($settings, $limit) {
        $term_args = [
            'taxonomy' => 'product_cat',
            'hide_empty' => true,
            'orderby' => 'name',
            'order' => 'ASC',
            'number' => 24,
        ];
        if (!empty($settings['categories'])) {
            $selected_category_ids = array_filter(array_map('absint', (array) $settings['categories']));
            if (!$selected_category_ids) {
                return [];
            }
            $term_args['include'] = $selected_category_ids;
        }

        $terms = get_terms($term_args);
        if (is_wp_error($terms) || empty($terms)) {
            return [];
        }

        $groups = [];
        foreach ($terms as $term) {
            $products = wc_get_products($this->query_args($settings, 0, $limit, $term));
            if (!empty($products)) {
                $groups[] = ['term' => $term, 'products' => $products];
            }
        }
        return $groups;
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $desktop_limit = max(1, min(48, (int) ($settings['limit_desktop'] ?? 8)));
        $mobile_limit = max(1, min(24, (int) ($settings['limit_mobile'] ?? 4)));
        $initial_limit = wp_is_mobile() ? $mobile_limit : $desktop_limit;
        $layout = $settings['layout_mode'] ?? 'grid';
        if (!in_array($layout, ['grid', 'masonry', 'slider', 'carousel'], true)) {
            $layout = 'grid';
        }

        echo '<div class="hyw-widget hyw-products-widget ' . esc_attr($this->get_widget_layout_classes($settings)) . '" data-product-mode="' . esc_attr($this->mode) . '">';
        $fallbacks = [
            'sale' => __('پیشنهادهای ویژه', 'hooshyar-woo-elements'),
            'latest' => __('جدیدترین محصولات', 'hooshyar-woo-elements'),
        ];
        $this->render_heading($settings, $fallbacks[$this->mode] ?? __('محصولات', 'hooshyar-woo-elements'));

        if ($this->mode === 'sale' && ($settings['sale_grouping'] ?? 'none') === 'category') {
            $group_limit = max(1, min(24, (int) ($settings['group_limit'] ?? 4)));
            $groups = $this->get_grouped_sale_products($settings, $group_limit);
            if (!$groups) {
                echo '<div class="hyw-empty">' . esc_html__('محصول تخفیف‌داری برای نمایش با فیلترهای انتخاب‌شده پیدا نشد.', 'hooshyar-woo-elements') . '</div></div>';
                return;
            }
            foreach ($groups as $group) {
                echo '<section class="hyw-product-group">';
                if (($settings['show_group_title'] ?? 'yes') === 'yes') {
                    echo '<h3 class="hyw-product-group-title">' . esc_html($group['term']->name) . '</h3>';
                }
                $this->render_products_track($group['products'], $settings, $layout);
                echo '</section>';
            }
            echo '</div>';
            return;
        }

        $query_limit = $initial_limit + ($this->mode === 'latest' ? 1 : 0);
        $products = wc_get_products($this->query_args($settings, 0, $query_limit));
        $has_more = $this->mode === 'latest' && count($products) > $initial_limit;
        if ($has_more) {
            $products = array_slice($products, 0, $initial_limit);
        }
        if (empty($products)) {
            echo '<div class="hyw-empty">' . esc_html__('محصولی برای نمایش با فیلترهای انتخاب‌شده یافت نشد.', 'hooshyar-woo-elements') . '</div></div>';
            return;
        }

        $this->render_products_track($products, $settings, $layout);

        if ($this->mode === 'latest' && $has_more) {
            $payload = [
                'mode' => 'latest',
                'settings' => [
                    'categories' => array_filter(array_map('absint', (array) ($settings['categories'] ?? []))),
                    'tags' => array_filter(array_map('absint', (array) ($settings['tags'] ?? []))),
                    'stock_status' => $settings['stock_status'] ?? 'instock',
                    'featured' => $settings['featured'] ?? '',
                    'show_image' => $settings['show_image'] ?? 'yes',
                    'show_title' => $settings['show_title'] ?? 'yes',
                    'show_price' => $settings['show_price'] ?? 'yes',
                    'show_rating' => $settings['show_rating'] ?? '',
                    'show_sale_badge' => $settings['show_sale_badge'] ?? 'yes',
                    'show_favorite' => $settings['show_favorite'] ?? 'yes',
                    'show_variations' => $settings['show_variations'] ?? 'yes',
                    'show_quantity' => $settings['show_quantity'] ?? 'yes',
                    'show_cart_button' => $settings['show_cart_button'] ?? 'yes',
                    'show_sale_timer' => $settings['show_sale_timer'] ?? 'yes',
                    'sale_end_override' => $settings['sale_end_override'] ?? '',
                    'card_template' => $settings['card_template'] ?? 'classic',
                ],
                'offset' => $initial_limit,
                'limit' => max(1, min(24, (int) ($settings['load_amount'] ?? 4))),
                'nonce' => wp_create_nonce('hyw_load_products'),
            ];
            echo '<script type="application/json" class="hyw-load-config">' . wp_json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . '</script>';
            if (($settings['load_mode'] ?? 'button') === 'button') {
                echo '<div class="hyw-load-wrap"><button type="button" class="hyw-load-more">' . esc_html($settings['load_text'] ?? __('بارگذاری محصولات بیشتر', 'hooshyar-woo-elements')) . '</button></div>';
            } else {
                echo '<div class="hyw-load-sentinel" aria-hidden="true"></div>';
            }
        }

        echo '</div>';
    }

    private function render_products_track($products, $settings, $layout) {
        $is_carousel = in_array($layout, ['slider', 'carousel'], true);
        $navigation = $settings['navigation_position'] ?? 'bottom';
        $autoplay = ($settings['autoplay'] ?? '') === 'yes';
        $loop = ($settings['infinite_loop'] ?? 'yes') === 'yes';
        $speed = max(1500, min(12000, (int) ($settings['autoplay_speed'] ?? 4500)));
        $show_dots = ($settings['show_dots'] ?? 'yes') === 'yes';
        $transition_speed = max(150, min(2000, (int) ($settings['transition_speed'] ?? 450)));

        if ($is_carousel) {
            echo '<div class="hyw-carousel hyw-product-carousel" data-hyw-carousel="1" data-effect="' . esc_attr($this->get_carousel_effect($settings)) . '" data-autoplay="' . ($autoplay ? '1' : '0') . '" data-loop="' . ($loop ? '1' : '0') . '" data-speed="' . esc_attr($speed) . '" data-transition-speed="' . esc_attr($transition_speed) . '" style="--hyw-transition-duration:' . esc_attr($transition_speed) . 'ms" data-step="' . ($layout === 'slider' ? 'page' : 'card') . '">';
            if (in_array($navigation, ['top', 'both'], true)) {
                $this->render_carousel_navigation('top');
            }
        }

        echo '<div class="hyw-products-track hyw-carousel-track hyw-layout-' . esc_attr($layout) . '" data-products-grid data-carousel-track role="list">';
        foreach ($products as $product) {
            $this->product_card($product, $settings);
        }
        echo '</div>';

        if ($is_carousel) {
            if (in_array($navigation, ['bottom', 'both'], true)) {
                $this->render_carousel_navigation('bottom');
            }
            if ($show_dots) {
                $this->render_carousel_dots(__('انتخاب اسلاید محصولات', 'hooshyar-woo-elements'));
            }
            echo '</div>';
        }
    }

    public function product_card($product, $settings) {
        if (!$product instanceof WC_Product) {
            return;
        }

        $id = $product->get_id();
        $is_variable = $product->is_type('variable');
        $card_instance_id = function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid('hyw', false);
        $show_image = ($settings['show_image'] ?? 'yes') === 'yes';
        $show_title = ($settings['show_title'] ?? 'yes') === 'yes';
        $show_price = ($settings['show_price'] ?? 'yes') === 'yes';
        $show_rating = ($settings['show_rating'] ?? '') === 'yes';
        $show_sale_badge = ($settings['show_sale_badge'] ?? 'yes') === 'yes';
        $show_favorite = ($settings['show_favorite'] ?? 'yes') === 'yes';
        $show_hover_image = $show_image && ($settings['show_hover_image'] ?? 'yes') === 'yes';
        $show_quick_view = $show_image && ($settings['show_quick_view'] ?? 'yes') === 'yes';
        $show_variations = ($settings['show_variations'] ?? 'yes') === 'yes';
        $show_quantity = ($settings['show_quantity'] ?? 'yes') === 'yes';
        $show_cart_button = ($settings['show_cart_button'] ?? 'yes') === 'yes';
        $show_sale_timer = ($settings['show_sale_timer'] ?? 'yes') === 'yes';
        $quick_view_show_description = ($settings['quick_view_show_description'] ?? 'yes') === 'yes';
        $quick_view_show_attributes = ($settings['quick_view_show_attributes'] ?? 'yes') === 'yes';
        $available = $product->is_purchasable() && $product->is_in_stock();
        $link_button = $product->is_type('external') || $product->is_type('grouped') || ($is_variable && !$show_variations);

        $image_id = (int) $product->get_image_id();
        $image = $image_id ? wp_get_attachment_image_url($image_id, 'woocommerce_thumbnail') : false;
        if (!$image) {
            $image = wc_placeholder_img_src('woocommerce_thumbnail');
        }
        $quick_view_image = $image_id ? wp_get_attachment_image_url($image_id, 'large') : false;
        if (!$quick_view_image) {
            $quick_view_image = $image;
        }
        $variation_attributes = $is_variable ? $product->get_variation_attributes() : [];
        $available_variations = ($is_variable && ($show_variations || $show_quick_view || $show_hover_image))
            ? $product->get_available_variations()
            : [];

        $hover_image = false;
        if ($show_hover_image) {
            $gallery_image_ids = $product->get_gallery_image_ids();
            $gallery_image_id = !empty($gallery_image_ids[0]) ? (int) $gallery_image_ids[0] : 0;
            if ($gallery_image_id && $gallery_image_id !== $image_id) {
                $hover_image = wp_get_attachment_image_url($gallery_image_id, 'woocommerce_thumbnail');
            }
            // Variable products can still swap on hover when their first alternate photo
            // is set on a variation rather than in the parent gallery.
            if (!$hover_image) {
                foreach ($available_variations as $available_variation) {
                    if (!empty($available_variation['image']['src']) && (int) ($available_variation['image_id'] ?? 0) !== $image_id) {
                        $hover_image = $available_variation['image']['src'];
                        break;
                    }
                }
            }
        }

        $variations = [];
        if ($available_variations) {
            foreach ($available_variations as $variation) {
                $variation_image = !empty($variation['image']['src']) ? $variation['image']['src'] : '';
                $variations[] = [
                    'variation_id' => (int) $variation['variation_id'],
                    'attributes' => $variation['attributes'],
                    'is_in_stock' => (bool) $variation['is_in_stock'],
                    'is_purchasable' => (bool) $variation['is_purchasable'],
                    'price_html' => wp_kses_post($variation['price_html']),
                    'image' => $variation_image,
                ];
            }
        }

        $quick_view_options = [];
        if ($show_quick_view && $is_variable) {
            foreach ($variation_attributes as $attribute_name => $options) {
                $formatted_options = [];
                foreach ($options as $option) {
                    $term = taxonomy_exists($attribute_name) ? get_term_by('slug', $option, $attribute_name) : false;
                    $formatted_options[] = [
                        'value' => (string) $option,
                        'label' => $term && !is_wp_error($term) ? $term->name : (string) $option,
                    ];
                }
                $quick_view_options[] = [
                    'name' => 'attribute_' . sanitize_title($attribute_name),
                    'label' => wc_attribute_label($attribute_name),
                    'options' => $formatted_options,
                ];
            }
        }

        $quick_view_specs = [];
        if ($show_quick_view && $quick_view_show_attributes) {
            if ($product->get_sku()) {
                $quick_view_specs[] = [
                    'label' => __('شناسه محصول', 'hooshyar-woo-elements'),
                    'value' => $product->get_sku(),
                ];
            }
            foreach ($product->get_attributes() as $attribute) {
                if (method_exists($attribute, 'get_visible') && !$attribute->get_visible()) {
                    continue;
                }
                $attribute_name = $attribute->get_name();
                $attribute_value = trim(wp_strip_all_tags($product->get_attribute($attribute_name)));
                if ($attribute_value !== '') {
                    $quick_view_specs[] = [
                        'label' => wc_attribute_label($attribute_name),
                        'value' => $attribute_value,
                    ];
                }
            }
        }
        $price_html = wp_kses_post($product->get_price_html());
        $short_description = $show_quick_view && $quick_view_show_description ? wp_kses_post($product->get_short_description()) : '';
        $quick_view_layout = $settings['quick_view_layout'] ?? 'split';
        if (!in_array($quick_view_layout, ['split', 'stacked'], true)) {
            $quick_view_layout = 'split';
        }
        $quick_view_data = [
            'product_id' => (int) $id,
            'title' => $product->get_name(),
            'url' => get_permalink($id),
            'buy_url' => esc_url_raw($product->is_type('external') ? $product->get_product_url() : get_permalink($id)),
            'image' => $quick_view_image,
            'price_html' => $price_html,
            'description' => $short_description,
            'specs' => $quick_view_specs,
            'attributes' => $quick_view_options,
            'is_variable' => $is_variable,
            'is_purchasable' => $product->is_purchasable(),
            'in_stock' => $product->is_in_stock(),
            'is_external' => $product->is_type('external'),
            'is_grouped' => $product->is_type('grouped'),
            'layout' => $quick_view_layout,
            'button_text' => __('افزودن به سبد خرید', 'hooshyar-woo-elements'),
            'product_link_text' => __('مشاهده صفحه محصول', 'hooshyar-woo-elements'),
            'stock_text' => $product->is_in_stock() ? __('موجود', 'hooshyar-woo-elements') : __('ناموجود', 'hooshyar-woo-elements'),
        ];

        $card_template = $settings['card_template'] ?? 'classic';
        if (!in_array($card_template, ['classic', 'minimal', 'horizontal', '3d', 'premium', 'overlay'], true)) {
            $card_template = 'classic';
        }
        echo '<article class="hyw-product hyw-product--' . esc_attr($card_template) . '" role="listitem" data-product-id="' . esc_attr($id) . '" data-variable="' . ($is_variable ? '1' : '0') . '" data-variations="' . esc_attr(wp_json_encode($variations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) . '">';
        if ($show_image) {
            $image_classes = 'hyw-product-image';
            if ($hover_image) {
                $image_classes .= ' has-hover-image';
            }
            echo '<div class="' . esc_attr($image_classes) . '"><a href="' . esc_url(get_permalink($id)) . '"><img class="hyw-product-image-primary" loading="lazy" decoding="async" src="' . esc_url($image) . '" data-default-src="' . esc_url($image) . '"' . ($hover_image ? ' data-hover-src="' . esc_url($hover_image) . '"' : '') . ' alt="' . esc_attr($product->get_name()) . '">';
            if ($hover_image) {
                echo '<img class="hyw-product-image-secondary" loading="lazy" decoding="async" src="' . esc_url($hover_image) . '" alt="" aria-hidden="true">';
            }
            echo '</a>';
            if ($show_sale_badge && $product->is_on_sale()) {
                $regular = (float) $product->get_regular_price();
                $sale = (float) $product->get_sale_price();
                if ($is_variable) {
                    $regular = (float) $product->get_variation_regular_price('min');
                    $sale = (float) $product->get_variation_sale_price('min');
                }
                $percent = $regular > 0 && $sale > 0 ? (int) round((($regular - $sale) / $regular) * 100) : 0;
                if ($percent > 0) {
                    echo '<span class="hyw-badge">' . esc_html($percent) . '<b>' . esc_html__('٪', 'hooshyar-woo-elements') . '</b></span>';
                }
            }
            if ($show_favorite) {
                echo '<button class="hyw-fav" type="button" aria-label="' . esc_attr__('افزودن به علاقه‌مندی‌ها', 'hooshyar-woo-elements') . '">♡</button>';
            }
            if ($show_quick_view) {
                $quick_view_style = $settings['quick_view_button_style'] ?? 'icon';
                if (!in_array($quick_view_style, ['icon', 'text', 'both'], true)) {
                    $quick_view_style = 'icon';
                }
                $quick_view_button_text = trim((string) ($settings['quick_view_button_text'] ?? __('مشاهده سریع', 'hooshyar-woo-elements')));
                if ($quick_view_button_text === '') {
                    $quick_view_button_text = __('مشاهده سریع', 'hooshyar-woo-elements');
                }
                echo '<button type="button" class="hyw-quick-view-button hyw-quick-view-button--' . esc_attr($quick_view_style) . '" data-hyw-quick-view aria-label="' . esc_attr($quick_view_button_text) . '" title="' . esc_attr($quick_view_button_text) . '" aria-haspopup="dialog">';
                if ($quick_view_style !== 'text') {
                    echo '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.5"></circle><path d="m16 16 4.5 4.5M10.8 7.5v6.6M7.5 10.8h6.6"></path></svg>';
                }
                if ($quick_view_style !== 'icon') {
                    echo '<span>' . esc_html($quick_view_button_text) . '</span>';
                }
                echo '</button>';
            }
            echo '</div>';
        }

        $has_body_content = $show_title || $show_price || $show_rating || ($show_sale_timer && $product->is_on_sale()) || ($is_variable && $show_variations) || ($available && ($show_quantity || $show_cart_button));
        if ($has_body_content) {
            echo '<div class="hyw-product-body">';
            if ($show_title) {
                echo '<a class="hyw-product-name" href="' . esc_url(get_permalink($id)) . '">' . esc_html($product->get_name()) . '</a>';
            }
            if ($show_rating && wc_review_ratings_enabled() && $product->get_rating_count()) {
                echo '<div class="hyw-product-rating">' . wp_kses_post(wc_get_rating_html($product->get_average_rating(), $product->get_rating_count())) . '</div>';
            }
            if ($show_price) {
                echo '<div class="hyw-price" data-price-wrap data-default-price="' . esc_attr($price_html) . '">' . $price_html . '</div>';
            }

            if ($show_sale_timer && $product->is_on_sale()) {
                $sale_end = $product->get_date_on_sale_to();
                $sale_end_timestamp = $sale_end ? $sale_end->getTimestamp() : false;
                if (!$sale_end_timestamp && !empty($settings['sale_end_override'])) {
                    $sale_end_timestamp = strtotime(sanitize_text_field($settings['sale_end_override']));
                }
                if ($sale_end_timestamp && $sale_end_timestamp > time()) {
                    echo '<div class="hyw-sale-countdown" data-sale-end="' . esc_attr($sale_end_timestamp) . '"><span>' . esc_html__('پایان تخفیف:', 'hooshyar-woo-elements') . '</span> <b>--:--:--</b></div>';
                }
            }

            if ($is_variable && $show_variations) {
                $attributes = $variation_attributes;
                if ($attributes) {
                    echo '<div class="hyw-attributes">';
                    foreach ($attributes as $attribute_name => $options) {
                        $label = wc_attribute_label($attribute_name);
                        $attribute_key = 'attribute_' . sanitize_title($attribute_name);
                        $attribute_id = 'hyw-attribute-' . $id . '-' . $card_instance_id . '-' . sanitize_title($attribute_name);
                        echo '<label class="screen-reader-text" for="' . esc_attr($attribute_id) . '">' . esc_html($label) . '</label>';
                        echo '<select id="' . esc_attr($attribute_id) . '" class="hyw-attribute" aria-label="' . esc_attr($label) . '" data-attribute="' . esc_attr($attribute_key) . '"><option value="">' . esc_html(sprintf(__('انتخاب %s', 'hooshyar-woo-elements'), $label)) . '</option>';
                        foreach ($options as $option) {
                            $term = taxonomy_exists($attribute_name) ? get_term_by('slug', $option, $attribute_name) : false;
                            $option_label = $term && !is_wp_error($term) ? $term->name : $option;
                            echo '<option value="' . esc_attr($option) . '">' . esc_html($option_label) . '</option>';
                        }
                        echo '</select>';
                    }
                    echo '</div>';
                }
            }

            if ($available && ($show_quantity || $show_cart_button)) {
                echo '<div class="hyw-buy-row">';
                if ($show_quantity && !$link_button) {
                    echo '<div class="hyw-qty"><button type="button" class="hyw-qty-minus" aria-label="' . esc_attr__('کاهش تعداد', 'hooshyar-woo-elements') . '">−</button><input type="number" class="hyw-qty-input" min="1" value="1" inputmode="numeric" aria-label="' . esc_attr__('تعداد', 'hooshyar-woo-elements') . '"><button type="button" class="hyw-qty-plus" aria-label="' . esc_attr__('افزایش تعداد', 'hooshyar-woo-elements') . '">+</button></div>';
                }
                if ($show_cart_button) {
                    if ($link_button) {
                        $button_url = $product->is_type('external') ? $product->get_product_url() : get_permalink($id);
                        echo '<a class="hyw-add-cart" href="' . esc_url($button_url) . '" aria-label="' . esc_attr__('مشاهده و خرید محصول', 'hooshyar-woo-elements') . '"><span class="screen-reader-text">' . esc_html__('مشاهده محصول', 'hooshyar-woo-elements') . '</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg></a>';
                    } else {
                        echo '<button type="button" class="hyw-add-cart" data-hyw-add-to-cart aria-label="' . esc_attr__('افزودن به سبد خرید', 'hooshyar-woo-elements') . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg></button>';
                    }
                }
                echo '</div>';
            }
            echo '<div class="hyw-feedback" aria-live="polite"></div></div>';
        }
        if ($show_quick_view) {
            echo '<script type="application/json" class="hyw-product-quick-data">' . wp_json_encode($quick_view_data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . '</script>';
        }
        echo '</article>';
    }
}

class HYW_Sale_Products_Widget extends HYW_Products_Widget {
    protected $mode = 'sale';
}

class HYW_Latest_Products_Widget extends HYW_Products_Widget {
    protected $mode = 'latest';
}
