<?php
if (!defined('ABSPATH')) exit;

use Elementor\Controls_Manager as HYW_CM;

/** Marketing widgets kept from 1.x: category filter, promo banner and content slider. */
class HYW_Category_Filter_Widget extends HYW_Widget_Base {
    public function get_name() { return 'hyw-category-filter'; }
    public function get_title() { return __('فیلتر و میانبر دسته‌بندی (هوشیار)', 'hooshyar-woo-elements'); }
    public function get_icon() { return 'eicon-filter'; }

    protected function register_controls() {
        $this->start_controls_section('content', ['label' => __('محتوا', 'hooshyar-woo-elements')]);
        $this->add_heading_controls();
        $this->add_control('category_ids', ['label' => __('دسته‌بندی‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::term_options('product_cat'), 'label_block' => true]);
        $this->add_control('display_mode', ['label' => __('نوع نمایش', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['chips' => __('فیلتر کپسولی', 'hooshyar-woo-elements'), 'cards' => __('کارت تصویری', 'hooshyar-woo-elements'), 'dropdown' => __('فهرست کشویی', 'hooshyar-woo-elements')], 'default' => 'chips']);
        $this->c_switch('show_count', __('نمایش تعداد محصولات', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('all_label', ['label' => __('عنوان گزینه همه دسته‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('همه محصولات', 'hooshyar-woo-elements')]);
        $this->end_controls_section();

        $this->start_controls_section('style', ['label' => __('استایل', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE]);
        $this->c_color('chip_bg', __('پس‌زمینه آیتم', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-cat-filter a,{{WRAPPER}} .hyw-cat-filter select' => 'background:{{VALUE}};']);
        $this->c_color('chip_color', __('رنگ متن', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-cat-filter a,{{WRAPPER}} .hyw-cat-filter select' => 'color:{{VALUE}};']);
        $this->add_responsive_control('filter_gap', ['label' => __('فاصله آیتم‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 40]], 'selectors' => ['{{WRAPPER}} .hyw-cat-filter' => 'gap:{{SIZE}}px;']]);
        $this->end_controls_section();
        $this->register_common_style_controls(false);
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        $args = ['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'menu_order', 'order' => 'ASC'];
        $include = HYW_Helpers::ids($s['category_ids'] ?? []);
        if ($include) $args['include'] = $include;
        $terms = get_terms($args);
        if (is_wp_error($terms)) $terms = [];
        $all = ($s['all_label'] ?? '') !== '' ? $s['all_label'] : __('همه محصولات', 'hooshyar-woo-elements');
        $show_count = $this->on($s, 'show_count');
        echo '<div' . $this->wrapper_attrs($s, ['hyw-category-filter-widget']) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        $this->render_heading($s, __('دسته‌بندی محصولات', 'hooshyar-woo-elements'));
        $mode = $s['display_mode'] ?? 'chips';
        if ($mode === 'dropdown') {
            echo '<div class="hyw-cat-filter hyw-cat-dropdown"><select class="hyw-cat-select" aria-label="' . esc_attr__('انتخاب دسته‌بندی', 'hooshyar-woo-elements') . '"><option value="">' . esc_html($all) . '</option>';
            foreach ($terms as $t) {
                $link = get_term_link($t);
                if (is_wp_error($link)) continue;
                echo '<option value="' . esc_url($link) . '">' . esc_html($t->name) . ($show_count ? ' (' . esc_html(number_format_i18n((int) $t->count)) . ')' : '') . '</option>';
            }
            echo '</select></div>';
        } else {
            echo '<nav class="hyw-cat-filter ' . ($mode === 'cards' ? 'hyw-cat-cards' : 'hyw-cat-chips') . '" aria-label="' . esc_attr__('فیلتر دسته‌بندی محصولات', 'hooshyar-woo-elements') . '">';
            echo '<a class="hyw-cat-all" href="' . esc_url(wc_get_page_permalink('shop')) . '">' . esc_html($all) . '</a>';
            foreach ($terms as $t) {
                $link = get_term_link($t);
                if (is_wp_error($link)) continue;
                $img = wp_get_attachment_image_url((int) get_term_meta($t->term_id, 'thumbnail_id', true), 'medium');
                echo '<a href="' . esc_url($link) . '">';
                if ($mode === 'cards' && $img) echo '<img loading="lazy" decoding="async" src="' . esc_url($img) . '" alt="' . esc_attr($t->name) . '">';
                echo '<span>' . esc_html($t->name) . '</span>';
                if ($show_count) echo '<small>' . esc_html(number_format_i18n((int) $t->count)) . '</small>';
                echo '</a>';
            }
            echo '</nav>';
        }
        echo '</div>';
    }
}

class HYW_Banner_Widget extends HYW_Widget_Base {
    public function get_name() { return 'hyw-promo-banner'; }
    public function get_title() { return __('بنر تبلیغاتی خلاق (هوشیار)', 'hooshyar-woo-elements'); }
    public function get_icon() { return 'eicon-call-to-action'; }

    protected function register_controls() {
        $this->start_controls_section('content', ['label' => __('محتوا', 'hooshyar-woo-elements')]);
        $this->add_control('tag', ['label' => __('برچسب', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('پیشنهاد ویژه', 'hooshyar-woo-elements')]);
        $this->add_control('title', ['label' => __('عنوان', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('فرصت خرید هوشمندانه', 'hooshyar-woo-elements'), 'label_block' => true]);
        $this->add_control('desc', ['label' => __('توضیحات', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXTAREA, 'default' => __('محصولات منتخب با شرایط ویژه، فقط برای مدت محدود.', 'hooshyar-woo-elements')]);
        $this->add_control('image', ['label' => __('تصویر بنر', 'hooshyar-woo-elements'), 'type' => HYW_CM::MEDIA]);
        $this->add_control('style_type', ['label' => __('استایل بنر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['split' => __('تصویر و متن', 'hooshyar-woo-elements'), 'gradient' => __('گرادیانت تایپوگرافیک', 'hooshyar-woo-elements'), 'compact' => __('بنر افقی فشرده', 'hooshyar-woo-elements')], 'default' => 'split']);
        $this->add_control('button_text', ['label' => __('متن دکمه', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('همین حالا ببینید', 'hooshyar-woo-elements')]);
        $this->add_control('button_url', ['label' => __('لینک', 'hooshyar-woo-elements'), 'type' => HYW_CM::URL]);
        $this->end_controls_section();

        $this->start_controls_section('style', ['label' => __('استایل', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE]);
        $this->c_color('bg', __('پس‌زمینه', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-banner' => 'background-color:{{VALUE}};']);
        $this->c_color('color', __('رنگ متن', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-banner' => 'color:{{VALUE}};']);
        $this->add_control('radius', ['label' => __('گردی گوشه', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 50]], 'selectors' => ['{{WRAPPER}} .hyw-banner' => 'border-radius:{{SIZE}}px;']]);
        $this->c_typo('banner_title_typo', '{{WRAPPER}} .hyw-banner-title', __('تایپوگرافی عنوان', 'hooshyar-woo-elements'));
        $this->end_controls_section();
        $this->register_common_style_controls(false, false);
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        $type = in_array(($s['style_type'] ?? 'split'), ['split', 'gradient', 'compact'], true) ? $s['style_type'] : 'split';
        $img = $s['image']['url'] ?? '';
        echo '<section' . $this->wrapper_attrs($s, ['hyw-banner', 'hyw-banner-' . $type]) . '><div class="hyw-banner-copy">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if (!empty($s['tag'])) echo '<span class="hyw-banner-tag">' . esc_html($s['tag']) . '</span>';
        if (!empty($s['title'])) echo '<h3 class="hyw-banner-title">' . esc_html($s['title']) . '</h3>';
        if (!empty($s['desc'])) echo '<p class="hyw-banner-desc">' . esc_html($s['desc']) . '</p>';
        if (!empty($s['button_text'])) echo '<a class="hyw-banner-btn"' . HYW_Helpers::link_attrs($s['button_url'] ?? '', '#') . '>' . esc_html($s['button_text']) . ' <span class="hyw-banner-arrow" aria-hidden="true">' . HYW_Helpers::chevron_svg() . '</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo '</div>';
        if ($img) echo '<div class="hyw-banner-media"><img loading="lazy" decoding="async" src="' . esc_url($img) . '" alt="' . esc_attr($s['title'] ?? '') . '"></div>';
        echo '</section>';
    }
}

/** Content slider — now driven by the shared carousel engine (one slide per view). */
class HYW_Content_Slider_Widget extends HYW_Widget_Base {
    protected $carousel_defaults = ['slides' => [1, 1, 1], 'gap' => 0, 'autoplay' => 'yes', 'loop' => 'yes', 'dots' => 'yes', 'arrows' => 'yes', 'arrowsPos' => 'inside', 'dotsPos' => 'inside', 'pagType' => 'lines', 'speed' => 700];

    public function get_name() { return 'hyw-content-slider'; }
    public function get_title() { return __('اسلایدر محتوایی حرفه‌ای (هوشیار)', 'hooshyar-woo-elements'); }
    public function get_icon() { return 'eicon-slides'; }

    protected function register_controls() {
        // The section id must differ from the repeater id below: Elementor stores sections and controls in one registry.
        $this->start_controls_section('section_slides', ['label' => __('اسلایدها', 'hooshyar-woo-elements')]);
        $rep = new \Elementor\Repeater();
        $rep->add_control('title', ['label' => __('عنوان', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('عنوان اسلاید', 'hooshyar-woo-elements'), 'label_block' => true]);
        $rep->add_control('text', ['label' => __('توضیحات', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXTAREA]);
        $rep->add_control('image', ['label' => __('تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::MEDIA]);
        $rep->add_control('button', ['label' => __('متن دکمه', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('مشاهده', 'hooshyar-woo-elements')]);
        $rep->add_control('url', ['label' => __('لینک', 'hooshyar-woo-elements'), 'type' => HYW_CM::URL]);
        $this->add_control('slides', ['label' => __('مجموعه اسلایدها', 'hooshyar-woo-elements'), 'type' => HYW_CM::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ title }}}', 'default' => [
            ['title' => __('کالکشن جدید رسید', 'hooshyar-woo-elements'), 'text' => __('جدیدترین محصولات فصل را با ارسال سریع تجربه کنید.', 'hooshyar-woo-elements'), 'button' => __('مشاهده محصولات', 'hooshyar-woo-elements')],
            ['title' => __('تخفیف‌های ویژه این هفته', 'hooshyar-woo-elements'), 'text' => __('فرصت محدود برای خرید محصولات منتخب با قیمت استثنایی.', 'hooshyar-woo-elements'), 'button' => __('خرید با تخفیف', 'hooshyar-woo-elements')],
        ]]);
        $this->c_switch('autoplay', __('حرکت خودکار (کلید اصلی)', 'hooshyar-woo-elements'), 'yes', ['description' => __('اگر خاموش باشد اسلایدر هرگز خودکار حرکت نمی‌کند؛ تنظیم جداگانه دستگاه‌ها در بخش «کاروسل» است.', 'hooshyar-woo-elements')]);
        $this->end_controls_section();
        $this->register_carousel_controls();

        $this->start_controls_section('style', ['label' => __('استایل', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE]);
        $this->add_control('slide_radius', ['label' => __('گردی قاب', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 50]], 'selectors' => ['{{WRAPPER}} .hyw-slider .hyw-carousel-viewport' => 'border-radius:{{SIZE}}px;']]);
        $this->add_responsive_control('slide_height', ['label' => __('ارتفاع اسلاید', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px', 'vh'], 'range' => ['px' => ['min' => 220, 'max' => 800], 'vh' => ['min' => 25, 'max' => 90]], 'selectors' => ['{{WRAPPER}} .hyw-slide' => 'min-height:{{SIZE}}{{UNIT}};']]);
        $this->c_color('slide_overlay', __('رنگ لایه روی تصویر', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-slide:before' => 'background:{{VALUE}};']);
        $this->c_color('slide_text', __('رنگ متن', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-slide' => 'color:{{VALUE}};']);
        $this->c_typo('slide_title_typo', '{{WRAPPER}} .hyw-slide-title', __('تایپوگرافی عنوان', 'hooshyar-woo-elements'));
        $this->end_controls_section();
        $this->register_common_style_controls(false, false);
        $this->register_carousel_style_controls();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        $slides = $s['slides'] ?? [];
        if (!$slides) {
            if (HYW_Helpers::is_edit_context()) echo '<div class="hyw-widget hyw-empty">' . esc_html__('برای نمایش اسلایدر، حداقل یک اسلاید اضافه کنید.', 'hooshyar-woo-elements') . '</div>';
            return;
        }
        $force = ['slides' => 1.0, 'scroll' => 1, 'peek' => 0.0, 'center' => false];
        if (!$this->on($s, 'autoplay')) $force['autoplay'] = false;
        echo '<div' . $this->wrapper_attrs($s, ['hyw-slider-widget']) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        $this->carousel_open($s, $force, 'hyw-slider');
        foreach ($slides as $slide) {
            $img = $slide['image']['url'] ?? '';
            echo '<article class="hyw-slide"' . ($img ? ' style="background-image:url(' . esc_url($img) . ')"' : '') . '><div class="hyw-slide-copy">';
            if (!empty($slide['title'])) echo '<h3 class="hyw-slide-title">' . esc_html($slide['title']) . '</h3>';
            if (!empty($slide['text'])) echo '<p class="hyw-slide-text">' . esc_html($slide['text']) . '</p>';
            if (!empty($slide['button'])) echo '<a class="hyw-slide-btn"' . HYW_Helpers::link_attrs($slide['url'] ?? '', '#') . '>' . esc_html($slide['button']) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo '</div></article>';
        }
        $this->carousel_close();
        echo '</div>';
    }
}
