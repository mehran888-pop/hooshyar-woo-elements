<?php
if (!defined('ABSPATH')) exit;

use Elementor\Controls_Manager as HYW_CM;

/**
 * Base class for every Hooshyar widget: shared controls (heading, direction,
 * animation, carousel engine, per-element style blocks) and shared renderers.
 */
abstract class HYW_Widget_Base extends \Elementor\Widget_Base {

    /** Per-widget carousel defaults: slides per view [desktop, tablet, mobile]. */
    protected $carousel_defaults = ['slides' => [4, 3, 2], 'gap' => 16, 'autoplay' => 'no', 'loop' => 'yes', 'dots' => 'yes', 'arrows' => 'yes'];

    public function get_categories() { return ['hyw-elements']; }
    public function get_style_depends() { return ['hyw-elements']; }
    public function get_script_depends() { return ['hyw-elements']; }
    public function get_keywords() { return ['hooshyar', 'hyw', 'woocommerce', 'shop', 'فروشگاه', 'هوشیار']; }

    /* ------------------------------------------------------------------ */
    /* Guarded rendering                                                   */
    /* ------------------------------------------------------------------ */

    /** Every widget renders through render_widget(); see render() below. */
    abstract protected function render_widget();

    /**
     * A fatal error inside one widget must never take the page down: on the front end that is a white
     * screen, and inside the Elementor preview it leaves the editor on its loading spinner forever.
     * The output is buffered so that a failure leaves no half-open markup behind; editors get the reason
     * in place of the widget, visitors get nothing, and the error is always written to the PHP log.
     */
    protected function render() {
        $level = ob_get_level();
        ob_start();
        try {
            $this->render_widget();
            echo ob_get_clean(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is built.
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) ob_end_clean();
            HYW_Helpers::log_error($this->get_name(), $e);
            if (HYW_Helpers::is_edit_context()) {
                echo '<div class="hyw-widget-error" role="alert" dir="rtl" style="padding:14px 16px;border:1px dashed #e11d48;border-radius:10px;background:#fff1f2;color:#9f1239;font-size:13px;line-height:1.9">'
                    . '<strong>' . esc_html(sprintf(__('ابزارک «%s» نمایش داده نشد.', 'hooshyar-woo-elements'), $this->get_title())) . '</strong><br>'
                    . '<span dir="ltr" style="display:block;text-align:left;font-family:monospace;font-size:12px">' . esc_html($e->getMessage() . ' — ' . basename($e->getFile()) . ':' . $e->getLine()) . '</span></div>';
            }
        }
    }

    /**
     * Settings for render_widget(), with every value forced into the shape its control type guarantees.
     * Elementor's own UI only ever saves these shapes; imported, hand-edited or otherwise damaged element
     * data can hold anything, and render code is written against the shapes.
     */
    protected function safe_settings() {
        $settings = $this->get_settings_for_display();
        return HYW_Helpers::shape_settings(is_array($settings) ? $settings : [], (array) $this->get_controls());
    }

    /* ------------------------------------------------------------------ */
    /* Small control helpers (thin wrappers over standard Elementor controls) */
    /* ------------------------------------------------------------------ */

    protected function on($s, $key, $default = 'yes') {
        $value = array_key_exists($key, (array) $s) && $s[$key] !== null ? $s[$key] : $default;
        return $value === 'yes';
    }

    protected function c_switch($id, $label, $default = 'yes', $args = []) {
        $this->add_control($id, array_merge(['label' => $label, 'type' => HYW_CM::SWITCHER, 'return_value' => 'yes', 'default' => $default], $args));
    }

    protected function c_color($id, $label, $selectors, $args = []) {
        $this->add_control($id, array_merge(['label' => $label, 'type' => HYW_CM::COLOR, 'selectors' => $selectors], $args));
    }

    protected function c_typo($id, $selector, $label = null) {
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name' => $id, 'label' => $label ?: __('تایپوگرافی', 'hooshyar-woo-elements'), 'selector' => $selector]);
    }

    protected function c_size($id, $label, $selectors, $range = [0, 100], $units = ['px'], $args = []) {
        $ranges = [];
        foreach ($units as $unit) $ranges[$unit] = ($unit === 'px') ? ['min' => $range[0], 'max' => $range[1]] : ['min' => 0, 'max' => 100];
        $this->add_responsive_control($id, array_merge(['label' => $label, 'type' => HYW_CM::SLIDER, 'size_units' => $units, 'range' => $ranges, 'selectors' => $selectors], $args));
    }

    protected function c_dims($id, $label, $selector, $property = 'padding', $args = []) {
        $this->add_responsive_control($id, array_merge(['label' => $label, 'type' => HYW_CM::DIMENSIONS, 'size_units' => ['px', 'em', '%'], 'selectors' => [$selector => $property . ':{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']], $args));
    }

    protected function c_heading($id, $label) {
        $this->add_control($id, ['label' => $label, 'type' => HYW_CM::HEADING, 'separator' => 'before']);
    }

