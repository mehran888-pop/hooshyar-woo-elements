<?php
if (!defined('ABSPATH')) exit;

use Elementor\Controls_Manager as HYW_CM;

/**
 * HYW Hero — ten structurally different hero layouts.
 * Keeps the 1.x widget name ("hyw-hero") and control IDs so saved pages keep working.
 */
class HYW_Hero_Widget extends HYW_Widget_Base {
    private $s = [];
    private $product = null;

    public function get_name() { return 'hyw-hero'; }
    public function get_title() { return __('HYW Hero — هیرو حرفه‌ای (هوشیار)', 'hooshyar-woo-elements'); }
    public function get_icon() { return 'eicon-banner'; }
    public function get_style_depends() { return ['hyw-elements', 'hyw-hero']; }
    public function get_script_depends() { return ['hyw-core']; }

    public static function layouts() {
        return [
            '3d' => __('3D Floating — محصولات شناور سه‌بعدی', 'hooshyar-woo-elements'),
            'split' => __('Split Screen — دو نیمه', 'hooshyar-woo-elements'),
            'fullscreen' => __('Fullscreen Visual — تصویر/ویدئوی تمام‌صفحه', 'hooshyar-woo-elements'),
            'glass' => __('Glassmorphism — کارت شیشه‌ای', 'hooshyar-woo-elements'),
            'editorial' => __('Editorial — مجله‌ای', 'hooshyar-woo-elements'),
            'parallax' => __('Parallax — چندلایه با عمق', 'hooshyar-woo-elements'),
            'gradient' => __('Animated Gradient — گرادیانت متحرک', 'hooshyar-woo-elements'),
            'luxury' => __('Luxury Commerce — لوکس', 'hooshyar-woo-elements'),
            'showcase' => __('Product Showcase — معرفی محصول', 'hooshyar-woo-elements'),
            'asymmetric' => __('Modern Asymmetric — نامتقارن مدرن', 'hooshyar-woo-elements'),
        ];
    }

