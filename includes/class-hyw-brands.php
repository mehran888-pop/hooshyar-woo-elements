<?php
if (!defined('ABSPATH')) exit;

use Elementor\Controls_Manager as HYW_CM;

/**
 * HYW Brands — store brand logos in seven display modes.
 * The brand source is never assumed: existing brand taxonomies are detected at
 * runtime; otherwise any taxonomy can be picked, or brands are entered manually.
 */
class HYW_Brands_Widget extends HYW_Widget_Base {
    protected $carousel_defaults = ['slides' => [6, 4, 3], 'gap' => 20, 'autoplay' => 'yes', 'loop' => 'yes', 'dots' => 'no', 'arrows' => 'yes'];
    private $s = [];

    public function get_name() { return 'hyw-brands'; }
    public function get_title() { return __('HYW Brands — برندها (هوشیار)', 'hooshyar-woo-elements'); }
    public function get_icon() { return 'eicon-logo'; }
    public function get_style_depends() { return ['hyw-elements', 'hyw-brands']; }
    public function get_script_depends() { return ['hyw-core']; }
    public function get_keywords() { return ['hooshyar', 'hyw', 'brand', 'logo', 'برند', 'لوگو']; }

    public static function modes() {
        return [
            'grid' => __('Brand Grid — شبکه برندها', 'hooshyar-woo-elements'),
            'carousel' => __('Brand Carousel — کاروسل برندها', 'hooshyar-woo-elements'),
            'slider' => __('Brand Slider — اسلایدر معرفی برند', 'hooshyar-woo-elements'),
            'marquee' => __('Infinite Logo Slider — نوار بی‌نهایت لوگو', 'hooshyar-woo-elements'),
            'list' => __('Minimal Brand List — فهرست مینیمال', 'hooshyar-woo-elements'),
            'cards' => __('Featured Brand Cards — کارت برند شاخص', 'hooshyar-woo-elements'),
            'grayscale' => __('Grayscale Logo Carousel — کاروسل خاکستری با تمرکز', 'hooshyar-woo-elements'),
        ];
    }

    protected function uses_carousel($s) { return in_array(($s['mode'] ?? 'grid'), ['carousel', 'slider', 'grayscale'], true); }

    protected function carousel_conditions() { return ['condition' => ['mode' => ['carousel', 'slider', 'grayscale']]]; }

    /** Taxonomies offered in the panel: detected brand taxonomies first, then the other product taxonomies. */
    private function taxonomy_choices() {
        $choices = HYW_Helpers::detect_brand_taxonomies();
        foreach (HYW_Helpers::product_taxonomies() as $taxonomy => $label) {
            if (!isset($choices[$taxonomy])) $choices[$taxonomy] = $label . ' (' . $taxonomy . ')';
        }
        return array_slice($choices, 0, 24, true);
    }

    /**
     * Control id of the term picker of one taxonomy. Taxonomy names are not always ASCII — WooCommerce
     * attributes with Persian names are registered as e.g. `pa_رنگ` — and replacing every other byte
     * with "_" gave several taxonomies the same id, so Elementor refused all pickers but the first.
     * Plain names keep the id they had in 2.0.0; anything else gets a hash of the full name.
     */
    private static function terms_control_id($taxonomy) {
        $taxonomy = (string) $taxonomy;
        if (preg_match('/^[a-z0-9_-]+$/', $taxonomy)) return 'terms__' . str_replace('-', '_', $taxonomy);
        return 'terms__t_' . substr(md5($taxonomy), 0, 12);
    }