    /**
     * One complete Style-tab section for a single element.
     * $features: color, bg, typo, border, radius, padding, margin, shadow, size(=font-size).
     */
    protected function style_block($id, $label, $selector, $features, $args = []) {
        $sel = '{{WRAPPER}} ' . $selector;
        $section = ['label' => $label, 'tab' => HYW_CM::TAB_STYLE];
        if (!empty($args['condition'])) $section['condition'] = $args['condition'];
        $this->start_controls_section($id . '_style', $section);
        if (in_array('color', $features, true)) $this->c_color($id . '_color', __('رنگ', 'hooshyar-woo-elements'), [$sel => 'color:{{VALUE}};']);
        if (in_array('bg', $features, true)) $this->c_color($id . '_bg', __('پس‌زمینه', 'hooshyar-woo-elements'), [$sel => 'background-color:{{VALUE}};']);
        if (in_array('typo', $features, true)) $this->c_typo($id . '_typo', $sel);
        if (in_array('size', $features, true)) $this->c_size($id . '_size', __('اندازه', 'hooshyar-woo-elements'), [$sel => 'font-size:{{SIZE}}{{UNIT}};'], [8, 60]);
        if (in_array('border', $features, true)) $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => $id . '_border', 'selector' => $sel]);
        if (in_array('radius', $features, true)) $this->c_dims($id . '_radius', __('گردی گوشه‌ها', 'hooshyar-woo-elements'), $sel, 'border-radius');
        if (in_array('shadow', $features, true)) $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => $id . '_shadow', 'selector' => $sel]);
        if (in_array('padding', $features, true)) $this->c_dims($id . '_padding', __('فاصله داخلی', 'hooshyar-woo-elements'), $sel, 'padding');
        if (in_array('margin', $features, true)) $this->c_dims($id . '_margin', __('فاصله خارجی', 'hooshyar-woo-elements'), $sel, 'margin');
        if (!empty($args['extra']) && is_callable($args['extra'])) call_user_func($args['extra'], $sel);
        $this->end_controls_section();
    }

    /* ------------------------------------------------------------------ */
    /* Heading                                                             */
    /* ------------------------------------------------------------------ */

    protected function add_heading_controls() {
        $this->add_control('title', ['label' => __('عنوان', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('عنوان بخش', 'hooshyar-woo-elements'), 'label_block' => true]);
        $this->add_control('subtitle', ['label' => __('زیرعنوان', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => '', 'label_block' => true]);
        $this->add_control('title_tag', ['label' => __('تگ عنوان', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'div'], 'default' => 'h2']);
        $this->add_control('more_text', ['label' => __('متن لینک بیشتر', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => '']);
        $this->add_control('more_url', ['label' => __('لینک بیشتر', 'hooshyar-woo-elements'), 'type' => HYW_CM::URL, 'default' => ['url' => '']]);
    }

    protected function render_heading($settings, $fallback) {
        $title = isset($settings['title']) ? (string) $settings['title'] : $fallback;
        $subtitle = (string) ($settings['subtitle'] ?? '');
        $has_more = !empty($settings['more_text']) && !empty($settings['more_url']['url']);
        if ($title === '' && $subtitle === '' && !$has_more) return;
        $tag = in_array(($settings['title_tag'] ?? 'h2'), ['h2', 'h3', 'h4', 'div'], true) ? $settings['title_tag'] : 'h2';
        echo '<div class="hyw-section-head"><div class="hyw-section-titles">';
        if ($title !== '') echo '<' . $tag . ' class="hyw-heading">' . esc_html($title) . '</' . $tag . '>';
        if ($subtitle !== '') echo '<p class="hyw-subheading">' . esc_html($subtitle) . '</p>';
        echo '</div>';
        if ($has_more) echo '<a class="hyw-more"' . HYW_Helpers::link_attrs($settings['more_url']) . '>' . esc_html($settings['more_text']) . '</a>';
        echo '</div>';
    }

    /* ------------------------------------------------------------------ */
    /* Wrapper, direction, animation                                       */
    /* ------------------------------------------------------------------ */

    protected function add_direction_control() {
        $this->add_control('hyw_dir', ['label' => __('جهت چیدمان', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['' => __('خودکار (مطابق زبان سایت)', 'hooshyar-woo-elements'), 'rtl' => __('راست به چپ (RTL)', 'hooshyar-woo-elements'), 'ltr' => __('چپ به راست (LTR)', 'hooshyar-woo-elements')], 'default' => '']);
    }

    protected function direction($s) {
        $dir = $s['hyw_dir'] ?? '';
        return in_array($dir, ['rtl', 'ltr'], true) ? $dir : (is_rtl() ? 'rtl' : 'ltr');
    }

    /** Opening tag attributes shared by all widgets. */
    protected function wrapper_attrs($s, $classes = []) {
        $classes = array_merge(['hyw-widget'], (array) $classes);
        $classes[] = (($s['font_source'] ?? 'inherit') === 'global') ? 'hyw-font-global' : 'hyw-font-inherit';
        $hover = $s['anim_hover'] ?? '';
        if ($hover) $classes[] = 'hyw-hover-' . sanitize_html_class($hover);
        $attrs = ' class="' . esc_attr(implode(' ', array_filter($classes))) . '" dir="' . esc_attr($this->direction($s)) . '"';
        $reveal = $s['anim_reveal'] ?? '';
        if ($reveal) {
            $attrs .= ' data-hyw-reveal="' . esc_attr(sanitize_html_class($reveal)) . '"';
            $stagger = isset($s['anim_stagger']) && $s['anim_stagger'] !== '' && $s['anim_stagger'] !== null ? absint($s['anim_stagger']) : 60;
            $attrs .= ' data-hyw-stagger="' . esc_attr($stagger) . '" style="--hyw-stagger:' . esc_attr($stagger) . 'ms"';
        }
        return $attrs;
    }

    protected function register_animation_section($with_hover = true) {
        $this->start_controls_section('hyw_animation', ['label' => __('انیمیشن (Animation)', 'hooshyar-woo-elements')]);
        $this->add_control('anim_reveal', ['label' => __('انیمیشن ورود آیتم‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => [
            '' => __('بدون انیمیشن', 'hooshyar-woo-elements'), 'fade' => 'Fade', 'fade-up' => 'Fade Up', 'zoom' => 'Zoom In', 'slide' => 'Slide', 'flip' => '3D Flip',
        ]]);
        $this->add_control('anim_stagger', ['label' => __('تأخیر پلکانی بین آیتم‌ها (ms)', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 0, 'max' => 400, 'step' => 10, 'default' => 60, 'condition' => ['anim_reveal!' => '']]);
        $this->add_control('anim_duration', ['label' => __('مدت انیمیشن ورود (ms)', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 150, 'max' => 2000, 'step' => 50]], 'condition' => ['anim_reveal!' => ''], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-reveal-duration:{{SIZE}}ms;']]);
        if ($with_hover) {
            $this->add_control('anim_hover', ['label' => __('افکت Hover کارت', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'lift', 'options' => [
                '' => __('بدون افکت', 'hooshyar-woo-elements'), 'lift' => __('بالا آمدن', 'hooshyar-woo-elements'), 'zoom' => __('بزرگ‌نمایی تصویر', 'hooshyar-woo-elements'), 'glow' => __('درخشش', 'hooshyar-woo-elements'), 'press' => __('فشرده شدن', 'hooshyar-woo-elements'),
            ]]);
        }
        $this->end_controls_section();
    }

    /* ------------------------------------------------------------------ */
    /* Shared style controls (control IDs from 1.x are preserved)           */
    /* ------------------------------------------------------------------ */

    protected function register_common_style_controls($with_cards = true, $with_heading = true) {
        $this->start_controls_section('hyw_style_section', ['label' => $with_heading ? __('عمومی و عنوان بخش', 'hooshyar-woo-elements') : __('عمومی', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE]);
        $this->add_direction_control();
        $this->c_color('accent_color', __('رنگ تأکیدی', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-widget' => '--hyw-accent:{{VALUE}};']);
        $this->add_control('font_source', ['label' => __('فونت المان', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['inherit' => __('فونت پیش‌فرض قالب (پیشنهادی)', 'hooshyar-woo-elements'), 'global' => __('فونت عمومی المنتور', 'hooshyar-woo-elements')], 'default' => 'inherit']);
        if ($with_heading) {
        $this->c_color('title_color', __('رنگ عنوان بخش', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-heading' => 'color:{{VALUE}};']);
        $this->c_typo('hyw_heading_typography', '{{WRAPPER}} .hyw-heading', __('تایپوگرافی عنوان بخش', 'hooshyar-woo-elements'));
        $this->c_color('subtitle_color', __('رنگ زیرعنوان', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-subheading' => 'color:{{VALUE}};']);
        $this->c_typo('hyw_subheading_typography', '{{WRAPPER}} .hyw-subheading', __('تایپوگرافی زیرعنوان', 'hooshyar-woo-elements'));
        $this->c_color('more_color', __('رنگ لینک «بیشتر»', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-more' => 'color:{{VALUE}};']);
        $this->c_size('head_spacing', __('فاصله عنوان تا محتوا', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-section-head' => 'margin-bottom:{{SIZE}}{{UNIT}};'], [0, 80]);
        }
        $this->end_controls_section();

        if (!$with_cards) return;
        $card = '{{WRAPPER}} .hyw-card';
        $this->start_controls_section('hyw_card_style', ['label' => __('کارت', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE]);
        $this->c_size('section_gap', __('فاصله کارت‌ها', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-widget' => '--hyw-gap:{{SIZE}}{{UNIT}};'], [0, 80]);
        $this->c_dims('card_inner_padding', __('فاصله داخلی کارت', 'hooshyar-woo-elements'), '{{WRAPPER}} .hyw-card .hyw-product-body, {{WRAPPER}} .hyw-card .hyw-card-body');
        $this->start_controls_tabs('hyw_card_tabs');
        $this->start_controls_tab('hyw_card_tab_normal', ['label' => __('عادی', 'hooshyar-woo-elements')]);
        $this->c_color('card_background', __('پس‌زمینه کارت', 'hooshyar-woo-elements'), [$card => 'background-color:{{VALUE}};--hyw-card-bg:{{VALUE}};']);
        $this->c_color('card_text_color', __('رنگ متن کارت', 'hooshyar-woo-elements'), [$card => 'color:{{VALUE}};']);
        $this->c_color('card_border_color', __('رنگ حاشیه کارت', 'hooshyar-woo-elements'), [$card => 'border-color:{{VALUE}};']);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'hyw_card_shadow', 'label' => __('سایه کارت', 'hooshyar-woo-elements'), 'selector' => $card]);
        $this->end_controls_tab();
        $this->start_controls_tab('hyw_card_tab_hover', ['label' => 'Hover']);
        $this->c_color('card_background_hover', __('پس‌زمینه کارت', 'hooshyar-woo-elements'), [$card . ':hover' => 'background-color:{{VALUE}};']);
        $this->c_color('card_border_color_hover', __('رنگ حاشیه کارت', 'hooshyar-woo-elements'), [$card . ':hover' => 'border-color:{{VALUE}};']);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'hyw_card_shadow_hover', 'label' => __('سایه کارت', 'hooshyar-woo-elements'), 'selector' => $card . ':hover']);
        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'hyw_card_border', 'label' => __('حاشیه کارت', 'hooshyar-woo-elements'), 'selector' => $card, 'separator' => 'before']);
        $this->c_size('card_radius', __('گردی کارت‌ها', 'hooshyar-woo-elements'), [$card => 'border-radius:{{SIZE}}{{UNIT}};--hyw-radius:{{SIZE}}{{UNIT}};'], [0, 60]);
        $this->end_controls_section();
    }

    /* ------------------------------------------------------------------ */
    /* Carousel engine: controls                                           */
    /* ------------------------------------------------------------------ */

    /** config key => [control id, value type] — single source for controls → JS config. */
    protected static function carousel_fields() {
        return [
            'slides' => ['car_slides', 'float'], 'scroll' => ['car_scroll', 'int'], 'gap' => ['car_gap', 'size'], 'peek' => ['car_peek', 'size'],
            'speed' => ['car_speed', 'int'], 'effect' => ['car_effect', 'str'], 'axis' => ['car_axis', 'str'], 'height' => ['car_height', 'size'],
            'reverse' => ['car_reverse', 'bool'], 'autoplay' => ['car_autoplay', 'bool'], 'delay' => ['car_delay', 'int'],
            'pauseHover' => ['car_pause_hover', 'bool'], 'pauseInteraction' => ['car_pause_interaction', 'bool'], 'loop' => ['car_loop', 'bool'],
            'free' => ['car_free', 'bool'], 'snap' => ['car_snap', 'bool'], 'center' => ['car_center', 'bool'], 'start' => ['car_start', 'int'],
            'arrows' => ['car_arrows', 'bool'], 'arrowsPos' => ['car_arrows_pos', 'str'], 'dots' => ['car_dots', 'bool'],
            'pagType' => ['car_pag_type', 'str'], 'dotsPos' => ['car_dots_pos', 'str'],
        ];
    }

    private function car_bool($id, $label, $default) {
        $this->add_responsive_control($id, ['label' => $label, 'type' => HYW_CM::SELECT, 'default' => $default, 'options' => [
            '' => __('پیش‌فرض (ارث‌بری از دستگاه بزرگ‌تر)', 'hooshyar-woo-elements'), 'yes' => __('فعال', 'hooshyar-woo-elements'), 'no' => __('غیرفعال', 'hooshyar-woo-elements'),
        ]]);
    }

    /**
     * Carousel section. Every control is responsive and is consumed by assets/js/hyw-core.js.
     * $section_args may carry 'condition' / 'conditions' so the section only shows for slider layouts.
     */
    protected function register_carousel_controls($section_args = []) {
        $d = $this->carousel_defaults;
        $this->start_controls_section('hyw_carousel', array_merge(['label' => __('کاروسل و اسلایدر (Carousel)', 'hooshyar-woo-elements')], $section_args));

        $this->add_responsive_control('car_slides', ['label' => __('تعداد اسلاید قابل‌نمایش', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 12, 'step' => 0.25, 'default' => $d['slides'][0], 'tablet_default' => $d['slides'][1], 'mobile_default' => $d['slides'][2], 'description' => __('برای هر دستگاه جداگانه قابل تنظیم است؛ مقدار اعشاری هم پذیرفته می‌شود.', 'hooshyar-woo-elements')]);
        $this->add_responsive_control('car_scroll', ['label' => __('تعداد اسلاید در هر حرکت', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 12, 'step' => 1, 'default' => 1]);
        $this->add_responsive_control('car_gap', ['label' => __('فاصله بین اسلایدها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 0, 'max' => 80]], 'default' => ['size' => $d['gap'], 'unit' => 'px']]);
        $this->add_responsive_control('car_peek', ['label' => __('نمایش ناقص اسلاید بعدی (px)', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 0, 'max' => 240]], 'default' => ['size' => 0, 'unit' => 'px'], 'description' => __('صفر یعنی غیرفعال. مقدار بیشتر، بخش بیشتری از اسلاید بعدی را نشان می‌دهد.', 'hooshyar-woo-elements')]);
        $this->add_responsive_control('car_speed', ['label' => __('سرعت حرکت (ms)', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 100, 'max' => 5000, 'step' => 50, 'default' => $d['speed'] ?? 550]);
        $this->add_responsive_control('car_effect', ['label' => __('نوع حرکت', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => $d['effect'] ?? 'slide', 'options' => ['' => __('پیش‌فرض', 'hooshyar-woo-elements'), 'slide' => __('لغزشی (Slide)', 'hooshyar-woo-elements'), 'fade' => __('محو شدن (Fade) — یک اسلاید', 'hooshyar-woo-elements'), 'marquee' => __('پیوسته بدون توقف (Marquee)', 'hooshyar-woo-elements')]]);
        $this->add_responsive_control('car_axis', ['label' => __('جهت حرکت', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'x', 'options' => ['' => __('پیش‌فرض', 'hooshyar-woo-elements'), 'x' => __('افقی', 'hooshyar-woo-elements'), 'y' => __('عمودی', 'hooshyar-woo-elements')]]);
        $this->add_responsive_control('car_height', ['label' => __('ارتفاع قاب در حالت عمودی (px)', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 160, 'max' => 1200]], 'default' => ['size' => 520, 'unit' => 'px'], 'description' => __('فقط وقتی «جهت حرکت» عمودی است اثر دارد.', 'hooshyar-woo-elements')]);
        $this->car_bool('car_reverse', __('حرکت خودکار در جهت معکوس', 'hooshyar-woo-elements'), 'no');
        $this->car_bool('car_autoplay', __('حرکت خودکار', 'hooshyar-woo-elements'), $d['autoplay']);
        $this->add_responsive_control('car_delay', ['label' => __('مکث بین حرکت‌ها (ms)', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 500, 'max' => 20000, 'step' => 100, 'default' => 4000, 'description' => __('در حالت Marquee این مقدار نادیده گرفته می‌شود و «سرعت حرکت» تعیین‌کننده است.', 'hooshyar-woo-elements')]);
        $this->car_bool('car_pause_hover', __('توقف هنگام Hover', 'hooshyar-woo-elements'), 'yes');
        $this->car_bool('car_pause_interaction', __('توقف دائمی پس از تعامل کاربر', 'hooshyar-woo-elements'), 'no');
        $this->car_bool('car_loop', __('حلقه بی‌نهایت', 'hooshyar-woo-elements'), $d['loop']);
        $this->car_bool('car_free', __('حرکت آزاد (Free Mode)', 'hooshyar-woo-elements'), 'no');
        $this->car_bool('car_snap', __('اسنپ به اسلاید', 'hooshyar-woo-elements'), 'yes');
        $this->car_bool('car_center', __('مرکز قرار گرفتن اسلاید فعال', 'hooshyar-woo-elements'), 'no');
        $this->add_responsive_control('car_start', ['label' => __('شروع از اسلاید شماره', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 100, 'step' => 1, 'default' => 1]);

        $this->c_heading('car_arrows_heading', __('فلش‌های کنترل', 'hooshyar-woo-elements'));
        $this->car_bool('car_arrows', __('نمایش فلش‌ها', 'hooshyar-woo-elements'), $d['arrows']);
        $this->add_responsive_control('car_arrows_pos', ['label' => __('محل قرارگیری فلش‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => $d['arrowsPos'] ?? 'sides', 'options' => [
            '' => __('پیش‌فرض', 'hooshyar-woo-elements'), 'sides' => __('دو طرف اسلایدر (روی لبه)', 'hooshyar-woo-elements'), 'top' => __('بالای اسلایدر', 'hooshyar-woo-elements'), 'bottom' => __('پایین اسلایدر', 'hooshyar-woo-elements'), 'inside' => __('داخل اسلایدر', 'hooshyar-woo-elements'), 'outside' => __('خارج از اسلایدر', 'hooshyar-woo-elements'),
        ]]);
        $this->add_control('car_icon_prev', ['label' => __('آیکون فلش قبلی', 'hooshyar-woo-elements'), 'type' => HYW_CM::ICONS, 'skin' => 'inline', 'label_block' => false, 'description' => __('خالی = آیکون سبک داخلی افزونه', 'hooshyar-woo-elements')]);
        $this->add_control('car_icon_next', ['label' => __('آیکون فلش بعدی', 'hooshyar-woo-elements'), 'type' => HYW_CM::ICONS, 'skin' => 'inline', 'label_block' => false]);

        $this->c_heading('car_pag_heading', __('نشانگر اسلاید', 'hooshyar-woo-elements'));
        $this->car_bool('car_dots', __('نمایش نشانگر', 'hooshyar-woo-elements'), $d['dots']);
        $this->add_responsive_control('car_pag_type', ['label' => __('نوع نشانگر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => $d['pagType'] ?? 'bullets', 'options' => [
            '' => __('پیش‌فرض', 'hooshyar-woo-elements'), 'bullets' => __('نقطه (Dots)', 'hooshyar-woo-elements'), 'lines' => __('خط (Dash)', 'hooshyar-woo-elements'), 'progress' => 'Progress Bar', 'fraction' => 'Number Pagination',
        ]]);
        $this->add_responsive_control('car_dots_pos', ['label' => __('موقعیت نشانگر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => $d['dotsPos'] ?? 'below', 'options' => [
            '' => __('پیش‌فرض', 'hooshyar-woo-elements'), 'below' => __('زیر اسلایدر', 'hooshyar-woo-elements'), 'above' => __('بالای اسلایدر', 'hooshyar-woo-elements'), 'inside' => __('داخل اسلایدر (پایین)', 'hooshyar-woo-elements'),
        ]]);
        $this->add_responsive_control('car_dots_align', ['label' => __('تراز نشانگر', 'hooshyar-woo-elements'), 'type' => HYW_CM::CHOOSE, 'options' => [
            'flex-start' => ['title' => __('ابتدا', 'hooshyar-woo-elements'), 'icon' => 'eicon-h-align-right'], 'center' => ['title' => __('وسط', 'hooshyar-woo-elements'), 'icon' => 'eicon-h-align-center'], 'flex-end' => ['title' => __('انتها', 'hooshyar-woo-elements'), 'icon' => 'eicon-h-align-left'],
        ], 'selectors' => ['{{WRAPPER}} .hyw-carousel-pagination' => 'justify-content:{{VALUE}};']]);
        $this->end_controls_section();
    }

    /** Style tab: arrows (normal / hover / active / disabled) and pagination. */
    protected function register_carousel_style_controls($section_args = []) {
        $a = '{{WRAPPER}} .hyw-carousel-arrow';
        $root = '{{WRAPPER}} .hyw-carousel';
        $this->start_controls_section('hyw_car_arrows_style', array_merge(['label' => __('فلش‌های کاروسل', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE], $section_args));
        $this->c_size('car_arrow_size', __('اندازه دکمه', 'hooshyar-woo-elements'), [$root => '--hyw-arrow-size:{{SIZE}}{{UNIT}};'], [20, 100]);
        $this->c_size('car_arrow_icon_size', __('اندازه آیکون', 'hooshyar-woo-elements'), [$root => '--hyw-arrow-icon:{{SIZE}}{{UNIT}};'], [8, 60]);
        $this->c_size('car_arrow_x', __('فاصله از لبه‌ها', 'hooshyar-woo-elements'), [$root => '--hyw-arrow-x:{{SIZE}}{{UNIT}};'], [-100, 100]);
        $this->c_size('car_arrow_y', __('موقعیت عمودی دقیق', 'hooshyar-woo-elements'), [$root => '--hyw-arrow-y:{{SIZE}}{{UNIT}};'], [-200, 200]);
        $this->c_size('car_arrow_gap', __('فاصله دو فلش (حالت بالا/پایین)', 'hooshyar-woo-elements'), [$root => '--hyw-arrow-gap:{{SIZE}}{{UNIT}};'], [0, 60]);
        $this->start_controls_tabs('car_arrow_tabs');
        $states = ['normal' => ['', __('عادی', 'hooshyar-woo-elements')], 'hover' => [':hover:not(:disabled)', 'Hover'], 'active' => [':active:not(:disabled)', 'Active'], 'disabled' => [':disabled', 'Disabled']];
        foreach ($states as $key => $state) {
            $sel = $a . $state[0];
            $this->start_controls_tab('car_arrow_tab_' . $key, ['label' => $state[1]]);
            $this->c_color('car_arrow_color_' . $key, __('رنگ آیکون', 'hooshyar-woo-elements'), [$sel => 'color:{{VALUE}};']);
            $this->c_color('car_arrow_bg_' . $key, __('رنگ پس‌زمینه', 'hooshyar-woo-elements'), [$sel => 'background-color:{{VALUE}};']);
            $this->c_color('car_arrow_bc_' . $key, __('رنگ حاشیه', 'hooshyar-woo-elements'), [$sel => 'border-color:{{VALUE}};']);
            if ($key === 'disabled') {
                $this->add_control('car_arrow_opacity_disabled', ['label' => __('شفافیت', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 1, 'step' => 0.05]], 'selectors' => [$sel => 'opacity:{{SIZE}};']]);
            } else {
                $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'car_arrow_shadow_' . $key, 'selector' => $sel]);
            }
            if ($key === 'hover' || $key === 'active') {
                $this->add_control('car_arrow_scale_' . $key, ['label' => __('مقیاس', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 0.7, 'max' => 1.4, 'step' => 0.01]], 'selectors' => [$sel => 'transform:scale({{SIZE}});']]);
            }
            $this->end_controls_tab();
        }
        $this->end_controls_tabs();
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'car_arrow_border', 'selector' => $a, 'separator' => 'before']);
        $this->c_dims('car_arrow_radius', __('گردی گوشه‌ها', 'hooshyar-woo-elements'), $a, 'border-radius');
        $this->end_controls_section();

        $p = '{{WRAPPER}} .hyw-carousel-pagination';
        $this->start_controls_section('hyw_car_dots_style', array_merge(['label' => __('نشانگر اسلاید', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE], $section_args));
        $this->c_size('car_dot_size', __('اندازه', 'hooshyar-woo-elements'), [$root => '--hyw-dot-size:{{SIZE}}{{UNIT}};'], [3, 30]);
        $this->c_size('car_dot_active_w', __('عرض نشانگر فعال', 'hooshyar-woo-elements'), [$root => '--hyw-dot-active:{{SIZE}}{{UNIT}};'], [3, 80]);
        $this->c_size('car_dot_gap', __('فاصله بین نشانگرها', 'hooshyar-woo-elements'), [$root => '--hyw-dot-gap:{{SIZE}}{{UNIT}};'], [0, 40]);
        $this->c_size('car_dot_space', __('فاصله از اسلایدر', 'hooshyar-woo-elements'), [$root => '--hyw-dot-space:{{SIZE}}{{UNIT}};'], [0, 80]);
        $this->c_color('car_dot_color', __('رنگ غیرفعال', 'hooshyar-woo-elements'), [$root => '--hyw-dot-color:{{VALUE}};']);
        $this->c_color('car_dot_color_active', __('رنگ فعال', 'hooshyar-woo-elements'), [$root => '--hyw-dot-color-active:{{VALUE}};']);
        $this->c_size('car_progress_h', __('ضخامت Progress Bar', 'hooshyar-woo-elements'), [$root => '--hyw-progress-h:{{SIZE}}{{UNIT}};'], [1, 20]);
        $this->c_size('car_progress_w', __('عرض Progress Bar', 'hooshyar-woo-elements'), [$root => '--hyw-progress-w:{{SIZE}}{{UNIT}};'], [40, 1200], ['px', '%']);
        $this->c_typo('car_fraction_typo', $p . ' .hyw-carousel-fraction', __('تایپوگرافی Number Pagination', 'hooshyar-woo-elements'));
        $this->end_controls_section();
    }

    /* ------------------------------------------------------------------ */
    /* Carousel engine: output                                             */
    /* ------------------------------------------------------------------ */

    private static function car_value($raw, $type) {
        if ($raw === null || $raw === '') return null;
        switch ($type) {
            case 'bool': return $raw === 'yes' ? true : ($raw === 'no' ? false : null);
            case 'int': return is_numeric($raw) ? (int) $raw : null;
            case 'float': return is_numeric($raw) ? (float) $raw : null;
            case 'size': return (is_array($raw) && isset($raw['size']) && $raw['size'] !== '' && is_numeric($raw['size'])) ? (float) $raw['size'] : null;
            default: return sanitize_key((string) $raw);
        }
    }

    /**
     * Build the JSON config for the JS engine: desktop base + per-breakpoint overrides.
     * $force values win on every device (e.g. a "slider" layout always shows one slide).
     */
    protected function carousel_config($s, $force = []) {
        $d = $this->carousel_defaults;
        $base = [
            'slides' => (float) $d['slides'][0], 'scroll' => 1, 'gap' => (float) $d['gap'], 'peek' => 0, 'speed' => (int) ($d['speed'] ?? 550), 'effect' => $d['effect'] ?? 'slide', 'axis' => 'x', 'height' => 520,
            'reverse' => false, 'autoplay' => $d['autoplay'] === 'yes', 'delay' => 4000, 'pauseHover' => true, 'pauseInteraction' => false, 'loop' => $d['loop'] === 'yes',
            'free' => false, 'snap' => true, 'center' => false, 'start' => 1, 'arrows' => $d['arrows'] === 'yes', 'arrowsPos' => $d['arrowsPos'] ?? 'sides', 'dots' => $d['dots'] === 'yes', 'pagType' => $d['pagType'] ?? 'bullets', 'dotsPos' => $d['dotsPos'] ?? 'below',
        ];
        $fields = self::carousel_fields();
        foreach ($fields as $key => $field) {
            $value = self::car_value($s[$field[0]] ?? null, $field[1]);
            if ($value !== null) $base[$key] = $value;
        }
        $fallback = ['tablet' => ['slides' => (float) $d['slides'][1]], 'mobile' => ['slides' => (float) $d['slides'][2]]];
        $breakpoints = [];
        foreach (HYW_Helpers::breakpoints() as $name => $bp) {
            $over = [];
            foreach ($fields as $key => $field) {
                if (array_key_exists($key, $force)) continue;
                $value = self::car_value($s[$field[0] . '_' . $name] ?? null, $field[1]);
                if ($value === null && isset($fallback[$name][$key])) $value = $fallback[$name][$key];
                if ($value !== null) $over[$key] = $value;
            }
            if ($over) $breakpoints[] = ['w' => $bp['value'], 'd' => $bp['direction'], 'o' => $over];
        }
        foreach ($force as $key => $value) $base[$key] = $value;
        return ['base' => $base, 'bp' => $breakpoints];
    }

    protected function carousel_open($s, $force = [], $class = '', $track_attrs = '') {
        $config = $this->carousel_config($s, $force);
        $prev = HYW_Helpers::icon_html($s['car_icon_prev'] ?? null, HYW_Helpers::chevron_svg());
        $next = HYW_Helpers::icon_html($s['car_icon_next'] ?? null, HYW_Helpers::chevron_svg());
        $custom_prev = strpos($prev, 'hyw-chevron') === false ? ' has-custom-icon' : '';
        $custom_next = strpos($next, 'hyw-chevron') === false ? ' has-custom-icon' : '';
        echo '<div class="hyw-carousel ' . esc_attr($class) . '" data-hyw-carousel="' . esc_attr(wp_json_encode($config)) . '" role="region" aria-roledescription="carousel" aria-label="' . esc_attr__('اسلایدر', 'hooshyar-woo-elements') . '">';
        echo '<div class="hyw-carousel-stage">';
        echo '<div class="hyw-carousel-nav">';
        echo '<button type="button" class="hyw-carousel-arrow hyw-carousel-prev' . $custom_prev . '" aria-label="' . esc_attr__('اسلاید قبلی', 'hooshyar-woo-elements') . '">' . $prev . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup built by Elementor / static SVG.
        echo '<button type="button" class="hyw-carousel-arrow hyw-carousel-next' . $custom_next . '" aria-label="' . esc_attr__('اسلاید بعدی', 'hooshyar-woo-elements') . '">' . $next . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div>';
        echo '<div class="hyw-carousel-viewport"><div class="hyw-carousel-track"' . $track_attrs . '>';
    }

    protected function carousel_close() {
        echo '</div></div></div>';
        echo '<div class="hyw-carousel-pagination"></div>';
        echo '</div>';
    }

    /* ------------------------------------------------------------------ */
    /* Collection layouts shared by product + story widgets                */
    /* ------------------------------------------------------------------ */

    public static function get_layout_options() {
        return [
            'grid' => __('Grid — شبکه منظم', 'hooshyar-woo-elements'),
            'masonry' => __('Masonry Grid — شبکه آجری', 'hooshyar-woo-elements'),
            'asymmetric' => __('Asymmetric Grid — شبکه نامتقارن', 'hooshyar-woo-elements'),
            'carousel' => __('Carousel — کاروسل', 'hooshyar-woo-elements'),
            'slider' => __('Slider — اسلایدر تک‌آیتمی بزرگ', 'hooshyar-woo-elements'),
            'horizontal_scroll' => __('Horizontal Scroll — پیمایش افقی', 'hooshyar-woo-elements'),
            '3d_cards' => __('3D Cards — کارت‌های سه‌بعدی', 'hooshyar-woo-elements'),
            'featured' => __('Featured Layout — یک شاخص + فهرست', 'hooshyar-woo-elements'),
            'editorial' => __('Editorial Layout — مجله‌ای', 'hooshyar-woo-elements'),
            'compact_list' => __('Compact List — فهرست فشرده', 'hooshyar-woo-elements'),
        ];
    }

    public static function get_skin_options() {
        return [
            'modern' => 'Modern', 'minimal' => 'Minimal', 'luxury' => 'Luxury', 'glass' => 'Glassmorphism', 'neumorphism' => 'Neumorphism',
            'floating' => '3D Floating', 'soft' => 'Soft Shadow', 'gradient' => 'Gradient', 'dark' => 'Dark Premium', 'editorial' => 'Editorial',
            'rounded' => 'Rounded Modern', 'borderless' => 'Borderless', 'clean' => 'Clean Commerce',
        ];
    }

    /** True when the layout is driven by the carousel engine. */
    protected function uses_carousel($s) {
        $layout = $s['layout'] ?? 'grid';
        if (in_array($layout, ['carousel', 'slider'], true)) return true;
        return in_array($layout, ['grid', '3d_cards'], true) && ($s['carousel_enable'] ?? '') === 'yes';
    }

    /** Elementor "conditions" matching uses_carousel(), for showing carousel sections. */
    protected function carousel_conditions() {
        return ['conditions' => ['relation' => 'or', 'terms' => [
            ['name' => 'layout', 'operator' => 'in', 'value' => ['carousel', 'slider']],
            ['relation' => 'and', 'terms' => [
                ['name' => 'layout', 'operator' => 'in', 'value' => ['grid', '3d_cards']],
                ['name' => 'carousel_enable', 'operator' => '===', 'value' => 'yes'],
            ]],
        ]]];
    }

    /**
     * Render $count items in the container that belongs to $layout.
     * $item($index) must echo exactly one item. $items_attr marks the element
     * new items are appended to (load more).
     */
    protected function render_collection($s, $count, callable $item, $items_attr = ' data-products-grid') {
        $layout = $s['layout'] ?? 'grid';
        if ($this->uses_carousel($s)) {
            $force = $layout === 'slider' ? ['slides' => 1.0, 'scroll' => 1, 'peek' => 0.0, 'center' => false] : [];
            $this->carousel_open($s, $force, 'hyw-carousel-' . sanitize_html_class($layout) . ($layout === '3d_cards' ? ' hyw-grid-3d' : ''), $items_attr);
            for ($i = 0; $i < $count; $i++) $item($i);
            $this->carousel_close();
            return;
        }
        switch ($layout) {
            case 'horizontal_scroll':
                echo '<div class="hyw-hscroll" data-hyw-hscroll>';
                echo '<div class="hyw-hscroll-track" tabindex="0" role="group" aria-label="' . esc_attr__('فهرست پیمایشی', 'hooshyar-woo-elements') . '"' . $items_attr . '>';
                for ($i = 0; $i < $count; $i++) $item($i);
                echo '</div>';
                echo '<div class="hyw-hscroll-foot"><div class="hyw-hscroll-bar" aria-hidden="true"><span></span></div>';
                echo '<div class="hyw-hscroll-nav"><button type="button" class="hyw-hscroll-prev" aria-label="' . esc_attr__('قبلی', 'hooshyar-woo-elements') . '">' . HYW_Helpers::chevron_svg() . '</button><button type="button" class="hyw-hscroll-next" aria-label="' . esc_attr__('بعدی', 'hooshyar-woo-elements') . '">' . HYW_Helpers::chevron_svg() . '</button></div></div>';
                echo '</div>';
                break;
            case 'featured':
                echo '<div class="hyw-featured">';
                echo '<div class="hyw-featured-main">';
                if ($count > 0) $item(0);
                echo '</div><div class="hyw-featured-side"' . $items_attr . '>';
                for ($i = 1; $i < $count; $i++) $item($i);
                echo '</div></div>';
                break;
            default:
                $classes = ['grid' => 'hyw-grid', 'masonry' => 'hyw-masonry', 'asymmetric' => 'hyw-asym', '3d_cards' => 'hyw-grid hyw-grid-3d', 'editorial' => 'hyw-editorial', 'compact_list' => 'hyw-list'];
                echo '<div class="' . esc_attr($classes[$layout] ?? 'hyw-grid') . '"' . $items_attr . '>';
                for ($i = 0; $i < $count; $i++) $item($i);
                echo '</div>';
        }
    }

    /** Backwards compatible entry point used by 1.x code and the AJAX loader. */
    public function product_card($product, $settings, $template = 'stack') {
        HYW_Product_Card::render($product, (array) $settings, $template);
    }
}