    protected function register_controls() {
        $placeholder = \Elementor\Utils::get_placeholder_image_src();

        /* ---------------- Layout ---------------- */
        $this->start_controls_section('layout_section', ['label' => __('چیدمان (Layout)', 'hooshyar-woo-elements')]);
        $this->add_control('layout', ['label' => __('طرح هیرو', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => self::layouts(), 'default' => 'split']);
        $this->c_switch('reverse', __('جابه‌جایی تصویر و متن', 'hooshyar-woo-elements'), '', ['condition' => ['layout!' => ['fullscreen', 'gradient', 'parallax']]]);
        $this->add_responsive_control('content_align', ['label' => __('موقعیت افقی متن', 'hooshyar-woo-elements'), 'type' => HYW_CM::CHOOSE, 'options' => [
            'start' => ['title' => __('ابتدا', 'hooshyar-woo-elements'), 'icon' => 'eicon-h-align-right'], 'center' => ['title' => __('وسط', 'hooshyar-woo-elements'), 'icon' => 'eicon-h-align-center'], 'end' => ['title' => __('انتها', 'hooshyar-woo-elements'), 'icon' => 'eicon-h-align-left'],
        ], 'selectors_dictionary' => ['start' => '--hyw-hero-align:start;--hyw-hero-justify:flex-start;', 'center' => '--hyw-hero-align:center;--hyw-hero-justify:center;', 'end' => '--hyw-hero-align:end;--hyw-hero-justify:flex-end;'], 'selectors' => ['{{WRAPPER}} .hyw-hero' => '{{VALUE}}']]);
        $this->add_responsive_control('content_valign', ['label' => __('موقعیت عمودی متن', 'hooshyar-woo-elements'), 'type' => HYW_CM::CHOOSE, 'options' => [
            'flex-start' => ['title' => __('بالا', 'hooshyar-woo-elements'), 'icon' => 'eicon-v-align-top'], 'center' => ['title' => __('وسط', 'hooshyar-woo-elements'), 'icon' => 'eicon-v-align-middle'], 'flex-end' => ['title' => __('پایین', 'hooshyar-woo-elements'), 'icon' => 'eicon-v-align-bottom'],
        ], 'selectors' => ['{{WRAPPER}} .hyw-hero' => '--hyw-hero-valign:{{VALUE}};']]);
        $this->add_responsive_control('hero_height', ['label' => __('حداقل ارتفاع', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px', 'vh'], 'range' => ['px' => ['min' => 200, 'max' => 1100], 'vh' => ['min' => 20, 'max' => 100]], 'selectors' => ['{{WRAPPER}} .hyw-hero' => 'min-height:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('hero_width', ['label' => __('حداکثر عرض هیرو', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px', '%', 'vw'], 'range' => ['px' => ['min' => 320, 'max' => 2400]], 'selectors' => ['{{WRAPPER}} .hyw-hero' => 'max-width:{{SIZE}}{{UNIT}};margin-inline:auto;']]);
        $this->add_responsive_control('content_width', ['label' => __('حداکثر عرض محتوا', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px', '%'], 'range' => ['px' => ['min' => 240, 'max' => 1200]], 'selectors' => ['{{WRAPPER}} .hyw-hero' => '--hyw-hero-copy-w:{{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('media_width', ['label' => __('سهم عرض بخش تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['%'], 'range' => ['%' => ['min' => 25, 'max' => 70]], 'selectors' => ['{{WRAPPER}} .hyw-hero' => '--hyw-hero-media-w:{{SIZE}}%;'], 'condition' => ['layout' => ['3d', 'split', 'glass', 'luxury', 'showcase', 'asymmetric']]]);
        $this->add_control('image_position', ['label' => __('موقعیت تصویر در قاب', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => [
            '' => __('مرکز', 'hooshyar-woo-elements'), 'top' => __('بالا', 'hooshyar-woo-elements'), 'bottom' => __('پایین', 'hooshyar-woo-elements'), 'left' => __('چپ', 'hooshyar-woo-elements'), 'right' => __('راست', 'hooshyar-woo-elements'),
        ], 'selectors' => ['{{WRAPPER}} .hyw-hero-main-media' => 'object-position:{{VALUE}};']]);
        $this->end_controls_section();

        /* ---------------- Content ---------------- */
        $this->start_controls_section('content', ['label' => __('محتوا (Content)', 'hooshyar-woo-elements')]);
        $this->c_switch('show_badge', 'Badge', 'yes');
        $this->add_control('eyebrow', ['label' => __('متن Badge', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => 'COLLECTION 2026', 'condition' => ['show_badge' => 'yes']]);
        $this->c_switch('show_title', __('عنوان اصلی', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('title', ['label' => __('متن عنوان اصلی', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXTAREA, 'rows' => 2, 'default' => __('انتخابی متفاوت برای سبک زندگی شما', 'hooshyar-woo-elements'), 'condition' => ['show_title' => 'yes']]);
        $this->add_control('title_tag', ['label' => __('تگ عنوان', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'div' => 'div'], 'default' => 'h2', 'condition' => ['show_title' => 'yes']]);
        $this->c_switch('show_subtitle', __('عنوان فرعی', 'hooshyar-woo-elements'), '');
        $this->add_control('subtitle', ['label' => __('متن عنوان فرعی', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('کالکشن تازه رسید', 'hooshyar-woo-elements'), 'label_block' => true, 'condition' => ['show_subtitle' => 'yes']]);
        $this->c_switch('show_description', __('توضیحات', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('description', ['label' => __('متن توضیحات', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXTAREA, 'default' => __('محصولات منتخب را با تجربه‌ای ساده و خریدی مطمئن کشف کنید.', 'hooshyar-woo-elements'), 'condition' => ['show_description' => 'yes']]);
        $this->c_switch('show_discount', __('برچسب تخفیف', 'hooshyar-woo-elements'), '');
        $this->add_control('discount_text', ['label' => __('متن برچسب تخفیف', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('۳۰٪ تخفیف', 'hooshyar-woo-elements'), 'condition' => ['show_discount' => 'yes']]);
        $this->c_switch('show_rating', __('امتیاز', 'hooshyar-woo-elements'), '');
        $this->add_control('rating_value', ['label' => __('امتیاز (۰ تا ۵)', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 0, 'max' => 5, 'step' => 0.1, 'default' => 4.8, 'condition' => ['show_rating' => 'yes']]);
        $this->add_control('rating_text', ['label' => __('متن کنار امتیاز', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('رضایت بیش از ۲٬۰۰۰ خریدار', 'hooshyar-woo-elements'), 'condition' => ['show_rating' => 'yes']]);
        $this->end_controls_section();

        /* ---------------- Buttons ---------------- */
        $this->start_controls_section('buttons', ['label' => __('دکمه‌ها (CTA)', 'hooshyar-woo-elements')]);
        $this->c_switch('show_btn1', __('دکمه اول', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('button_text', ['label' => __('متن دکمه اول', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('مشاهده محصولات', 'hooshyar-woo-elements'), 'condition' => ['show_btn1' => 'yes']]);
        $this->add_control('button_url', ['label' => __('لینک دکمه اول', 'hooshyar-woo-elements'), 'type' => HYW_CM::URL, 'default' => ['url' => ''], 'condition' => ['show_btn1' => 'yes']]);
        $this->add_control('button_icon', ['label' => __('آیکون دکمه اول', 'hooshyar-woo-elements'), 'type' => HYW_CM::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => ['show_btn1' => 'yes']]);
        $this->c_switch('show_btn2', __('دکمه دوم', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('second_text', ['label' => __('متن دکمه دوم', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => '', 'condition' => ['show_btn2' => 'yes']]);
        $this->add_control('second_url', ['label' => __('لینک دکمه دوم', 'hooshyar-woo-elements'), 'type' => HYW_CM::URL, 'default' => ['url' => ''], 'condition' => ['show_btn2' => 'yes']]);
        $this->add_control('second_icon', ['label' => __('آیکون دکمه دوم', 'hooshyar-woo-elements'), 'type' => HYW_CM::ICONS, 'skin' => 'inline', 'label_block' => false, 'condition' => ['show_btn2' => 'yes']]);
        $this->end_controls_section();

        /* ---------------- Media ---------------- */
        $this->start_controls_section('media', ['label' => __('تصویر و ویدئو (Media)', 'hooshyar-woo-elements')]);
        $this->c_switch('show_image', __('تصویر اصلی', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('image', ['label' => __('انتخاب تصویر اصلی', 'hooshyar-woo-elements'), 'type' => HYW_CM::MEDIA, 'default' => ['url' => $placeholder], 'condition' => ['show_image' => 'yes']]);
        $this->c_switch('show_video', __('ویدئو (به‌جای تصویر اصلی)', 'hooshyar-woo-elements'), '');
        $this->add_control('video', ['label' => __('فایل ویدئو', 'hooshyar-woo-elements'), 'type' => HYW_CM::MEDIA, 'media_types' => ['video'], 'condition' => ['show_video' => 'yes']]);
        $this->add_control('video_url', ['label' => __('یا نشانی فایل MP4/WebM', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'label_block' => true, 'placeholder' => 'https://…/video.mp4', 'condition' => ['show_video' => 'yes'], 'description' => __('ویدئو بی‌صدا، خودکار و تکرارشونده پخش می‌شود؛ تصویر اصلی به‌عنوان پوستر استفاده می‌شود.', 'hooshyar-woo-elements')]);
        $this->c_switch('show_floating', __('تصاویر شناور / تکمیلی', 'hooshyar-woo-elements'), '', ['description' => __('در طرح‌های 3D، Parallax، Editorial، Showcase، Glass و Asymmetric به‌عنوان لایه‌های مستقل استفاده می‌شوند.', 'hooshyar-woo-elements'), 'condition' => ['layout' => ['3d', 'parallax', 'editorial', 'showcase', 'asymmetric', 'glass', 'split', 'luxury']]]);
        $rep = new \Elementor\Repeater();
        $rep->add_control('image', ['label' => __('تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::MEDIA, 'default' => ['url' => $placeholder]]);
        $rep->add_control('alt', ['label' => __('متن جایگزین', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT]);
        $this->add_control('floating', ['label' => __('فهرست تصاویر شناور', 'hooshyar-woo-elements'), 'type' => HYW_CM::REPEATER, 'fields' => $rep->get_controls(), 'default' => [], 'title_field' => '{{{ alt || "Image" }}}', 'condition' => ['show_floating' => 'yes', 'layout' => ['3d', 'parallax', 'editorial', 'showcase', 'asymmetric', 'glass', 'split', 'luxury']]]);
        $this->end_controls_section();

        /* ---------------- Features + counters ---------------- */
        $this->start_controls_section('extras', ['label' => __('ویژگی‌ها و شمارنده‌ها', 'hooshyar-woo-elements')]);
        $this->c_switch('show_features', __('لیست ویژگی‌ها', 'hooshyar-woo-elements'), '');
        $this->c_switch('show_icons', __('آیکون‌های لیست ویژگی‌ها', 'hooshyar-woo-elements'), 'yes', ['condition' => ['show_features' => 'yes']]);
        $frep = new \Elementor\Repeater();
        $frep->add_control('text', ['label' => __('متن', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('ارسال رایگان', 'hooshyar-woo-elements'), 'label_block' => true]);
        $frep->add_control('icon', ['label' => __('آیکون', 'hooshyar-woo-elements'), 'type' => HYW_CM::ICONS, 'skin' => 'inline', 'label_block' => false]);
        $this->add_control('features', ['label' => __('ویژگی‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::REPEATER, 'fields' => $frep->get_controls(), 'title_field' => '{{{ text }}}', 'condition' => ['show_features' => 'yes'], 'default' => [
            ['text' => __('ارسال سریع به سراسر کشور', 'hooshyar-woo-elements')], ['text' => __('ضمانت اصالت کالا', 'hooshyar-woo-elements')], ['text' => __('۷ روز مهلت بازگشت', 'hooshyar-woo-elements')],
        ]]);
        $this->c_switch('show_counters', __('شمارنده‌ها', 'hooshyar-woo-elements'), '');
        $crep = new \Elementor\Repeater();
        $crep->add_control('number', ['label' => __('عدد', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'default' => 1200]);
        $crep->add_control('suffix', ['label' => __('پسوند', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => '+']);
        $crep->add_control('label', ['label' => __('عنوان', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('مشتری راضی', 'hooshyar-woo-elements')]);
        $this->add_control('counters', ['label' => __('فهرست شمارنده‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::REPEATER, 'fields' => $crep->get_controls(), 'title_field' => '{{{ label }}}', 'condition' => ['show_counters' => 'yes'], 'default' => [
            ['number' => 1200, 'suffix' => '+', 'label' => __('مشتری راضی', 'hooshyar-woo-elements')], ['number' => 350, 'suffix' => '+', 'label' => __('محصول متنوع', 'hooshyar-woo-elements')], ['number' => 24, 'suffix' => 'h', 'label' => __('پشتیبانی', 'hooshyar-woo-elements')],
        ]]);
        $this->c_switch('counters_animate', __('شمارش متحرک هنگام دیده‌شدن', 'hooshyar-woo-elements'), 'yes', ['condition' => ['show_counters' => 'yes']]);
        $this->end_controls_section();

        /* ---------------- Product (showcase) ---------------- */
        $this->start_controls_section('product_section', ['label' => __('محصول شاخص (Product Showcase)', 'hooshyar-woo-elements'), 'condition' => ['layout' => 'showcase']]);
        $this->add_control('product_id', ['label' => __('اتصال به محصول ووکامرس', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'options' => HYW_Helpers::post_options('product'), 'label_block' => true, 'description' => __('اختیاری. با انتخاب محصول، قیمت، تخفیف، امتیاز، تصویر و لینک خرید از خود محصول خوانده می‌شود (هر جا فیلد دستی خالی باشد).', 'hooshyar-woo-elements')]);
        $this->c_switch('show_price', __('قیمت و تخفیف', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('price_text', ['label' => __('قیمت (دستی)', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('۲٬۴۹۰٬۰۰۰ تومان', 'hooshyar-woo-elements'), 'condition' => ['show_price' => 'yes']]);
        $this->add_control('old_price_text', ['label' => __('قیمت قبل از تخفیف (دستی)', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('۳٬۲۰۰٬۰۰۰ تومان', 'hooshyar-woo-elements'), 'condition' => ['show_price' => 'yes']]);
        $this->end_controls_section();

        /* ---------------- Background + decor ---------------- */
        $this->start_controls_section('background_section', ['label' => __('پس‌زمینه و عناصر تزئینی', 'hooshyar-woo-elements')]);
        $this->c_switch('show_background', __('پس‌زمینه', 'hooshyar-woo-elements'), 'yes', ['description' => __('با خاموش‌کردن، هیرو شفاف می‌شود و پس‌زمینه بخش/ستون المنتور دیده می‌شود.', 'hooshyar-woo-elements')]);
        $this->c_switch('show_decor', __('عناصر تزئینی', 'hooshyar-woo-elements'), 'yes');
        $this->c_switch('show_scrim', __('لایه تیره / Gradient روی تصویر', 'hooshyar-woo-elements'), 'yes', ['condition' => ['layout' => ['fullscreen', 'parallax']]]);
        $this->c_switch('show_scroll_cue', __('نشانگر اسکرول', 'hooshyar-woo-elements'), 'yes', ['condition' => ['layout' => 'fullscreen']]);
        $this->end_controls_section();

        /* ---------------- Animation ---------------- */
        $this->start_controls_section('hyw_animation', ['label' => __('انیمیشن و افکت‌ها (Animation)', 'hooshyar-woo-elements')]);
        $this->add_control('anim_reveal', ['label' => __('انیمیشن ورود', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'fade-up', 'options' => ['' => __('بدون انیمیشن', 'hooshyar-woo-elements'), 'fade' => 'Fade', 'fade-up' => 'Fade Up', 'zoom' => 'Zoom In', 'slide' => 'Slide', 'flip' => '3D Flip']]);
        $this->add_control('anim_stagger', ['label' => __('تأخیر پلکانی اجزا (ms)', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 0, 'max' => 400, 'step' => 10, 'default' => 90, 'condition' => ['anim_reveal!' => '']]);
        $this->add_control('anim_duration', ['label' => __('مدت انیمیشن ورود (ms)', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 150, 'max' => 2000, 'step' => 50]], 'condition' => ['anim_reveal!' => ''], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-reveal-duration:{{SIZE}}ms;']]);
        $this->c_switch('fx_mouse', __('افکت سه‌بعدی / Mouse Tracking', 'hooshyar-woo-elements'), 'yes', ['condition' => ['layout' => ['3d', 'parallax', 'glass', 'showcase', 'asymmetric']]]);
        $this->add_control('fx_mouse_strength', ['label' => __('شدت افکت سه‌بعدی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 2, 'max' => 30]], 'default' => ['size' => 12], 'condition' => ['fx_mouse' => 'yes', 'layout' => ['3d', 'parallax', 'glass', 'showcase', 'asymmetric']]]);
        $this->c_switch('fx_scroll', __('حرکت Parallax با اسکرول', 'hooshyar-woo-elements'), 'yes', ['condition' => ['layout' => ['parallax', '3d', 'fullscreen', 'asymmetric']]]);
        $this->add_control('fx_scroll_strength', ['label' => __('شدت حرکت با اسکرول (px)', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 10, 'max' => 240]], 'default' => ['size' => 90], 'condition' => ['fx_scroll' => 'yes', 'layout' => ['parallax', '3d', 'fullscreen', 'asymmetric']]]);
        $this->c_switch('fx_float', __('حرکت شناور ملایم تصاویر', 'hooshyar-woo-elements'), 'yes', ['condition' => ['layout' => ['3d', 'glass', 'asymmetric', 'showcase', 'parallax']]]);
        $this->add_control('fx_hover', ['label' => __('افکت Hover تصویر اصلی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'zoom', 'options' => ['' => __('بدون افکت', 'hooshyar-woo-elements'), 'zoom' => __('بزرگ‌نمایی', 'hooshyar-woo-elements'), 'lift' => __('بالا آمدن', 'hooshyar-woo-elements'), 'tilt' => __('چرخش ملایم', 'hooshyar-woo-elements')]]);
        $this->add_control('grad_speed', ['label' => __('سرعت گرادیانت متحرک (ثانیه)', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 4, 'max' => 60]], 'selectors' => ['{{WRAPPER}} .hyw-hero' => '--hyw-grad-speed:{{SIZE}}s;'], 'condition' => ['layout' => ['gradient', 'glass']]]);
        $this->end_controls_section();

        /* ---------------- Responsive ---------------- */
        $this->start_controls_section('responsive_section', ['label' => __('واکنش‌گرا (Responsive)', 'hooshyar-woo-elements')]);
        $this->c_switch('m_media_first', __('موبایل: تصویر بالای متن', 'hooshyar-woo-elements'), '', ['condition' => ['layout!' => ['fullscreen', 'parallax', 'gradient', 'editorial']]]);
        $this->c_switch('m_hide_media', __('موبایل: مخفی‌کردن تصویر اصلی', 'hooshyar-woo-elements'), '', ['condition' => ['layout!' => ['fullscreen', 'parallax']]]);
        $this->c_switch('m_hide_floating', __('موبایل: مخفی‌کردن تصاویر شناور', 'hooshyar-woo-elements'), 'yes', ['condition' => ['show_floating' => 'yes']]);
        $this->c_switch('m_hide_decor', __('موبایل: مخفی‌کردن عناصر تزئینی', 'hooshyar-woo-elements'), '', ['condition' => ['show_decor' => 'yes']]);
        $this->c_switch('m_center', __('موبایل: وسط‌چین کردن محتوا', 'hooshyar-woo-elements'), '');
        $this->c_switch('m_stack_buttons', __('موبایل: دکمه‌های تمام‌عرض', 'hooshyar-woo-elements'), '');
        $this->add_control('responsive_note', ['type' => HYW_CM::RAW_HTML, 'content_classes' => 'elementor-descriptor', 'raw' => esc_html__('ارتفاع، عرض‌ها، فاصله‌ها، تراز و تایپوگرافی نیز در همان کنترل‌ها برای هر دستگاه جداگانه قابل تنظیم‌اند (آیکون دستگاه کنار هر کنترل).', 'hooshyar-woo-elements')]);
        $this->end_controls_section();

        /* ---------------- Style ---------------- */
        $h = '{{WRAPPER}} .hyw-hero';
        $this->start_controls_section('style', ['label' => __('قاب هیرو', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE]);
        $this->c_color('hero_bg', __('رنگ پس‌زمینه', 'hooshyar-woo-elements'), [$h => 'background-color:{{VALUE}};--hyw-hero-bg:{{VALUE}};']);
        $this->add_group_control(\Elementor\Group_Control_Background::get_type(), ['name' => 'hero_bgx', 'label' => __('تصویر / Gradient پس‌زمینه', 'hooshyar-woo-elements'), 'types' => ['classic', 'gradient'], 'exclude' => ['color'], 'selector' => $h]);
        $this->c_color('hero_bg2', __('رنگ دوم (نیمه تصویر / لایه‌ها)', 'hooshyar-woo-elements'), [$h => '--hyw-hero-bg2:{{VALUE}};']);
        $this->c_color('hero_text', __('رنگ عنوان و متن', 'hooshyar-woo-elements'), [$h => 'color:{{VALUE}};']);
        $this->c_color('decor_color', __('رنگ عناصر تزئینی', 'hooshyar-woo-elements'), [$h => '--hyw-hero-decor:{{VALUE}};'], ['condition' => ['show_decor' => 'yes']]);
        $this->c_color('scrim_color', __('رنگ لایه روی تصویر', 'hooshyar-woo-elements'), [$h => '--hyw-hero-scrim:{{VALUE}};'], ['condition' => ['layout' => ['fullscreen', 'parallax']]]);
        foreach ([1, 2, 3, 4] as $n) {
            $this->c_color('grad_color_' . $n, sprintf(__('رنگ گرادیانت %d', 'hooshyar-woo-elements'), $n), [$h => '--hyw-g' . $n . ':{{VALUE}};'], ['condition' => ['layout' => ['gradient', 'glass']]]);
        }
        $this->add_control('hero_radius', ['label' => __('گردی قاب', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 80]], 'selectors' => [$h => 'border-radius:{{SIZE}}px;']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'hero_border', 'selector' => $h]);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'hero_shadow', 'selector' => $h]);
        $this->c_dims('hero_padding', __('فاصله داخلی', 'hooshyar-woo-elements'), $h, '--hyw-hero-pad', ['selectors' => [$h => '--hyw-hero-pad-t:{{TOP}}{{UNIT}};--hyw-hero-pad-r:{{RIGHT}}{{UNIT}};--hyw-hero-pad-b:{{BOTTOM}}{{UNIT}};--hyw-hero-pad-l:{{LEFT}}{{UNIT}};']]);
        $this->c_dims('hero_margin', __('فاصله خارجی', 'hooshyar-woo-elements'), $h, 'margin');
        $this->c_size('hero_gap', __('فاصله متن و تصویر', 'hooshyar-woo-elements'), [$h => '--hyw-hero-gap:{{SIZE}}{{UNIT}};'], [0, 160]);
        $this->end_controls_section();

        $this->style_block('h_badge', 'Badge', '.hyw-hero-badge', ['color', 'bg', 'typo', 'border', 'radius', 'padding'], ['condition' => ['show_badge' => 'yes']]);
        $this->style_block('h_title', __('عنوان اصلی', 'hooshyar-woo-elements'), '.hyw-hero-title', ['color', 'typo', 'margin'], ['condition' => ['show_title' => 'yes'], 'extra' => function ($sel) {
            $this->add_group_control(\Elementor\Group_Control_Text_Shadow::get_type(), ['name' => 'h_title_shadow', 'selector' => $sel]);
        }]);
        $this->style_block('h_subtitle', __('عنوان فرعی', 'hooshyar-woo-elements'), '.hyw-hero-subtitle', ['color', 'typo', 'margin'], ['condition' => ['show_subtitle' => 'yes']]);
        $this->style_block('h_desc', __('توضیحات', 'hooshyar-woo-elements'), '.hyw-hero-desc', ['color', 'typo', 'margin'], ['condition' => ['show_description' => 'yes']]);

        foreach (['btn1' => ['.hyw-btn-primary', __('دکمه اول', 'hooshyar-woo-elements')], 'btn2' => ['.hyw-btn-secondary', __('دکمه دوم', 'hooshyar-woo-elements')]] as $key => $btn) {
            $sel = '{{WRAPPER}} .hyw-hero ' . $btn[0];
            $this->start_controls_section('h_' . $key . '_style', ['label' => $btn[1], 'tab' => HYW_CM::TAB_STYLE, 'condition' => ['show_' . $key => 'yes']]);
            $this->c_typo('h_' . $key . '_typo', $sel);
            $this->start_controls_tabs('h_' . $key . '_tabs');
            foreach (['n' => ['', __('عادی', 'hooshyar-woo-elements')], 'h' => [':hover', 'Hover']] as $state => $meta) {
                $this->start_controls_tab('h_' . $key . '_tab_' . $state, ['label' => $meta[1]]);
                $this->c_color('h_' . $key . '_color_' . $state, __('رنگ متن', 'hooshyar-woo-elements'), [$sel . $meta[0] => 'color:{{VALUE}};']);
                $this->c_color('h_' . $key . '_bg_' . $state, __('پس‌زمینه', 'hooshyar-woo-elements'), [$sel . $meta[0] => 'background-color:{{VALUE}};']);
                $this->c_color('h_' . $key . '_bc_' . $state, __('رنگ حاشیه', 'hooshyar-woo-elements'), [$sel . $meta[0] => 'border-color:{{VALUE}};']);
                $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name' => 'h_' . $key . '_shadow_' . $state, 'selector' => $sel . $meta[0]]);
                $this->end_controls_tab();
            }
            $this->end_controls_tabs();
            $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name' => 'h_' . $key . '_border', 'selector' => $sel, 'separator' => 'before']);
            $this->c_dims('h_' . $key . '_radius', __('گردی گوشه‌ها', 'hooshyar-woo-elements'), $sel, 'border-radius');
            $this->c_dims('h_' . $key . '_padding', __('فاصله داخلی', 'hooshyar-woo-elements'), $sel, 'padding');
            $this->end_controls_section();
        }

        $this->style_block('h_image', __('تصویر اصلی', 'hooshyar-woo-elements'), '.hyw-hero-main-media', ['radius', 'shadow'], ['condition' => ['show_image' => 'yes'], 'extra' => function ($sel) {
            $this->add_responsive_control('h_image_fit', ['label' => __('نحوه نمایش در قاب', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['' => __('پیش‌فرض طرح', 'hooshyar-woo-elements'), 'cover' => 'Cover', 'contain' => 'Contain'], 'selectors' => [$sel => 'object-fit:{{VALUE}};']]);
            $this->c_size('h_image_maxh', __('حداکثر ارتفاع تصویر', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero' => '--hyw-hero-img-h:{{SIZE}}{{UNIT}};'], [120, 1000], ['px', 'vh']);
            $this->add_group_control(\Elementor\Group_Control_Css_Filter::get_type(), ['name' => 'h_image_filter', 'selector' => $sel]);
        }]);
        $this->style_block('h_float', __('تصاویر شناور', 'hooshyar-woo-elements'), '.hyw-hero-float img', ['radius', 'shadow'], ['condition' => ['show_floating' => 'yes'], 'extra' => function () {
            $this->c_size('h_float_size', __('اندازه تصاویر شناور', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero' => '--hyw-hero-float:{{SIZE}}{{UNIT}};'], [40, 400]);
        }]);
        $this->style_block('h_features', __('لیست ویژگی‌ها', 'hooshyar-woo-elements'), '.hyw-hero-features', ['color', 'typo'], ['condition' => ['show_features' => 'yes'], 'extra' => function () {
            $this->c_color('h_feature_icon', __('رنگ آیکون', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero-feature-icon' => 'color:{{VALUE}};']);
            $this->c_color('h_feature_icon_bg', __('پس‌زمینه آیکون', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero-feature-icon' => 'background-color:{{VALUE}};']);
            $this->c_size('h_feature_gap', __('فاصله آیتم‌ها', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero-features' => 'gap:{{SIZE}}{{UNIT}};'], [0, 40]);
        }]);
        $this->style_block('h_counters', __('شمارنده‌ها', 'hooshyar-woo-elements'), '.hyw-hero-counter b', ['color', 'typo'], ['condition' => ['show_counters' => 'yes'], 'extra' => function () {
            $this->c_color('h_counter_label', __('رنگ عنوان شمارنده', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero-counter span' => 'color:{{VALUE}};']);
            $this->c_typo('h_counter_label_typo', '{{WRAPPER}} .hyw-hero-counter span', __('تایپوگرافی عنوان شمارنده', 'hooshyar-woo-elements'));
            $this->c_size('h_counter_gap', __('فاصله شمارنده‌ها', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero-counters' => 'gap:{{SIZE}}{{UNIT}};'], [0, 100]);
        }]);
        $this->style_block('h_rating', __('امتیاز', 'hooshyar-woo-elements'), '.hyw-hero-rating', ['color', 'typo'], ['condition' => ['show_rating' => 'yes'], 'extra' => function () {
            $this->c_color('h_star', __('رنگ ستاره‌ها', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero' => '--hyw-star:{{VALUE}};']);
        }]);
        $this->style_block('h_discount', __('برچسب تخفیف', 'hooshyar-woo-elements'), '.hyw-hero-discount', ['color', 'bg', 'typo', 'radius', 'padding'], ['condition' => ['show_discount' => 'yes']]);
        $this->style_block('h_price', __('قیمت', 'hooshyar-woo-elements'), '.hyw-hero-price-now', ['color', 'typo'], ['condition' => ['layout' => 'showcase', 'show_price' => 'yes'], 'extra' => function () {
            $this->c_color('h_price_old', __('رنگ قیمت قبلی', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero-price-old' => 'color:{{VALUE}};']);
            $this->c_typo('h_price_old_typo', '{{WRAPPER}} .hyw-hero-price-old', __('تایپوگرافی قیمت قبلی', 'hooshyar-woo-elements'));
        }]);
        $this->start_controls_section('h_glass_style', ['label' => __('کارت شیشه‌ای', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE, 'condition' => ['layout' => 'glass']]);
        $this->c_color('glass_bg', __('رنگ شیشه', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-glass-card' => 'background-color:{{VALUE}};']);
        $this->c_color('glass_border', __('رنگ Border', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-glass-card' => 'border-color:{{VALUE}};']);
        $this->c_size('glass_blur', __('میزان Blur', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-hero' => '--hyw-blur:{{SIZE}}{{UNIT}};'], [0, 60]);
        $this->c_size('glass_radius', __('گردی کارت', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-glass-card' => 'border-radius:{{SIZE}}{{UNIT}};'], [0, 80]);
        $this->c_dims('glass_padding', __('فاصله داخلی کارت', 'hooshyar-woo-elements'), '{{WRAPPER}} .hyw-glass-card');
        $this->end_controls_section();
        $this->register_common_style_controls(false, false);
    }

    /* ------------------------------------------------------------------ */
    /* Parts (each returns escaped HTML)                                   */
    /* ------------------------------------------------------------------ */

    private function shown($key, $default = 'yes') { return $this->on($this->s, $key, $default); }

    private function txt($key) { return trim((string) ($this->s[$key] ?? '')); }

    private function part($name) {
        $s = $this->s;
        switch ($name) {
            case 'badge':
                return ($this->shown('show_badge') && $this->txt('eyebrow') !== '') ? '<span class="hyw-hero-badge" data-hyw-anim>' . esc_html($this->txt('eyebrow')) . '</span>' : '';
            case 'subtitle':
                return ($this->shown('show_subtitle', '') && $this->txt('subtitle') !== '') ? '<p class="hyw-hero-subtitle" data-hyw-anim>' . esc_html($this->txt('subtitle')) . '</p>' : '';
            case 'title':
                $title = $this->txt('title');
                if ($title === '' && $this->product) $title = $this->product->get_name();
                if (!$this->shown('show_title') || $title === '') return '';
                $tag = in_array(($s['title_tag'] ?? 'h2'), ['h1', 'h2', 'h3', 'div'], true) ? $s['title_tag'] : 'h2';
                return '<' . $tag . ' class="hyw-hero-title" data-hyw-anim>' . nl2br(esc_html($title)) . '</' . $tag . '>';
            case 'desc':
                $desc = $this->txt('description');
                if ($desc === '' && $this->product) $desc = wp_trim_words(wp_strip_all_tags($this->product->get_short_description()), 30, '…');
                return ($this->shown('show_description') && $desc !== '') ? '<p class="hyw-hero-desc" data-hyw-anim>' . nl2br(esc_html($desc)) . '</p>' : '';
            case 'discount':
                $text = $this->txt('discount_text');
                if ($this->product) {
                    $percent = HYW_Helpers::discount_percent($this->product);
                    /* translators: %s: discount percent */
                    if ($percent > 0) $text = sprintf(__('%s٪ تخفیف', 'hooshyar-woo-elements'), number_format_i18n($percent));
                }
                return ($this->shown('show_discount', '') && $text !== '') ? '<span class="hyw-hero-discount">' . esc_html($text) . '</span>' : '';
            case 'rating':
                if (!$this->shown('show_rating', '')) return '';
                $value = (float) ($s['rating_value'] ?? 0);
                $text = $this->txt('rating_text');
                if ($this->product && (float) $this->product->get_average_rating() > 0) {
                    $value = (float) $this->product->get_average_rating();
                    /* translators: %s: review count */
                    if ($text === '') $text = sprintf(__('از %s دیدگاه', 'hooshyar-woo-elements'), number_format_i18n((int) $this->product->get_review_count()));
                }
                if ($value <= 0 && $text === '') return '';
                return '<div class="hyw-hero-rating" data-hyw-anim>' . HYW_Helpers::stars_html($value) . '<b>' . esc_html(number_format_i18n($value, 1)) . '</b>' . ($text !== '' ? '<span>' . esc_html($text) . '</span>' : '') . '</div>';
            case 'features':
                if (!$this->shown('show_features', '') || empty($s['features']) || !is_array($s['features'])) return '';
                $icons = $this->shown('show_icons');
                $check = '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
                $out = '';
                foreach ($s['features'] as $feature) {
                    $text = trim((string) ($feature['text'] ?? ''));
                    if ($text === '') continue;
                    $out .= '<li>' . ($icons ? '<span class="hyw-hero-feature-icon">' . HYW_Helpers::icon_html($feature['icon'] ?? null, $check) . '</span>' : '') . '<span>' . esc_html($text) . '</span></li>';
                }
                return $out !== '' ? '<ul class="hyw-hero-features" data-hyw-anim>' . $out . '</ul>' : '';
            case 'counters':
                if (!$this->shown('show_counters', '') || empty($s['counters']) || !is_array($s['counters'])) return '';
                $animate = $this->shown('counters_animate');
                $out = '';
                foreach ($s['counters'] as $counter) {
                    $number = isset($counter['number']) && is_numeric($counter['number']) ? (float) $counter['number'] : null;
                    $label = trim((string) ($counter['label'] ?? ''));
                    if ($number === null && $label === '') continue;
                    $decimals = ($number !== null && floor($number) != $number) ? 1 : 0;
                    $out .= '<div class="hyw-hero-counter"><b><span class="hyw-count"' . ($animate && $number !== null ? ' data-hyw-count="' . esc_attr($number) . '" data-decimals="' . esc_attr($decimals) . '"' : '') . '>' . esc_html($number !== null ? number_format_i18n($number, $decimals) : '') . '</span>' . esc_html((string) ($counter['suffix'] ?? '')) . '</b><span>' . esc_html($label) . '</span></div>';
                }
                return $out !== '' ? '<div class="hyw-hero-counters" data-hyw-anim>' . $out . '</div>' : '';
            case 'price':
                if (($s['layout'] ?? '') !== 'showcase' || !$this->shown('show_price')) return '';
                if ($this->product) {
                    $html = (string) $this->product->get_price_html();
                    return $html !== '' ? '<div class="hyw-hero-price hyw-hero-price-wc" data-hyw-anim><span class="hyw-hero-price-now">' . wp_kses_post($html) . '</span>' . $this->part('discount') . '</div>' : '';
                }
                $now = $this->txt('price_text');
                $old = $this->txt('old_price_text');
                if ($now === '' && $old === '') return '';
                return '<div class="hyw-hero-price" data-hyw-anim>' . ($now !== '' ? '<span class="hyw-hero-price-now">' . esc_html($now) . '</span>' : '') . ($old !== '' ? '<del class="hyw-hero-price-old">' . esc_html($old) . '</del>' : '') . $this->part('discount') . '</div>';
            case 'actions':
                $out = '';
                if ($this->shown('show_btn1') && $this->txt('button_text') !== '') {
                    $fallback = $this->product ? get_permalink($this->product->get_id()) : '#';
                    $out .= '<a class="hyw-btn-primary"' . HYW_Helpers::link_attrs($s['button_url'] ?? '', $fallback) . '>' . HYW_Helpers::icon_html($s['button_icon'] ?? null) . '<span>' . esc_html($this->txt('button_text')) . '</span></a>';
                }
                if ($this->shown('show_btn2') && $this->txt('second_text') !== '') {
                    $out .= '<a class="hyw-btn-secondary"' . HYW_Helpers::link_attrs($s['second_url'] ?? '', '#') . '>' . HYW_Helpers::icon_html($s['second_icon'] ?? null) . '<span>' . esc_html($this->txt('second_text')) . '</span></a>';
                }
                return $out !== '' ? '<div class="hyw-hero-actions" data-hyw-anim>' . $out . '</div>' : '';
        }
        return '';
    }

    private function parts($names) {
        $out = '';
        foreach ($names as $name) $out .= $this->part($name);
        return $out;
    }

    private function image_url() {
        $url = (string) ($this->s['image']['url'] ?? '');
        $is_placeholder = $url === '' || strpos($url, 'placeholder') !== false;
        if ($this->product && $is_placeholder) {
            $pid = $this->product->get_image_id();
            if ($pid) $url = (string) wp_get_attachment_image_url($pid, 'large');
        }
        return $url;
    }

    /** Main media slot: video (if enabled) or the main image. */
    private function main_media($eager = true) {
        $poster = $this->shown('show_image') ? $this->image_url() : '';
        if ($this->shown('show_video', '')) {
            $src = (string) ($this->s['video']['url'] ?? '');
            if ($src === '') $src = $this->txt('video_url');
            if ($src !== '') {
                return '<video class="hyw-hero-main-media hyw-hero-video" data-hyw-video autoplay muted loop playsinline preload="metadata"' . ($poster !== '' ? ' poster="' . esc_url($poster) . '"' : '') . '><source src="' . esc_url($src) . '"></video>';
            }
        }
        if ($poster === '') return '';
        $id = (int) ($this->s['image']['id'] ?? 0);
        $alt = $id ? (string) get_post_meta($id, '_wp_attachment_image_alt', true) : '';
        if ($alt === '') $alt = wp_strip_all_tags($this->txt('title'));
        $attrs = $eager ? ' fetchpriority="high" decoding="async"' : ' loading="lazy" decoding="async"';
        if ($id) {
            $html = wp_get_attachment_image($id, 'full', false, ['class' => 'hyw-hero-main-media', 'alt' => $alt, 'loading' => $eager ? 'eager' : 'lazy', 'decoding' => 'async']);
            if ($html) return $html;
        }
        return '<img class="hyw-hero-main-media" src="' . esc_url($poster) . '" alt="' . esc_attr($alt) . '"' . $attrs . '>';
    }

    /** Floating / supplementary images as <img> tags (escaped). */
    private function floats($max = 4) {
        if (!$this->shown('show_floating', '') || empty($this->s['floating']) || !is_array($this->s['floating'])) return [];
        $out = [];
        foreach ($this->s['floating'] as $item) {
            $url = (string) ($item['image']['url'] ?? '');
            if ($url === '') continue;
            $out[] = '<img src="' . esc_url($url) . '" alt="' . esc_attr((string) ($item['alt'] ?? '')) . '" loading="lazy" decoding="async">';
            if (count($out) >= $max) break;
        }
        return $out;
    }

    private function decor($html) {
        return $this->shown('show_decor') ? $html : '';
    }

    /* ------------------------------------------------------------------ */
    /* Render                                                              */
    /* ------------------------------------------------------------------ */

    protected function render() {
        $s = $this->get_settings_for_display();
        $legacy = ['overlay' => 'fullscreen', 'minimal' => 'luxury'];
        $layout = $s['layout'] ?? 'split';
        if (isset($legacy[$layout])) $layout = $legacy[$layout];
        if (!isset(self::layouts()[$layout])) $layout = 'split';
        $s['layout'] = $layout;
        $this->s = $s;
        $this->product = null;
        if ($layout === 'showcase' && !empty($s['product_id']) && function_exists('wc_get_product')) {
            $product = wc_get_product(absint($s['product_id']));
            if ($product instanceof WC_Product && $product->get_status() === 'publish') $this->product = $product;
        }

        $classes = ['hyw-hero', 'hyw-hero-' . $layout];
        if ($this->shown('reverse', '')) $classes[] = 'is-reversed';
        if (!$this->shown('show_background')) $classes[] = 'no-bg';
        if ($this->shown('fx_float')) $classes[] = 'has-float-fx';
        if (!empty($s['fx_hover'])) $classes[] = 'hyw-hero-hover-' . sanitize_html_class($s['fx_hover']);
        foreach (['m_media_first' => 'm-media-first', 'm_hide_media' => 'm-hide-media', 'm_hide_floating' => 'm-hide-floating', 'm_hide_decor' => 'm-hide-decor', 'm_center' => 'm-center', 'm_stack_buttons' => 'm-stack-buttons'] as $key => $class) {
            if ($this->shown($key, '')) $classes[] = $class;
        }
        $attrs = $this->wrapper_attrs($s, $classes);
        $mouse = $this->shown('fx_mouse') && in_array($layout, ['3d', 'parallax', 'glass', 'showcase', 'asymmetric'], true);
        $scroll = $this->shown('fx_scroll') && in_array($layout, ['parallax', '3d', 'fullscreen', 'asymmetric'], true);
        if ($mouse) $attrs .= ' data-hyw-mouse="' . esc_attr((float) ($s['fx_mouse_strength']['size'] ?? 12)) . '"';
        if ($scroll) $attrs .= ' data-hyw-scroll="' . esc_attr((float) ($s['fx_scroll_strength']['size'] ?? 90)) . '"';

        echo '<section' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in wrapper_attrs().
        $method = 'layout_' . str_replace('3d', 'threed', $layout);
        echo $this->$method(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped where it is built.
        echo '</section>';
    }

    /** 1. 3D Floating: perspective scene with independent depth layers. */
    private function layout_threed() {
        $floats = $this->floats(4);
        $main = $this->main_media();
        $scene = '<div class="hyw-hero-scene"><div class="hyw-scene-stage">';
        $scene .= $this->decor('<span class="hyw-scene-ring" style="--z:-60px" aria-hidden="true"></span><span class="hyw-scene-ring is-2" style="--z:-120px" aria-hidden="true"></span><span class="hyw-scene-grid" aria-hidden="true"></span>');
        if ($main !== '') $scene .= '<div class="hyw-scene-layer hyw-scene-main" style="--z:70px;--depth:.5">' . $main . '</div>';
        foreach ($floats as $i => $img) {
            $scene .= '<div class="hyw-scene-layer hyw-hero-float hyw-float-' . ($i + 1) . '" style="--z:' . (130 + $i * 45) . 'px;--depth:' . (0.8 + $i * 0.25) . ';--i:' . $i . '">' . $img . '</div>';
        }
        $discount = $this->part('discount');
        if ($discount !== '') $scene .= '<div class="hyw-scene-layer hyw-scene-sticker" style="--z:200px;--depth:1.4">' . $discount . '</div>';
        $scene .= '<span class="hyw-scene-shadow"></span></div></div>';
        return $this->decor('<div class="hyw-hero-decor" aria-hidden="true"><span class="hyw-glow g1"></span><span class="hyw-glow g2"></span></div>')
            . '<div class="hyw-hero-inner hyw-hero-cols"><div class="hyw-hero-copy">' . $this->parts(['badge', 'subtitle', 'title', 'desc', 'features', 'actions', 'rating', 'counters']) . '</div>' . $scene . '</div>';
    }

    /** 2. Split Screen: two full-height panes with their own backgrounds. */
    private function layout_split() {
        $floats = $this->floats(1);
        $pane = '<div class="hyw-split-pane hyw-split-media">' . $this->main_media();
        if ($floats) $pane .= '<div class="hyw-hero-float hyw-split-inset">' . $floats[0] . '</div>';
        $discount = $this->part('discount');
        if ($discount !== '') $pane .= '<div class="hyw-split-sticker">' . $discount . '</div>';
        $pane .= '</div>';
        return '<div class="hyw-split-pane hyw-split-copy">' . $this->decor('<span class="hyw-split-mark" aria-hidden="true"></span>') . '<div class="hyw-hero-copy">' . $this->parts(['badge', 'subtitle', 'title', 'desc', 'features', 'actions', 'rating', 'counters']) . '</div></div>' . $pane;
    }

    /** 3. Fullscreen Visual: backdrop media, scrim, centered headline, bottom bar. */
    private function layout_fullscreen() {
        $out = '<div class="hyw-hero-backdrop" data-depth="0.25">' . $this->main_media() . '</div>';
        if ($this->shown('show_scrim')) $out .= '<div class="hyw-hero-scrim" aria-hidden="true"></div>';
        $out .= $this->decor('<div class="hyw-hero-decor" aria-hidden="true"><span class="hyw-frame-line l1"></span><span class="hyw-frame-line l2"></span></div>');
        $out .= '<div class="hyw-hero-inner"><div class="hyw-hero-copy">' . $this->parts(['badge', 'subtitle', 'title', 'desc', 'actions', 'rating', 'features']) . '</div></div>';
        $bottom = $this->part('counters') . $this->part('discount');
        $cue = $this->shown('show_scroll_cue') ? '<span class="hyw-scroll-cue" aria-hidden="true"><i></i></span>' : '';
        if ($bottom !== '' || $cue !== '') $out .= '<div class="hyw-hero-bottom">' . $bottom . $cue . '</div>';
        return $out;
    }

    /** 4. Glassmorphism: gradient blobs behind a frosted card, art with glass chips. */
    private function layout_glass() {
        $floats = $this->floats(2);
        $out = '<div class="hyw-glass-bg" aria-hidden="true"><span class="hyw-blob b1"></span><span class="hyw-blob b2"></span><span class="hyw-blob b3"></span>' . $this->decor('<span class="hyw-glass-noise"></span>') . '</div>';
        $out .= '<div class="hyw-hero-inner hyw-hero-cols"><div class="hyw-glass-card"><div class="hyw-hero-copy">' . $this->parts(['badge', 'subtitle', 'title', 'desc', 'features', 'actions', 'counters']) . '</div></div>';
        $art = $this->main_media();
        $chips = '';
        $rating = $this->part('rating');
        if ($rating !== '') $chips .= '<div class="hyw-glass-chip chip-1" style="--depth:1.1">' . $rating . '</div>';
        $discount = $this->part('discount');
        if ($discount !== '') $chips .= '<div class="hyw-glass-chip chip-2" style="--depth:1.5">' . $discount . '</div>';
        foreach ($floats as $i => $img) $chips .= '<div class="hyw-glass-chip hyw-hero-float chip-img-' . ($i + 1) . '" style="--depth:' . (0.9 + $i * 0.4) . ';--i:' . $i . '">' . $img . '</div>';
        if ($art !== '' || $chips !== '') $out .= '<div class="hyw-glass-art">' . ($art !== '' ? '<div class="hyw-glass-frame" style="--depth:.5">' . $art . '</div>' : '') . $chips . '</div>';
        return $out . '</div>';
    }

    /** 5. Editorial: masthead rail, oversized headline, asymmetric photo pair, text column. */
    private function layout_editorial() {
        $floats = $this->floats(1);
        $badge = $this->shown('show_badge') ? $this->txt('eyebrow') : '';
        $out = '<div class="hyw-ed-rail" aria-hidden="' . ($badge === '' ? 'true' : 'false') . '"><span class="hyw-hero-badge hyw-ed-kicker">' . esc_html($badge) . '</span>' . $this->decor('<span class="hyw-ed-rule"></span><span class="hyw-ed-issue">№ ' . esc_html(wp_date('y')) . '</span>') . '</div>';
        $out .= '<div class="hyw-ed-head">' . $this->part('title') . $this->part('subtitle') . '</div>';
        $out .= '<div class="hyw-ed-grid">';
        $main = $this->main_media();
        if ($main !== '') $out .= '<figure class="hyw-ed-photo hyw-ed-photo-a">' . $main . $this->part('discount') . '</figure>';
        $out .= '<div class="hyw-ed-column"><div class="hyw-hero-copy">' . $this->parts(['desc', 'features', 'actions', 'rating']) . '</div></div>';
        if ($floats) $out .= '<figure class="hyw-ed-photo hyw-ed-photo-b hyw-hero-float">' . $floats[0] . '</figure>';
        $out .= '</div>';
        $counters = $this->part('counters');
        if ($counters !== '') $out .= '<div class="hyw-ed-foot">' . $counters . '</div>';
        return $out;
    }

    /** 6. Parallax: stacked full-size layers that move at different speeds. */
    private function layout_parallax() {
        $floats = $this->floats(4);
        $out = '<div class="hyw-plx-layer hyw-plx-back" style="--depth:.2">' . $this->main_media() . '</div>';
        if ($this->shown('show_scrim')) $out .= '<div class="hyw-hero-scrim" aria-hidden="true"></div>';
        $out .= $this->decor('<div class="hyw-plx-layer hyw-plx-shapes" style="--depth:.45" aria-hidden="true"><span class="hyw-plx-shape s1"></span><span class="hyw-plx-shape s2"></span><span class="hyw-plx-shape s3"></span></div>');
        foreach ($floats as $i => $img) {
            $out .= '<div class="hyw-plx-layer hyw-plx-float hyw-hero-float f' . ($i + 1) . '" style="--depth:' . (0.6 + $i * 0.22) . ';--i:' . $i . '">' . $img . '</div>';
        }
        $out .= '<div class="hyw-plx-layer hyw-plx-front" style="--depth:0"><div class="hyw-hero-copy">' . $this->parts(['badge', 'subtitle', 'title', 'desc', 'features', 'actions', 'rating', 'counters']) . $this->part('discount') . '</div></div>';
        return $out;
    }

    /** 7. Animated Gradient: moving multi-layer mesh, centered type, framed visual. */
    private function layout_gradient() {
        $out = '<div class="hyw-grad-mesh" aria-hidden="true"><span class="hyw-grad-orb o1"></span><span class="hyw-grad-orb o2"></span><span class="hyw-grad-orb o3"></span><span class="hyw-grad-orb o4"></span></div>';
        $out .= $this->decor('<div class="hyw-grad-grain" aria-hidden="true"></div>');
        $out .= '<div class="hyw-hero-inner hyw-hero-center"><div class="hyw-hero-copy">' . $this->parts(['badge', 'title', 'subtitle', 'desc', 'actions', 'rating', 'features']) . '</div>';
        $main = $this->main_media();
        if ($main !== '') $out .= '<div class="hyw-grad-frame" data-hyw-anim>' . $this->decor('<div class="hyw-grad-bar" aria-hidden="true"><i></i><i></i><i></i></div>') . $main . $this->part('discount') . '</div>';
        $counters = $this->part('counters');
        if ($counters !== '') $out .= $counters;
        return $out . '</div>';
    }

    /** 8. Luxury Commerce: generous whitespace, hairlines, arched feature image, text CTA. */
    private function layout_luxury() {
        $floats = $this->floats(1);
        $out = $this->decor('<span class="hyw-lux-border" aria-hidden="true"></span>');
        $out .= '<div class="hyw-hero-inner hyw-hero-cols"><div class="hyw-lux-copy"><div class="hyw-hero-copy">' . $this->part('badge') . $this->decor('<span class="hyw-lux-rule" aria-hidden="true"></span>') . $this->parts(['title', 'subtitle', 'desc', 'features', 'actions', 'rating', 'counters']) . '</div></div>';
        $main = $this->main_media();
        $out .= '<div class="hyw-lux-art">';
        if ($main !== '') $out .= '<div class="hyw-lux-arch">' . $main . '</div>';
        if ($floats) $out .= '<div class="hyw-lux-inset hyw-hero-float">' . $floats[0] . '</div>';
        $discount = $this->part('discount');
        if ($discount !== '') $out .= '<div class="hyw-lux-seal">' . $discount . '</div>';
        return $out . '</div></div>';
    }

    /** 9. Product Showcase: product stage with gallery thumbs + commerce info column. */
    private function layout_showcase() {
        $floats = $this->floats(4);
        $stage = '<div class="hyw-show-stage">' . $this->decor('<span class="hyw-show-disc" aria-hidden="true"></span>');
        $main = $this->main_media();
        if ($main !== '') $stage .= '<div class="hyw-show-product" style="--depth:.8">' . $main . '</div>';
        $discount = $this->part('discount');
        if ($discount !== '' && !$this->shown('show_price')) $stage .= '<div class="hyw-show-sticker" style="--depth:1.4">' . $discount . '</div>';
        $stage .= '</div>';
        if ($floats) {
            $stage .= '<div class="hyw-show-thumbs">';
            foreach ($floats as $img) $stage .= '<span class="hyw-hero-float hyw-show-thumb">' . $img . '</span>';
            $stage .= '</div>';
        }
        return '<div class="hyw-hero-inner hyw-hero-cols"><div class="hyw-show-art">' . $stage . '</div><div class="hyw-show-info"><div class="hyw-hero-copy">' . $this->parts(['badge', 'subtitle', 'title', 'rating', 'desc', 'price', 'features', 'actions', 'counters']) . '</div></div></div>';
    }

    /** 10. Modern Asymmetric: copy column + staggered image mosaic with floating chips. */
    private function layout_asymmetric() {
        $floats = $this->floats(3);
        $mosaic = '<div class="hyw-asym-mosaic">' . $this->decor('<span class="hyw-asym-blob" aria-hidden="true"></span><span class="hyw-asym-dots" aria-hidden="true"></span>');
        $main = $this->main_media();
        if ($main !== '') $mosaic .= '<div class="hyw-asym-cell c1" style="--depth:.4">' . $main . '</div>';
        foreach ($floats as $i => $img) $mosaic .= '<div class="hyw-asym-cell hyw-hero-float c' . ($i + 2) . '" style="--depth:' . (0.8 + $i * 0.3) . ';--i:' . $i . '">' . $img . '</div>';
        $rating = $this->part('rating');
        if ($rating !== '') $mosaic .= '<div class="hyw-asym-chip chip-rating" style="--depth:1.3">' . $rating . '</div>';
        $discount = $this->part('discount');
        if ($discount !== '') $mosaic .= '<div class="hyw-asym-chip chip-discount" style="--depth:1.6">' . $discount . '</div>';
        $mosaic .= '</div>';
        $out = '<div class="hyw-hero-inner hyw-hero-cols"><div class="hyw-asym-copy"><div class="hyw-hero-copy">' . $this->parts(['badge', 'subtitle', 'title', 'desc', 'features', 'actions']) . '</div></div>' . $mosaic . '</div>';
        $counters = $this->part('counters');
        if ($counters !== '') $out .= '<div class="hyw-asym-stats">' . $counters . '</div>';
        return $out;
    }
}