    protected function register_controls() {
        $detected = HYW_Helpers::detect_brand_taxonomies();
        $choices = $this->taxonomy_choices();
        $auto = $detected ? (string) key($detected) : '';

        $this->start_controls_section('content', ['label' => __('محتوا (Content)', 'hooshyar-woo-elements')]);
        $this->add_heading_controls();
        $this->end_controls_section();

        /* ---------------- Source ---------------- */
        $this->start_controls_section('source_section', ['label' => __('منبع برندها (Query)', 'hooshyar-woo-elements')]);
        $this->add_control('source', ['label' => __('منبع برند', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'auto', 'options' => [
            'auto' => __('تشخیص خودکار سیستم برند سایت', 'hooshyar-woo-elements'), 'taxonomy' => __('انتخاب تاکسونومی', 'hooshyar-woo-elements'), 'custom' => __('فهرست سفارشی (دستی)', 'hooshyar-woo-elements'),
        ]]);
        if (HYW_Helpers::is_edit_context() || is_admin()) {
            $note = $detected
                ? sprintf(esc_html__('سیستم برند شناسایی‌شده در این سایت: %s', 'hooshyar-woo-elements'), '<strong>' . esc_html(implode('، ', $detected)) . '</strong>')
                : esc_html__('هیچ تاکسونومی برند استانداردی در این سایت پیدا نشد. «انتخاب تاکسونومی» یا «فهرست سفارشی» را انتخاب کنید.', 'hooshyar-woo-elements');
            $this->add_control('source_note', ['type' => HYW_CM::RAW_HTML, 'raw' => $note, 'content_classes' => $detected ? 'elementor-panel-alert elementor-panel-alert-info' : 'elementor-panel-alert elementor-panel-alert-warning', 'condition' => ['source' => 'auto']]);
        }
        $this->add_control('taxonomy', ['label' => __('تاکسونومی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => $choices, 'default' => $auto !== '' ? $auto : (string) key($choices), 'condition' => ['source' => 'taxonomy']]);
        foreach (array_keys($choices) as $taxonomy) {
            $conditions = ['relation' => 'or', 'terms' => [['relation' => 'and', 'terms' => [['name' => 'source', 'operator' => '===', 'value' => 'taxonomy'], ['name' => 'taxonomy', 'operator' => '===', 'value' => $taxonomy]]]]];
            if ($taxonomy === $auto) $conditions['terms'][] = ['name' => 'source', 'operator' => '===', 'value' => 'auto'];
            $this->add_control(self::terms_control_id($taxonomy), ['label' => __('انتخاب برندها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'label_block' => true, 'options' => HYW_Helpers::term_options($taxonomy), 'conditions' => $conditions, 'description' => __('خالی = همه برندها', 'hooshyar-woo-elements')]);
        }
        $this->add_control('term_ids_text', ['label' => __('شناسه یا نامک برندها (با کاما)', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'label_block' => true, 'placeholder' => 'apple, samsung, 42', 'condition' => ['source!' => 'custom'], 'description' => __('جایگزین فهرست بالا برای تاکسونومی‌های پرشمار.', 'hooshyar-woo-elements')]);
        $this->add_control('brands_count', ['label' => __('تعداد برند', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 100, 'default' => 12, 'condition' => ['source!' => 'custom']]);
        $this->c_switch('hide_empty', __('عدم نمایش برندهای بدون محصول', 'hooshyar-woo-elements'), '', ['condition' => ['source!' => 'custom']]);
        $this->c_switch('only_with_logo', __('فقط برندهای دارای لوگو', 'hooshyar-woo-elements'), '', ['condition' => ['source!' => 'custom']]);
        $this->add_control('orderby', ['label' => __('مرتب‌سازی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'name', 'options' => ['name' => __('نام', 'hooshyar-woo-elements'), 'count' => __('تعداد محصول', 'hooshyar-woo-elements'), 'include' => __('همان ترتیب انتخاب', 'hooshyar-woo-elements'), 'id' => __('جدیدترین', 'hooshyar-woo-elements')], 'condition' => ['source!' => 'custom']]);
        $this->add_control('order', ['label' => __('جهت مرتب‌سازی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'ASC', 'options' => ['ASC' => __('صعودی', 'hooshyar-woo-elements'), 'DESC' => __('نزولی', 'hooshyar-woo-elements')], 'condition' => ['source!' => 'custom']]);
        $this->add_control('logo_meta_key', ['label' => __('کلید متای لوگو (اختیاری)', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'placeholder' => 'thumbnail_id', 'condition' => ['source!' => 'custom'], 'description' => __('کلیدهای رایج افزونه‌های برند خودکار بررسی می‌شوند؛ فقط اگر افزونه شما کلید متفاوتی دارد وارد کنید.', 'hooshyar-woo-elements')]);
        $this->add_control('link_to', ['label' => __('لینک برند', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'archive', 'options' => ['archive' => __('صفحه محصولات برند', 'hooshyar-woo-elements'), 'none' => __('بدون لینک (مگر لینک اختصاصی)', 'hooshyar-woo-elements')], 'condition' => ['source!' => 'custom']]);

        $over = new \Elementor\Repeater();
        $over->add_control('key', ['label' => __('نامک یا شناسه برند', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'label_block' => true]);
        $over->add_control('logo', ['label' => __('لوگوی اختصاصی', 'hooshyar-woo-elements'), 'type' => HYW_CM::MEDIA]);
        $over->add_control('link', ['label' => __('لینک اختصاصی', 'hooshyar-woo-elements'), 'type' => HYW_CM::URL]);
        $this->add_control('overrides', ['label' => __('لوگو / لینک اختصاصی برای برندها', 'hooshyar-woo-elements'), 'type' => HYW_CM::REPEATER, 'fields' => $over->get_controls(), 'default' => [], 'title_field' => '{{{ key }}}', 'condition' => ['source!' => 'custom'], 'prevent_empty' => false]);

        $rep = new \Elementor\Repeater();
        $rep->add_control('name', ['label' => __('نام برند', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('برند', 'hooshyar-woo-elements'), 'label_block' => true]);
        $rep->add_control('logo', ['label' => __('لوگو', 'hooshyar-woo-elements'), 'type' => HYW_CM::MEDIA, 'default' => ['url' => \Elementor\Utils::get_placeholder_image_src()]]);
        $rep->add_control('link', ['label' => __('لینک اختصاصی', 'hooshyar-woo-elements'), 'type' => HYW_CM::URL]);
        $rep->add_control('description', ['label' => __('توضیح کوتاه', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXTAREA, 'rows' => 2]);
        $this->add_control('custom_brands', ['label' => __('برندها', 'hooshyar-woo-elements'), 'type' => HYW_CM::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ name }}}', 'condition' => ['source' => 'custom'], 'default' => [
            ['name' => __('برند یک', 'hooshyar-woo-elements')], ['name' => __('برند دو', 'hooshyar-woo-elements')], ['name' => __('برند سه', 'hooshyar-woo-elements')], ['name' => __('برند چهار', 'hooshyar-woo-elements')],
        ]]);
        $this->end_controls_section();

        /* ---------------- Layout ---------------- */
        $this->start_controls_section('layout_section', ['label' => __('چیدمان (Layout)', 'hooshyar-woo-elements')]);
        $this->add_control('mode', ['label' => __('حالت نمایش', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => self::modes(), 'default' => 'grid']);
        $this->add_responsive_control('columns', ['label' => __('تعداد ستون', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '8' => '8'], 'default' => '6', 'tablet_default' => '4', 'mobile_default' => '2',
            'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-cols:{{VALUE}};'], 'condition' => ['mode' => ['grid', 'list', 'cards']]]);
        $this->add_control('logo_ratio', ['label' => __('نسبت قاب لوگو', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => ['' => __('پیش‌فرض (3:2)', 'hooshyar-woo-elements'), '1/1' => '1:1', '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9', '2/1' => '2:1', 'auto' => __('آزاد (بر اساس ارتفاع لوگو)', 'hooshyar-woo-elements')], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-logo-ratio:{{VALUE}};']]);
        $this->c_size('logo_height', __('حداکثر ارتفاع لوگو', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-widget' => '--hyw-logo-h:{{SIZE}}{{UNIT}};'], [16, 240]);
        $this->c_size('logo_width', __('حداکثر عرض لوگو', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-widget' => '--hyw-logo-w:{{SIZE}}{{UNIT}};'], [10, 100], ['%', 'px']);
        $this->c_size('brands_gap', __('فاصله بین برندها', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-widget' => '--hyw-gap:{{SIZE}}{{UNIT}};'], [0, 80], ['px'], ['condition' => ['mode' => ['grid', 'list', 'cards']]]);
        $this->add_control('logo_size', ['label' => __('اندازه فایل لوگو', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'medium', 'options' => ['thumbnail' => 'Thumbnail', 'medium' => 'Medium', 'medium_large' => 'Medium Large', 'large' => 'Large', 'full' => 'Full']]);
        $this->c_heading('mq_heading', __('نوار بی‌نهایت لوگو', 'hooshyar-woo-elements'));
        $this->add_responsive_control('mq_items', ['label' => __('تعداد لوگو در قاب', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 14, 'step' => 0.5, 'default' => 6, 'tablet_default' => 4, 'mobile_default' => 2.5, 'condition' => ['mode' => 'marquee']]);
        $this->add_responsive_control('mq_gap', ['label' => __('فاصله لوگوها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 0, 'max' => 120]], 'default' => ['size' => 28, 'unit' => 'px'], 'condition' => ['mode' => 'marquee']]);
        $this->add_control('mq_speed', ['label' => __('سرعت حرکت (پیکسل بر ثانیه)', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 10, 'max' => 300]], 'default' => ['size' => 60], 'condition' => ['mode' => 'marquee']]);
        $this->add_control('mq_rows', ['label' => __('تعداد ردیف', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '1', 'options' => ['1' => '1', '2' => '2', '3' => '3'], 'condition' => ['mode' => 'marquee'], 'description' => __('ردیف‌های زوج در جهت مخالف حرکت می‌کنند.', 'hooshyar-woo-elements')]);
        $this->c_switch('mq_pause_hover', __('توقف هنگام Hover', 'hooshyar-woo-elements'), 'yes', ['condition' => ['mode' => 'marquee']]);
        $this->c_switch('mq_reverse', __('حرکت در جهت معکوس', 'hooshyar-woo-elements'), '', ['condition' => ['mode' => 'marquee']]);
        $this->c_switch('mq_fade', __('محو شدن لبه‌ها', 'hooshyar-woo-elements'), 'yes', ['condition' => ['mode' => ['marquee', 'grayscale']]]);
        $this->end_controls_section();

        /* ---------------- Elements ---------------- */
        $this->start_controls_section('elements', ['label' => __('اجزا (Elements)', 'hooshyar-woo-elements')]);
        $this->c_switch('show_logo', __('لوگو', 'hooshyar-woo-elements'), 'yes');
        $this->c_switch('show_name', __('نام برند', 'hooshyar-woo-elements'), '');
        $this->c_switch('show_count', __('تعداد محصولات', 'hooshyar-woo-elements'), '', ['condition' => ['source!' => 'custom']]);
        $this->c_switch('show_description', __('توضیح برند', 'hooshyar-woo-elements'), 'yes', ['condition' => ['mode' => ['cards', 'slider']]]);
        $this->c_switch('show_button', __('دکمه مشاهده', 'hooshyar-woo-elements'), 'yes', ['condition' => ['mode' => ['cards', 'slider']]]);
        $this->add_control('button_text', ['label' => __('متن دکمه', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('مشاهده محصولات', 'hooshyar-woo-elements'), 'condition' => ['mode' => ['cards', 'slider'], 'show_button' => 'yes']]);
        $this->c_switch('show_caption', __('نمایش نام برند فعال زیر کاروسل', 'hooshyar-woo-elements'), 'yes', ['condition' => ['mode' => 'grayscale']]);
        $this->end_controls_section();

        $this->register_carousel_controls($this->carousel_conditions());

        /* ---------------- Effects ---------------- */
        $this->start_controls_section('hyw_animation', ['label' => __('افکت‌ها (Animation)', 'hooshyar-woo-elements')]);
        $this->c_switch('fx_gray', __('حالت Grayscale', 'hooshyar-woo-elements'), '', ['description' => __('در «Grayscale Logo Carousel» همیشه فعال است.', 'hooshyar-woo-elements')]);
        $this->c_switch('fx_color_hover', __('رنگی شدن لوگو هنگام Hover', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('fx_opacity', ['label' => __('شفافیت لوگو در حالت عادی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 0.1, 'max' => 1, 'step' => 0.05]], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-logo-opacity:{{SIZE}};']]);
        $this->c_switch('fx_scale', __('افکت Scale هنگام Hover', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('fx_scale_amount', ['label' => __('مقدار Scale', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 0.8, 'max' => 1.5, 'step' => 0.01]], 'condition' => ['fx_scale' => 'yes'], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-logo-scale:{{SIZE}};']]);
        $this->c_switch('fx_3d', __('افکت 3D هنگام حرکت موس', 'hooshyar-woo-elements'), '');
        $this->add_control('anim_reveal', ['label' => __('انیمیشن ورود آیتم‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => ['' => __('بدون انیمیشن', 'hooshyar-woo-elements'), 'fade' => 'Fade', 'fade-up' => 'Fade Up', 'zoom' => 'Zoom In', 'slide' => 'Slide', 'flip' => '3D Flip'], 'condition' => ['mode' => ['grid', 'list', 'cards']]]);
        $this->add_control('anim_stagger', ['label' => __('تأخیر پلکانی بین آیتم‌ها (ms)', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 0, 'max' => 400, 'step' => 10, 'default' => 50, 'condition' => ['anim_reveal!' => '', 'mode' => ['grid', 'list', 'cards']]]);
        $this->end_controls_section();

        /* ---------------- Style ---------------- */
        $this->register_common_style_controls(false);
        $w = '{{WRAPPER}} ';
        $this->start_controls_section('b_item_style', ['label' => __('قاب برند', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE]);
        $item = $w . '.hyw-brand';
        $this->start_controls_tabs('b_item_tabs');
        $this->start_controls_tab('b_item_n', ['label' => __('عادی', 'hooshyar-woo-elements')]);
        $this->c_color('b_bg', __('پس‌زمینه', 'hooshyar-woo-elements'), [$item => 'background-color:{{VALUE}};']);
        $this->c_color('b_bc', __('رنگ حاشیه', 'hooshyar-woo-elements'), [$item => 'border-color:{{VALUE}};']);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'b_shadow', 'selector' => $item]);
        $this->end_controls_tab();
        $this->start_controls_tab('b_item_h', ['label' => 'Hover']);
        $this->c_color('b_bg_h', __('پس‌زمینه', 'hooshyar-woo-elements'), [$item . ':hover' => 'background-color:{{VALUE}};']);
        $this->c_color('b_bc_h', __('رنگ حاشیه', 'hooshyar-woo-elements'), [$item . ':hover' => 'border-color:{{VALUE}};']);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'b_shadow_h', 'selector' => $item . ':hover']);
        $this->end_controls_tab();
        $this->end_controls_tabs();
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'b_border', 'selector' => $item, 'separator' => 'before']);
        $this->c_dims('b_radius', __('گردی گوشه‌ها', 'hooshyar-woo-elements'), $item, 'border-radius');
        $this->c_dims('b_padding', __('فاصله داخلی', 'hooshyar-woo-elements'), $item, 'padding');
        $this->end_controls_section();
        $this->style_block('b_name', __('نام برند', 'hooshyar-woo-elements'), '.hyw-brand-name', ['color', 'typo', 'margin']);
        $this->style_block('b_count', __('تعداد محصولات', 'hooshyar-woo-elements'), '.hyw-brand-count', ['color', 'bg', 'typo', 'radius', 'padding'], ['condition' => ['show_count' => 'yes']]);
        $this->style_block('b_desc', __('توضیح برند', 'hooshyar-woo-elements'), '.hyw-brand-desc', ['color', 'typo'], ['condition' => ['mode' => ['cards', 'slider'], 'show_description' => 'yes']]);
        $this->style_block('b_btn', __('دکمه مشاهده', 'hooshyar-woo-elements'), '.hyw-brand-btn', ['color', 'bg', 'typo', 'border', 'radius', 'padding'], ['condition' => ['mode' => ['cards', 'slider'], 'show_button' => 'yes']]);
        $this->style_block('b_caption', __('نام برند فعال', 'hooshyar-woo-elements'), '.hyw-brand-caption', ['color', 'typo', 'margin'], ['condition' => ['mode' => 'grayscale', 'show_caption' => 'yes']]);
        $this->register_carousel_style_controls($this->carousel_conditions());
    }

    /* ------------------------------------------------------------------ */
    /* Data                                                                */
    /* ------------------------------------------------------------------ */

    /** Resolve the taxonomy really used, or '' when none is available. */
    private function resolve_taxonomy($s) {
        if (($s['source'] ?? 'auto') === 'taxonomy') {
            $taxonomy = sanitize_key((string) ($s['taxonomy'] ?? ''));
            return ($taxonomy !== '' && taxonomy_exists($taxonomy)) ? $taxonomy : '';
        }
        $detected = HYW_Helpers::detect_brand_taxonomies();
        return $detected ? (string) key($detected) : '';
    }

    /** @return array<int,array{name:string,logo:string,logo_id:int,url:string,link:mixed,count:int|null,desc:string}> */
    private function get_brands($s) {
        $brands = [];
        $size = in_array(($s['logo_size'] ?? 'medium'), ['thumbnail', 'medium', 'medium_large', 'large', 'full'], true) ? $s['logo_size'] : 'medium';
        if (($s['source'] ?? 'auto') === 'custom') {
            foreach ((array) ($s['custom_brands'] ?? []) as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                $logo = (string) ($row['logo']['url'] ?? '');
                if ($name === '' && $logo === '') continue;
                $brands[] = ['name' => $name, 'logo' => $logo, 'logo_id' => (int) ($row['logo']['id'] ?? 0), 'link' => $row['link'] ?? '', 'count' => null, 'desc' => trim((string) ($row['description'] ?? ''))];
            }
            return $brands;
        }
        $taxonomy = $this->resolve_taxonomy($s);
        if ($taxonomy === '') return [];
        $orderby = in_array(($s['orderby'] ?? 'name'), ['name', 'count', 'include', 'id'], true) ? $s['orderby'] : 'name';
        $args = ['taxonomy' => $taxonomy, 'hide_empty' => $this->on($s, 'hide_empty', ''), 'number' => max(1, min(100, (int) ($s['brands_count'] ?? 12))), 'orderby' => $orderby, 'order' => (($s['order'] ?? 'ASC') === 'DESC') ? 'DESC' : 'ASC'];
        $include = HYW_Helpers::ids($s[self::terms_control_id($taxonomy)] ?? []);
        foreach (preg_split('/[\s,]+/', (string) ($s['term_ids_text'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $token) {
            if (preg_match('/^\d+$/', $token)) { $include[] = (int) $token; continue; }
            $term = get_term_by('slug', sanitize_title($token), $taxonomy);
            if ($term && !is_wp_error($term)) $include[] = (int) $term->term_id;
        }
        $include = array_values(array_unique(array_filter($include)));
        if ($include) $args['include'] = $include;
        elseif ($orderby === 'include') $args['orderby'] = 'name';
        $terms = get_terms($args);
        if (is_wp_error($terms) || !$terms) return [];

        $overrides = [];
        foreach ((array) ($s['overrides'] ?? []) as $row) {
            $key = strtolower(trim((string) ($row['key'] ?? '')));
            if ($key !== '') $overrides[$key] = $row;
        }
        $only_logo = $this->on($s, 'only_with_logo', '');
        $custom_key = sanitize_key((string) ($s['logo_meta_key'] ?? ''));
        foreach ($terms as $term) {
            $over = $overrides[strtolower($term->slug)] ?? ($overrides[(string) $term->term_id] ?? null);
            $logo_id = 0;
            $logo = '';
            if ($over && !empty($over['logo']['url'])) {
                $logo = (string) $over['logo']['url'];
                $logo_id = (int) ($over['logo']['id'] ?? 0);
            } else {
                $logo_id = HYW_Helpers::term_image_id($term->term_id, $custom_key);
                if ($logo_id) $logo = (string) wp_get_attachment_image_url($logo_id, $size);
            }
            if ($only_logo && $logo === '') continue;
            $link = '';
            if ($over && !empty($over['link']['url'])) {
                $link = $over['link'];
            } elseif (($s['link_to'] ?? 'archive') !== 'none') {
                $url = get_term_link($term);
                if (!is_wp_error($url)) $link = $url;
            }
            $brands[] = ['name' => $term->name, 'logo' => $logo, 'logo_id' => $logo_id, 'link' => $link, 'count' => (int) $term->count, 'desc' => trim(wp_strip_all_tags((string) $term->description))];
        }
        return $brands;
    }

    /* ------------------------------------------------------------------ */
    /* Render                                                              */
    /* ------------------------------------------------------------------ */

    protected function render_widget() {
        $s = $this->safe_settings();
        $mode = isset(self::modes()[$s['mode'] ?? 'grid']) ? $s['mode'] : 'grid';
        $s['mode'] = $mode;
        $this->s = $s;
        $brands = $this->get_brands($s);
        $classes = ['hyw-brands-widget', 'hyw-brands-' . $mode];
        if ($this->on($s, 'fx_gray', '') || $mode === 'grayscale') $classes[] = 'is-gray';
        if ($this->on($s, 'fx_color_hover')) $classes[] = 'is-color-hover';
        if ($this->on($s, 'fx_scale')) $classes[] = 'is-scale-hover';
        if ($this->on($s, 'fx_3d', '')) $classes[] = 'is-3d';
        if (in_array($mode, ['marquee', 'grayscale'], true) && $this->on($s, 'mq_fade')) $classes[] = 'has-edge-fade';

        echo '<div' . $this->wrapper_attrs($s, $classes) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        $this->render_heading($s, '');
        if (!$brands) {
            $message = __('برندی برای نمایش یافت نشد.', 'hooshyar-woo-elements');
            if (($s['source'] ?? 'auto') !== 'custom' && $this->resolve_taxonomy($s) === '') {
                $message = __('سیستم برندی در این سایت شناسایی نشد. در تنظیمات ابزارک، «انتخاب تاکسونومی» یا «فهرست سفارشی» را برگزینید.', 'hooshyar-woo-elements');
            }
            if (HYW_Helpers::is_edit_context() || current_user_can('edit_posts')) echo '<div class="hyw-empty">' . esc_html($message) . '</div>';
            echo '</div>';
            return;
        }

        switch ($mode) {
            case 'carousel':
                $this->carousel_open($s, [], 'hyw-carousel-brands');
                foreach ($brands as $brand) $this->brand_logo($brand);
                $this->carousel_close();
                break;
            case 'grayscale':
                $this->carousel_open($s, ['center' => true, 'loop' => true], 'hyw-carousel-brands hyw-carousel-spot');
                foreach ($brands as $brand) $this->brand_logo($brand);
                $this->carousel_close();
                if ($this->on($s, 'show_caption')) echo '<div class="hyw-brand-caption" aria-live="polite">' . esc_html($brands[0]['name']) . '</div>';
                break;
            case 'slider':
                $this->carousel_open($s, ['slides' => 1.0, 'scroll' => 1, 'peek' => 0.0, 'center' => false], 'hyw-carousel-slider');
                foreach ($brands as $brand) $this->brand_slide($brand);
                $this->carousel_close();
                break;
            case 'marquee':
                $rows = max(1, min(3, (int) ($s['mq_rows'] ?? 1)));
                $chunks = $rows > 1 ? array_chunk($brands, (int) ceil(count($brands) / $rows)) : [$brands];
                echo '<div class="hyw-marquee-rows">';
                foreach ($chunks as $r => $chunk) {
                    $reverse = $this->on($s, 'mq_reverse', '');
                    if ($r % 2 === 1) $reverse = !$reverse;
                    $config = $this->marquee_config($s, $reverse);
                    echo '<div class="hyw-carousel hyw-marquee" data-hyw-carousel="' . esc_attr(wp_json_encode($config)) . '"><div class="hyw-carousel-stage"><div class="hyw-carousel-viewport"><div class="hyw-carousel-track">';
                    foreach ($chunk as $brand) $this->brand_logo($brand);
                    echo '</div></div></div></div>';
                }
                echo '</div>';
                break;
            case 'list':
                echo '<ul class="hyw-brand-list">';
                foreach ($brands as $brand) { echo '<li>'; $this->brand_line($brand); echo '</li>'; }
                echo '</ul>';
                break;
            case 'cards':
                echo '<div class="hyw-grid hyw-brand-cards">';
                foreach ($brands as $brand) $this->brand_card($brand);
                echo '</div>';
                break;
            default:
                echo '<div class="hyw-grid hyw-brand-grid">';
                foreach ($brands as $brand) $this->brand_logo($brand);
                echo '</div>';
        }
        echo '</div>';
    }

    private function marquee_config($s, $reverse) {
        $base = [
            'effect' => 'marquee', 'slides' => max(1, (float) ($s['mq_items'] ?? 6)), 'gap' => (float) ($s['mq_gap']['size'] ?? 28), 'marqueeSpeed' => max(5, (float) ($s['mq_speed']['size'] ?? 60)),
            'pauseHover' => $this->on($s, 'mq_pause_hover'), 'reverse' => (bool) $reverse, 'arrows' => false, 'dots' => false, 'loop' => true, 'axis' => 'x',
        ];
        $fallback = ['tablet' => 4.0, 'mobile' => 2.5];
        $breakpoints = [];
        foreach (HYW_Helpers::breakpoints() as $name => $bp) {
            $over = [];
            $items = $s['mq_items_' . $name] ?? null;
            if (is_numeric($items)) $over['slides'] = max(1, (float) $items);
            elseif (isset($fallback[$name])) $over['slides'] = $fallback[$name];
            $gap = $s['mq_gap_' . $name]['size'] ?? null;
            if (is_numeric($gap)) $over['gap'] = (float) $gap;
            if ($over) $breakpoints[] = ['w' => $bp['value'], 'd' => $bp['direction'], 'o' => $over];
        }
        return ['base' => $base, 'bp' => $breakpoints];
    }

    /* ---------------- Item templates ---------------- */

    private function open_tag($brand, $class, $extra = '') {
        $link = HYW_Helpers::link_attrs($brand['link']);
        $attrs = ' class="' . esc_attr($class) . '" data-brand-name="' . esc_attr($brand['name']) . '"' . $extra;
        if ($this->on($this->s, 'fx_3d', '')) $attrs .= ' data-hyw-tilt="12"';
        if ($link !== '') return ['<a' . $attrs . $link . (!$this->on($this->s, 'show_name', '') ? ' aria-label="' . esc_attr($brand['name']) . '"' : '') . '>', '</a>'];
        return ['<div' . $attrs . '>', '</div>'];
    }

    private function logo_html($brand) {
        if ($this->on($this->s, 'show_logo') && $brand['logo'] !== '') {
            return '<span class="hyw-brand-media"><img class="hyw-brand-img" src="' . esc_url($brand['logo']) . '" alt="' . esc_attr($brand['name']) . '" loading="lazy" decoding="async"></span>';
        }
        // No logo: a text mark keeps the cell meaningful instead of an empty box.
        return '<span class="hyw-brand-media hyw-brand-textmark"><span>' . esc_html($brand['name']) . '</span></span>';
    }

    private function count_html($brand) {
        if ($brand['count'] === null || !$this->on($this->s, 'show_count', '')) return '';
        /* translators: %s: products count */
        return '<span class="hyw-brand-count">' . esc_html(sprintf(_n('%s محصول', '%s محصول', $brand['count'], 'hooshyar-woo-elements'), number_format_i18n($brand['count']))) . '</span>';
    }

    private function name_html($brand, $force = false) {
        if (!$force && !$this->on($this->s, 'show_name', '')) return '';
        return $brand['name'] !== '' ? '<span class="hyw-brand-name">' . esc_html($brand['name']) . '</span>' : '';
    }

    // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- fragments are escaped in the helpers above.

    /** Logo cell (grid / carousel / marquee / grayscale). */
    private function brand_logo($brand) {
        list($open, $close) = $this->open_tag($brand, 'hyw-brand hyw-brand-logo');
        echo $open . $this->logo_html($brand) . $this->name_html($brand) . $this->count_html($brand) . $close;
    }

    /** Minimal list row: tiny mark, name, dotted leader, count. */
    private function brand_line($brand) {
        list($open, $close) = $this->open_tag($brand, 'hyw-brand hyw-brand-line');
        $mark = ($this->on($this->s, 'show_logo') && $brand['logo'] !== '') ? '<span class="hyw-brand-mark"><img class="hyw-brand-img" src="' . esc_url($brand['logo']) . '" alt="" loading="lazy" decoding="async"></span>' : '';
        echo $open . $mark . $this->name_html($brand, true) . '<span class="hyw-brand-leader" aria-hidden="true"></span>' . $this->count_html($brand) . '<span class="hyw-brand-go" aria-hidden="true">' . HYW_Helpers::chevron_svg() . '</span>' . $close;
    }

    /** Featured card: logo plate, name, description, footer with count + button. */
    private function brand_card($brand) {
        $s = $this->s;
        echo '<article class="hyw-card hyw-brand hyw-brand-card" data-brand-name="' . esc_attr($brand['name']) . '"' . ($this->on($s, 'fx_3d', '') ? ' data-hyw-tilt="10"' : '') . '>';
        echo '<div class="hyw-brand-plate">' . $this->logo_html($brand) . '</div>';
        echo '<div class="hyw-card-body">';
        echo '<h3 class="hyw-brand-title">' . $this->name_html($brand, true) . '</h3>';
        if ($this->on($s, 'show_description') && $brand['desc'] !== '') echo '<p class="hyw-brand-desc">' . esc_html(wp_trim_words($brand['desc'], 18, '…')) . '</p>';
        $link = HYW_Helpers::link_attrs($brand['link']);
        $button = ($this->on($s, 'show_button') && $link !== '') ? '<a class="hyw-brand-btn"' . $link . '><span>' . esc_html(($s['button_text'] ?? '') !== '' ? $s['button_text'] : __('مشاهده محصولات', 'hooshyar-woo-elements')) . '</span>' . HYW_Helpers::chevron_svg() . '</a>' : '';
        $count = $this->count_html($brand);
        if ($button !== '' || $count !== '') echo '<div class="hyw-brand-foot">' . $count . $button . '</div>';
        echo '</div></article>';
    }

    /** Slider slide: large split presentation of one brand. */
    private function brand_slide($brand) {
        $s = $this->s;
        echo '<article class="hyw-brand hyw-brand-slide" data-brand-name="' . esc_attr($brand['name']) . '">';
        echo '<div class="hyw-brand-stage">' . $this->logo_html($brand) . '</div>';
        echo '<div class="hyw-brand-info">' . $this->count_html($brand);
        echo '<h3 class="hyw-brand-title">' . $this->name_html($brand, true) . '</h3>';
        if ($this->on($s, 'show_description') && $brand['desc'] !== '') echo '<p class="hyw-brand-desc">' . esc_html(wp_trim_words($brand['desc'], 40, '…')) . '</p>';
        $link = HYW_Helpers::link_attrs($brand['link']);
        if ($this->on($s, 'show_button') && $link !== '') echo '<a class="hyw-brand-btn"' . $link . '><span>' . esc_html(($s['button_text'] ?? '') !== '' ? $s['button_text'] : __('مشاهده محصولات', 'hooshyar-woo-elements')) . '</span>' . HYW_Helpers::chevron_svg() . '</a>';
        echo '</div></article>';
    }
    // phpcs:enable
}
