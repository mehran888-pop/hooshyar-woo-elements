<?php
if (!defined('ABSPATH')) exit;

abstract class HYW_Widget_Base extends \Elementor\Widget_Base {
    public function get_categories() {
        return ['general'];
    }

    public function get_style_depends() {
        return ['hyw-elements'];
    }

    public function get_script_depends() {
        return ['hyw-elements'];
    }

    protected function register_common_style_controls() {
        $this->start_controls_section('hyw_style_section', [
            'label' => __('استایل عمومی بخش', 'hooshyar-woo-elements'),
            'tab' => \Elementor\Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('title_color', [
            'label' => __('رنگ عنوان بخش', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .hyw-heading' => 'color: {{VALUE}};'],
        ]);
        $this->add_control('accent_color', [
            'label' => __('رنگ تأکیدی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#c49a52',
            'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-accent: {{VALUE}};'],
        ]);
        $this->add_control('section_background', [
            'label' => __('پس‌زمینه بخش', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'selectors' => ['{{WRAPPER}} .hyw-widget' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('content_alignment', [
            'label' => __('تراز محتوا و آیتم‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::CHOOSE,
            'options' => [
                'start' => ['title' => __('راست / ابتدا', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-right'],
                'center' => ['title' => __('وسط', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-center'],
                'end' => ['title' => __('چپ / انتها', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-left'],
            ],
            'selectors' => [
                '{{WRAPPER}} .hyw-widget' => 'text-align: {{VALUE}};',
                '{{WRAPPER}} .hyw-section-head' => 'justify-content: {{VALUE}};',
                '{{WRAPPER}} .hyw-product-body, {{WRAPPER}} .hyw-post-body, {{WRAPPER}} .hyw-story, {{WRAPPER}} .hyw-brand' => 'align-items: {{VALUE}}; text-align: {{VALUE}};',
                '{{WRAPPER}} .hyw-price, {{WRAPPER}} .hyw-buy-row, {{WRAPPER}} .hyw-carousel-controls, {{WRAPPER}} .hyw-hero-actions' => 'justify-content: {{VALUE}};',
            ],
        ]);
        $this->add_control('layout_direction', [
            'label' => __('جهت چیدمان المان‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'rtl' => __('راست‌چین به چپ (RTL)', 'hooshyar-woo-elements'),
                'ltr' => __('چپ‌چین به راست (LTR)', 'hooshyar-woo-elements'),
            ],
            'default' => 'rtl',
            'description' => __('ترتیب آیتم‌ها و جهت متن را برای همین ابزارک تغییر می‌دهد.', 'hooshyar-woo-elements'),
            'selectors' => [
                '{{WRAPPER}} .hyw-widget' => 'direction: {{VALUE}} !important;',
                '{{WRAPPER}} .hyw-carousel-track' => 'direction: {{VALUE}} !important;',
            ],
        ]);
        $this->register_font_controls('{{WRAPPER}} .hyw-widget');
        $this->add_control('carousel_control_background', [
            'label' => __('پس‌زمینه فلش‌های ناوبری', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#ffffff',
            'selectors' => ['{{WRAPPER}} .hyw-carousel-controls button' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('carousel_control_color', [
            'label' => __('رنگ فلش‌های ناوبری', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#242932',
            'selectors' => ['{{WRAPPER}} .hyw-carousel-controls button' => 'color: {{VALUE}};'],
        ]);
        $this->add_control('carousel_control_border', [
            'label' => __('رنگ حاشیه فلش‌ها', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::COLOR,
            'default' => '#e7e9ec',
            'selectors' => ['{{WRAPPER}} .hyw-carousel-controls button' => 'border-color: {{VALUE}};'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_heading_typography',
            'label' => __('تایپوگرافی عنوان بخش', 'hooshyar-woo-elements'),
            'selector' => '{{WRAPPER}} .hyw-heading',
        ]);
        $this->add_responsive_control('section_padding', [
            'label' => __('فاصله داخلی بخش', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::DIMENSIONS,
            'size_units' => ['px', 'em', '%'],
            'selectors' => [
                '{{WRAPPER}} .hyw-widget' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
            ],
        ]);

        $this->end_controls_section();
    }

    protected function register_font_controls($selector) {
        $this->add_control('font_source', [
            'label' => __('منبع فونت', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'inherit' => __('فونت قالب (پیش‌فرض)', 'hooshyar-woo-elements'),
                'global' => __('فونت عمومی المنتور', 'hooshyar-woo-elements'),
                'persian' => __('فونت فارسی آماده', 'hooshyar-woo-elements'),
                'custom' => __('فونت اختصاصی المنتور', 'hooshyar-woo-elements'),
            ],
            'default' => 'inherit',
            'description' => __('فونت قالب در حالت پیش‌فرض ارث‌بری می‌شود؛ فونت‌های اختصاصی Elementor نیز از کنترل تایپوگرافی قابل انتخاب هستند.', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('font_family_preset', [
            'label' => __('انتخاب فونت فارسی', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'Vazirmatn' => __('وزیرمتن (Vazirmatn)', 'hooshyar-woo-elements'),
                'IRANSans' => __('ایران‌سنس (IRANSans)', 'hooshyar-woo-elements'),
                'IRANSansX' => __('ایران‌سنس ایکس (IRANSansX)', 'hooshyar-woo-elements'),
                'Yekan Bakh' => __('یکان‌بخ (Yekan Bakh)', 'hooshyar-woo-elements'),
                'Dana' => __('دانا (Dana)', 'hooshyar-woo-elements'),
                'Peyda' => __('پیدا (Peyda)', 'hooshyar-woo-elements'),
                'Estedad' => __('استعداد (Estedad)', 'hooshyar-woo-elements'),
                'Shabnam' => __('شبنم (Shabnam)', 'hooshyar-woo-elements'),
                'Sahel' => __('ساحل (Sahel)', 'hooshyar-woo-elements'),
                'Samim' => __('صمیم (Samim)', 'hooshyar-woo-elements'),
                'Tanha' => __('تنها (Tanha)', 'hooshyar-woo-elements'),
                'Parastoo' => __('پرستو (Parastoo)', 'hooshyar-woo-elements'),
                'Noto Sans Arabic' => __('نوتو سنس عربیک (Noto Sans Arabic)', 'hooshyar-woo-elements'),
                'Noto Naskh Arabic' => __('نوتو نسخ عربیک (Noto Naskh Arabic)', 'hooshyar-woo-elements'),
            ],
            'default' => 'Vazirmatn',
            'selectors' => [$selector => 'font-family: "{{VALUE}}", sans-serif;'],
            'condition' => ['font_source' => 'persian'],
        ]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), [
            'name' => 'hyw_custom_font_typography',
            'label' => __('فونت اختصاصی و تایپوگرافی', 'hooshyar-woo-elements'),
            'selector' => $selector,
            'condition' => ['font_source' => 'custom'],
        ]);
    }

    protected function add_carousel_effect_control($condition) {
        $this->add_control('carousel_effect', [
            'label' => __('افکت کاروسل و اسلاید', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => [
                'coverflow' => __('کاورفلو سه‌بعدی (پیش‌فرض)', 'hooshyar-woo-elements'),
                'depth' => __('عمق سه‌بعدی', 'hooshyar-woo-elements'),
                'stack' => __('کارت‌های لایه‌ای سه‌بعدی', 'hooshyar-woo-elements'),
                'slide' => __('حرکت افقی کلاسیک', 'hooshyar-woo-elements'),
            ],
            'default' => 'coverflow',
            'condition' => $condition,
            'description' => __('افکت فقط روی چیدمان اسلایدی و کاروسل اعمال می‌شود؛ برای حرکت ساده، حالت کلاسیک را انتخاب کنید.', 'hooshyar-woo-elements'),
        ]);
    }

    protected function get_carousel_effect($settings) {
        $effect = $settings['carousel_effect'] ?? 'coverflow';
        return in_array($effect, ['coverflow', 'depth', 'stack', 'slide'], true) ? $effect : 'coverflow';
    }

    protected function render_heading($settings, $fallback) {
        if (($settings['show_heading'] ?? 'yes') !== 'yes') {
            return;
        }

        $title = isset($settings['title']) ? trim((string) $settings['title']) : $fallback;
        $subtitle = isset($settings['subtitle']) ? trim((string) $settings['subtitle']) : '';
        $more_text = isset($settings['more_text']) ? trim((string) $settings['more_text']) : '';
        $more_url = $settings['more_url']['url'] ?? '';
        if ($title === '' && $subtitle === '' && ($more_text === '' || $more_url === '')) {
            return;
        }

        $allowed_tags = ['h2', 'h3', 'h4'];
        $tag = $settings['title_tag'] ?? 'h2';
        if (!in_array($tag, $allowed_tags, true)) {
            $tag = 'h2';
        }

        echo '<div class="hyw-section-head"><div class="hyw-section-heading-copy">';
        if ($title !== '') {
            echo '<' . esc_attr($tag) . ' class="hyw-heading">' . esc_html($title) . '</' . esc_attr($tag) . '>';
        }
        if ($subtitle !== '') {
            echo '<p class="hyw-section-subtitle">' . esc_html($subtitle) . '</p>';
        }
        echo '</div>';

        if ($more_text !== '' && $more_url !== '') {
            $target = !empty($settings['more_url']['is_external']) ? ' target="_blank" rel="noopener noreferrer"' : '';
            echo '<a class="hyw-more" href="' . esc_url($more_url) . '"' . $target . '>' . esc_html($more_text) . '</a>';
        }
        echo '</div>';
    }

    protected function add_heading_controls() {
        $this->add_control('show_heading', [
            'label' => __('نمایش عنوان بخش', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'label_on' => __('نمایش', 'hooshyar-woo-elements'),
            'label_off' => __('مخفی', 'hooshyar-woo-elements'),
            'return_value' => 'yes',
            'default' => 'yes',
        ]);
        $this->add_control('title', [
            'label' => __('عنوان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => __('عنوان بخش', 'hooshyar-woo-elements'),
        ]);
        $this->add_control('subtitle', [
            'label' => __('زیرعنوان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
        ]);
        $this->add_control('title_tag', [
            'label' => __('تگ عنوان', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::SELECT,
            'options' => ['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4'],
            'default' => 'h2',
        ]);
        $this->add_control('more_text', [
            'label' => __('متن لینک بیشتر', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
        ]);
        $this->add_control('more_url', [
            'label' => __('لینک بیشتر', 'hooshyar-woo-elements'),
            'type' => \Elementor\Controls_Manager::URL,
            'default' => ['url' => ''],
        ]);
    }

    protected function render_carousel_navigation($position) {
        if (!in_array($position, ['top', 'bottom'], true)) {
            return;
        }
        echo '<div class="hyw-carousel-controls hyw-carousel-controls--' . esc_attr($position) . '" role="group" aria-label="' . esc_attr__('کنترل پیمایش', 'hooshyar-woo-elements') . '">';
        echo '<button type="button" class="hyw-carousel-prev" data-carousel-direction="prev" aria-label="' . esc_attr__('اسلاید قبلی', 'hooshyar-woo-elements') . '"><span aria-hidden="true">›</span></button>';
        echo '<button type="button" class="hyw-carousel-next" data-carousel-direction="next" aria-label="' . esc_attr__('اسلاید بعدی', 'hooshyar-woo-elements') . '"><span aria-hidden="true">‹</span></button>';
        echo '</div>';
    }

    protected function render_carousel_dots($label) {
        echo '<div class="hyw-carousel-dots" role="group" aria-label="' . esc_attr($label) . '"></div>';
    }
}
