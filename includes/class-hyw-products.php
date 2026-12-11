<?php
if (!defined('ABSPATH')) exit;

use Elementor\Controls_Manager as HYW_CM;

/**
 * Product widgets (sale / latest / featured / bestselling / top rated).
 * One class, ten structurally different layouts, thirteen skins.
 */
class HYW_Products_Widget extends HYW_Widget_Base {
    protected $mode = 'latest';

    public function get_name() { return 'hyw-' . $this->mode . '-products'; }

    public function get_title() {
        $titles = [
            'sale' => __('محصولات تخفیف‌دار (هوشیار)', 'hooshyar-woo-elements'),
            'latest' => __('جدیدترین محصولات (هوشیار)', 'hooshyar-woo-elements'),
            'featured' => __('محصولات ویژه (هوشیار)', 'hooshyar-woo-elements'),
            'bestselling' => __('پرفروش‌ترین محصولات (هوشیار)', 'hooshyar-woo-elements'),
            'toprated' => __('محصولات برتر (هوشیار)', 'hooshyar-woo-elements'),
        ];
        return $titles[$this->mode] ?? __('محصولات ووکامرس', 'hooshyar-woo-elements');
    }

    public function get_icon() { return $this->mode === 'sale' ? 'eicon-price-list' : 'eicon-products'; }

    protected function register_controls() {
        /* ---------------- Content ---------------- */
        $this->start_controls_section('content', ['label' => __('محتوا (Content)', 'hooshyar-woo-elements')]);
        $this->add_heading_controls();
        $this->add_control('source_note', ['type' => HYW_CM::RAW_HTML, 'content_classes' => 'elementor-descriptor', 'raw' => $this->mode === 'sale'
            ? esc_html__('فقط محصولات دارای قیمت تخفیف فعال ووکامرس دریافت می‌شوند.', 'hooshyar-woo-elements')
            : esc_html__('محصولات مطابق تنظیمات بخش «کوئری» دریافت می‌شوند.', 'hooshyar-woo-elements')]);
        $this->end_controls_section();

        /* ---------------- Layout ---------------- */
        $this->start_controls_section('layout_section', ['label' => __('چیدمان (Layout)', 'hooshyar-woo-elements')]);
        $this->add_control('layout', ['label' => __('حالت نمایش', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => self::get_layout_options(), 'default' => 'grid']);
        $this->add_control('skin', ['label' => __('پوسته طراحی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => self::get_skin_options(), 'default' => 'modern']);
        $this->c_switch('carousel_enable', __('تبدیل به کاروسل', 'hooshyar-woo-elements'), '', ['condition' => ['layout' => ['grid', '3d_cards']], 'description' => __('کارت‌های همین چیدمان داخل کاروسل قرار می‌گیرند. تنظیمات در بخش «کاروسل» است.', 'hooshyar-woo-elements')]);
        $this->add_responsive_control('columns', ['label' => __('تعداد ستون', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6'], 'default' => '4', 'tablet_default' => '3', 'mobile_default' => '2',
            'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-cols:{{VALUE}};'], 'condition' => ['layout' => ['grid', 'masonry', 'asymmetric', '3d_cards', 'compact_list']]]);
        $this->c_size('hscroll_item_width', __('عرض هر کارت در پیمایش افقی', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-widget' => '--hyw-hscroll-item:{{SIZE}}{{UNIT}};'], [140, 520], ['px', '%'], ['condition' => ['layout' => 'horizontal_scroll']]);
        $this->add_control('image_ratio', ['label' => __('نسبت تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => [
            '' => __('پیش‌فرض چیدمان', 'hooshyar-woo-elements'), '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '2/3' => '2:3', '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9', 'auto' => __('ابعاد اصلی تصویر', 'hooshyar-woo-elements'),
        ], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-ratio:{{VALUE}};']]);
        $this->add_control('image_crop', ['label' => __('نحوه برش تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => [
            '' => __('پیش‌فرض (پر کردن قاب)', 'hooshyar-woo-elements'), 'cover' => __('پر کردن قاب (Cover)', 'hooshyar-woo-elements'), 'contain' => __('نمایش کامل (Contain)', 'hooshyar-woo-elements'), 'fill' => __('کشیدن (Fill)', 'hooshyar-woo-elements'), 'scale-down' => 'Scale Down',
        ], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-fit:{{VALUE}};']]);
        $this->add_control('image_position', ['label' => __('نقطه تمرکز برش', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => [
            '' => __('مرکز', 'hooshyar-woo-elements'), 'top' => __('بالا', 'hooshyar-woo-elements'), 'bottom' => __('پایین', 'hooshyar-woo-elements'), 'left' => __('چپ', 'hooshyar-woo-elements'), 'right' => __('راست', 'hooshyar-woo-elements'),
        ], 'selectors' => ['{{WRAPPER}} .hyw-product-img' => 'object-position:{{VALUE}};']]);
        $this->add_control('image_size', ['label' => __('اندازه فایل تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'woocommerce_thumbnail', 'options' => [
            'woocommerce_thumbnail' => __('کاتالوگ ووکامرس', 'hooshyar-woo-elements'), 'woocommerce_single' => __('تک‌محصول ووکامرس', 'hooshyar-woo-elements'), 'medium' => 'Medium', 'medium_large' => 'Medium Large', 'large' => 'Large', 'full' => 'Full',
        ]]);
        $this->end_controls_section();

        /* ---------------- Query ---------------- */
        $this->start_controls_section('query', ['label' => __('کوئری محصولات (Query)', 'hooshyar-woo-elements')]);
        $this->add_control('categories', ['label' => __('انتخاب دسته‌بندی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::term_options('product_cat'), 'label_block' => true]);
        $this->add_control('tags', ['label' => __('فیلتر برچسب محصول', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::term_options('product_tag'), 'label_block' => true]);
        $this->add_control('include_products', ['label' => __('انتخاب محصولات خاص', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::post_options('product'), 'label_block' => true, 'description' => __('اگر پر شود فقط همین محصولات نمایش داده می‌شوند (۱۰۰ محصول اخیر در فهرست).', 'hooshyar-woo-elements')]);
        $this->add_control('exclude_products', ['label' => __('حذف محصولات خاص', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::post_options('product'), 'label_block' => true]);
        $this->c_switch('featured', __('فقط محصولات ویژه', 'hooshyar-woo-elements'), '');
        $this->add_control('stock_status', ['label' => __('وضعیت موجودی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['' => __('همه', 'hooshyar-woo-elements'), 'instock' => __('فقط موجود (حذف ناموجودها)', 'hooshyar-woo-elements'), 'outofstock' => __('فقط ناموجود', 'hooshyar-woo-elements')], 'default' => 'instock']);
        $this->add_control('orderby', ['label' => __('مرتب‌سازی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => [
            '' => __('پیش‌فرض همین ابزارک', 'hooshyar-woo-elements'), 'date' => __('جدیدترین', 'hooshyar-woo-elements'), 'popularity' => __('پرفروش‌ترین', 'hooshyar-woo-elements'),
            'reviews' => __('محبوب‌ترین (بیشترین دیدگاه)', 'hooshyar-woo-elements'), 'discount' => __('بیشترین تخفیف', 'hooshyar-woo-elements'), 'rating' => __('بالاترین امتیاز', 'hooshyar-woo-elements'),
            'price' => __('قیمت', 'hooshyar-woo-elements'), 'title' => __('عنوان', 'hooshyar-woo-elements'), 'menu_order' => __('ترتیب دلخواه (ترتیب منوی محصول)', 'hooshyar-woo-elements'),
            'include' => __('ترتیب دلخواه (همان ترتیب «محصولات خاص»)', 'hooshyar-woo-elements'), 'rand' => __('تصادفی', 'hooshyar-woo-elements'),
        ]]);
        $this->add_control('order', ['label' => __('جهت مرتب‌سازی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'DESC', 'options' => ['DESC' => __('نزولی', 'hooshyar-woo-elements'), 'ASC' => __('صعودی', 'hooshyar-woo-elements')], 'condition' => ['orderby!' => ['menu_order', 'rand']]]);
        $this->add_control('total_limit', ['label' => __('حداکثر تعداد کل محصولات', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 0, 'max' => 500, 'default' => 0, 'description' => __('صفر یعنی بدون سقف. با «بارگذاری بیشتر» از این تعداد بیشتر نمایش داده نمی‌شود.', 'hooshyar-woo-elements')]);
        $this->add_control('limit_desktop', ['label' => __('تعداد در هر صفحه (دسکتاپ)', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 48, 'default' => 8]);
        $this->add_control('limit_mobile', ['label' => __('تعداد در هر صفحه (موبایل)', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 24, 'default' => 4]);
        $this->add_control('load_mode', ['label' => __('بارگذاری بیشتر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['button' => __('دکمه بارگذاری بیشتر', 'hooshyar-woo-elements'), 'scroll' => __('اسکرول خودکار', 'hooshyar-woo-elements'), 'none' => __('غیرفعال', 'hooshyar-woo-elements')], 'default' => 'button', 'description' => __('در چیدمان‌های کاروسل و اسلایدر استفاده نمی‌شود.', 'hooshyar-woo-elements')]);
        $this->add_control('load_amount', ['label' => __('تعداد در هر بار بارگذاری', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 24, 'default' => 4, 'condition' => ['load_mode!' => 'none']]);
        $this->add_control('load_text', ['label' => __('متن دکمه', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('بارگذاری محصولات بیشتر', 'hooshyar-woo-elements'), 'condition' => ['load_mode' => 'button']]);
        $this->end_controls_section();

        /* ---------------- Elements ---------------- */
        $this->start_controls_section('elements', ['label' => __('اجزای کارت (Elements)', 'hooshyar-woo-elements')]);
        $elements = [
            'show_image' => [__('تصویر محصول', 'hooshyar-woo-elements'), 'yes'],
            'show_title' => [__('عنوان محصول', 'hooshyar-woo-elements'), 'yes'],
            'show_excerpt' => [__('توضیحات کوتاه', 'hooshyar-woo-elements'), ''],
            'show_regular_price' => [__('قیمت اصلی', 'hooshyar-woo-elements'), 'yes'],
            'show_sale_price' => [__('قیمت تخفیف‌خورده', 'hooshyar-woo-elements'), 'yes'],
            'show_discount_percent' => [__('درصد تخفیف (کنار قیمت)', 'hooshyar-woo-elements'), ''],
            'show_discount_badge' => [__('برچسب تخفیف (روی تصویر)', 'hooshyar-woo-elements'), 'yes'],
            'show_rating' => [__('امتیاز و ستاره‌ها', 'hooshyar-woo-elements'), ''],
            'show_stock' => [__('وضعیت موجودی', 'hooshyar-woo-elements'), ''],
            'show_countdown' => [__('شمارشگر پایان تخفیف', 'hooshyar-woo-elements'), 'yes'],
            'show_add_to_cart' => [__('دکمه افزودن به سبد خرید', 'hooshyar-woo-elements'), 'yes'],
            'show_wishlist' => [__('دکمه علاقه‌مندی', 'hooshyar-woo-elements'), 'yes'],
            'show_featured_badge' => [__('نشان محصول ویژه', 'hooshyar-woo-elements'), ''],
            'show_attributes' => [__('ویژگی‌های محصول (فهرست مشخصات)', 'hooshyar-woo-elements'), ''],
            'show_custom_label' => [__('برچسب سفارشی', 'hooshyar-woo-elements'), ''],
        ];
        foreach ($elements as $id => $element) $this->c_switch($id, $element[0], $element[1]);
        $this->add_control('custom_label_text', ['label' => __('متن برچسب سفارشی', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('جدید', 'hooshyar-woo-elements'), 'condition' => ['show_custom_label' => 'yes']]);
        $this->add_control('excerpt_words', ['label' => __('تعداد کلمات توضیح کوتاه', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 3, 'max' => 60, 'default' => 14, 'condition' => ['show_excerpt' => 'yes']]);
        $this->add_control('attributes_limit', ['label' => __('حداکثر تعداد ویژگی نمایشی', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 6, 'default' => 2, 'condition' => ['show_attributes' => 'yes']]);
        $this->c_switch('hover_image', __('تغییر تصویر با Hover (تصویر اول گالری محصول)', 'hooshyar-woo-elements'), 'yes', ['condition' => ['show_image' => 'yes']]);
        $this->c_heading('elements_buy_heading', __('خرید از روی کارت', 'hooshyar-woo-elements'));
        $this->c_switch('show_variations', __('انتخاب ویژگی محصول متغیر روی کارت', 'hooshyar-woo-elements'), 'yes', ['condition' => ['show_add_to_cart' => 'yes']]);
        $this->c_switch('show_stock_qty', __('نمایش تعداد موجودی انبار پس از انتخاب ویژگی', 'hooshyar-woo-elements'), 'yes', ['condition' => ['show_add_to_cart' => 'yes', 'show_variations' => 'yes'], 'description' => __('با انتخاب ویژگی (مثلاً سایز)، تعداد موجودی همان متغیر زیر دکمه خرید نوشته می‌شود. متغیرهای ناموجود در فهرست قابل انتخاب نیستند.', 'hooshyar-woo-elements')]);
        $this->c_switch('show_quantity', __('کنترل تعداد', 'hooshyar-woo-elements'), 'yes', ['condition' => ['show_add_to_cart' => 'yes']]);
        $this->c_switch('show_cart_text', __('نمایش متن دکمه خرید', 'hooshyar-woo-elements'), 'yes', ['condition' => ['show_add_to_cart' => 'yes'], 'description' => __('خاموش = فقط آیکون سبد، درست وسط دکمه. اگر متن در دکمه جا نشود (مثلاً در موبایل) هم خودکار فقط آیکون می‌ماند.', 'hooshyar-woo-elements')]);
        $this->add_control('cart_text', ['label' => __('متن دکمه خرید', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('افزودن به سبد', 'hooshyar-woo-elements'), 'condition' => ['show_add_to_cart' => 'yes', 'show_cart_text' => 'yes']]);
        $this->add_control('cart_effect', ['label' => __('افکت افزودن به سبد خرید', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'theme', 'options' => [
            'theme' => __('از قالب (دکمه و رویدادهای استاندارد ووکامرس)', 'hooshyar-woo-elements'),
            'plugin' => __('افکت خود افزونه (پیام زیر کارت و دکمه سبز)', 'hooshyar-woo-elements'),
        ], 'condition' => ['show_add_to_cart' => 'yes'], 'description' => __('در حالت «از قالب» محصول با همان دکمه استاندارد ووکامرس اضافه می‌شود تا افکت قالب شما (باز شدن سبد، پرواز تصویر، پیام و…) اجرا شود.', 'hooshyar-woo-elements')]);
        $this->add_control('after_add', ['label' => __('پس از افزودن به سبد خرید', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'cart', 'options' => [
            'cart' => __('رفتن به صفحه سبد خرید', 'hooshyar-woo-elements'),
            'checkout' => __('رفتن به صفحه تسویه حساب', 'hooshyar-woo-elements'),
            'stay' => __('ماندن در همین صفحه', 'hooshyar-woo-elements'),
            'wc' => __('طبق تنظیم ووکامرس', 'hooshyar-woo-elements'),
        ], 'condition' => ['show_add_to_cart' => 'yes'], 'description' => __('«طبق تنظیم ووکامرس» یعنی گزینه «انتقال به سبد خرید پس از افزودن موفق» در ووکامرس ← پیکربندی ← محصولات.', 'hooshyar-woo-elements')]);
        $this->c_switch('show_sale_timer', __('تایمر تخفیف فعال باشد', 'hooshyar-woo-elements'), 'yes', ['condition' => ['show_countdown' => 'yes']]);
        $this->add_control('sale_end_override', ['label' => __('زمان پایان کمپین', 'hooshyar-woo-elements'), 'type' => HYW_CM::DATE_TIME, 'default' => '', 'condition' => ['show_countdown' => 'yes'], 'description' => __('برای محصولاتی که زمان پایان تخفیف ندارند، این زمان (به وقت سایت) در تایمر استفاده می‌شود.', 'hooshyar-woo-elements')]);
        $this->end_controls_section();

        /* ---------------- Carousel + Animation ---------------- */
        $this->register_carousel_controls($this->carousel_conditions());
        $this->register_animation_section();

        /* ---------------- Style ---------------- */
        $this->register_common_style_controls();
        $this->register_product_style_controls();
        $this->register_carousel_style_controls($this->carousel_conditions());
    }

    /** Independent style section for every card element. */
    protected function register_product_style_controls() {
        $w = '{{WRAPPER}} ';
        $this->style_block('p_image', __('تصویر محصول', 'hooshyar-woo-elements'), '.hyw-product-image, {{WRAPPER}} .hyw-tile-media, {{WRAPPER}} .hyw-showcase-media, {{WRAPPER}} .hyw-editorial-figure, {{WRAPPER}} .hyw-tilt-media', ['bg', 'radius', 'padding'], ['condition' => ['show_image' => 'yes'], 'extra' => function () use ($w) {
            $this->add_group_control(\Elementor\Group_Control_Css_Filter::get_type(), ['name' => 'p_image_filter', 'selector' => $w . '.hyw-product-img']);
            $this->add_control('p_image_hover_scale', ['label' => __('بزرگ‌نمایی هنگام Hover', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'range' => ['px' => ['min' => 1, 'max' => 1.4, 'step' => 0.01]], 'selectors' => [$w . '.hyw-widget' => '--hyw-img-zoom:{{SIZE}};']]);
        }]);
        $this->style_block('p_title', __('عنوان محصول', 'hooshyar-woo-elements'), '.hyw-product-name', ['color', 'margin'], ['condition' => ['show_title' => 'yes'], 'extra' => function () use ($w) {
            $this->c_color('p_title_hover', __('رنگ در Hover', 'hooshyar-woo-elements'), [$w . '.hyw-product-name:hover' => 'color:{{VALUE}};']);
            $this->c_typo('hyw_product_name_typography', $w . '.hyw-product-name');
            $this->add_control('p_title_lines', ['label' => __('حداکثر تعداد خط', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 5, 'selectors' => [$w . '.hyw-widget' => '--hyw-title-lines:{{VALUE}};']]);
        }]);
        $this->style_block('p_excerpt', __('توضیحات کوتاه', 'hooshyar-woo-elements'), '.hyw-product-excerpt', ['color', 'typo', 'margin'], ['condition' => ['show_excerpt' => 'yes']]);
        $this->style_block('p_regular', __('قیمت اصلی', 'hooshyar-woo-elements'), '.hyw-price del, {{WRAPPER}} .hyw-price.is-regular, {{WRAPPER}} .hyw-price-regular-only', ['color', 'typo'], ['condition' => ['show_regular_price' => 'yes'], 'extra' => function () use ($w) {
            $this->c_typo('hyw_product_price_typography', $w . '.hyw-price', __('تایپوگرافی کلی قیمت (سازگاری با نسخه ۱)', 'hooshyar-woo-elements'));
        }]);
        $this->style_block('p_sale', __('قیمت تخفیف‌خورده', 'hooshyar-woo-elements'), '.hyw-price ins, {{WRAPPER}} .hyw-price-sale-only', ['color', 'typo'], ['condition' => ['show_sale_price' => 'yes']]);
        $this->style_block('p_percent', __('درصد تخفیف', 'hooshyar-woo-elements'), '.hyw-discount-percent', ['color', 'bg', 'typo', 'radius', 'padding'], ['condition' => ['show_discount_percent' => 'yes']]);
        $this->style_block('p_badge', __('برچسب تخفیف', 'hooshyar-woo-elements'), '.hyw-badge', ['color', 'bg', 'typo', 'border', 'radius', 'padding'], ['condition' => ['show_discount_badge' => 'yes']]);
        $this->style_block('p_rating', __('امتیاز و ستاره‌ها', 'hooshyar-woo-elements'), '.hyw-rating', ['color', 'typo', 'margin'], ['condition' => ['show_rating' => 'yes'], 'extra' => function () use ($w) {
            $this->c_color('p_star_color', __('رنگ ستاره پر', 'hooshyar-woo-elements'), [$w . '.hyw-widget' => '--hyw-star:{{VALUE}};']);
            $this->c_color('p_star_empty', __('رنگ ستاره خالی', 'hooshyar-woo-elements'), [$w . '.hyw-widget' => '--hyw-star-empty:{{VALUE}};']);
            $this->c_size('p_star_size', __('اندازه ستاره', 'hooshyar-woo-elements'), [$w . '.hyw-stars' => 'font-size:{{SIZE}}{{UNIT}};'], [8, 40]);
        }]);
        $this->style_block('p_stock', __('وضعیت موجودی', 'hooshyar-woo-elements'), '.hyw-stock', ['typo', 'radius', 'padding'], ['condition' => ['show_stock' => 'yes'], 'extra' => function () use ($w) {
            $this->c_color('p_stock_in', __('رنگ «موجود»', 'hooshyar-woo-elements'), [$w . '.hyw-stock.is-instock' => 'color:{{VALUE}};']);
            $this->c_color('p_stock_low', __('رنگ «رو به اتمام / پیش‌سفارش»', 'hooshyar-woo-elements'), [$w . '.hyw-stock.is-lowstock, ' . $w . '.hyw-stock.is-onbackorder' => 'color:{{VALUE}};']);
            $this->c_color('p_stock_out', __('رنگ «ناموجود»', 'hooshyar-woo-elements'), [$w . '.hyw-stock.is-outofstock' => 'color:{{VALUE}};']);
        }]);
        $this->style_block('p_timer', __('شمارشگر پایان تخفیف', 'hooshyar-woo-elements'), '.hyw-sale-countdown', ['color', 'bg', 'typo', 'radius', 'padding'], ['condition' => ['show_countdown' => 'yes'], 'extra' => function () use ($w) {
            $this->c_color('p_timer_digits', __('رنگ ارقام', 'hooshyar-woo-elements'), [$w . '.hyw-sale-countdown b' => 'color:{{VALUE}};']);
        }]);
        $this->style_block('p_cart', __('دکمه افزودن به سبد خرید', 'hooshyar-woo-elements'), '.hyw-add-cart, {{WRAPPER}} .hyw-select-options', ['color', 'bg', 'typo', 'border', 'radius'], ['condition' => ['show_add_to_cart' => 'yes'], 'extra' => function () use ($w) {
            $this->c_color('p_cart_color_hover', __('رنگ در Hover', 'hooshyar-woo-elements'), [$w . '.hyw-add-cart:hover, ' . $w . '.hyw-select-options:hover' => 'color:{{VALUE}};']);
            $this->c_color('p_cart_bg_hover', __('پس‌زمینه در Hover', 'hooshyar-woo-elements'), [$w . '.hyw-add-cart:hover, ' . $w . '.hyw-select-options:hover' => 'background-color:{{VALUE}};opacity:1;']);
            $this->c_size('p_cart_size', __('ارتفاع دکمه و کنترل تعداد', 'hooshyar-woo-elements'), [$w . '.hyw-widget' => '--hyw-control-h:{{SIZE}}{{UNIT}};'], [26, 64]);
            $this->c_color('p_qty_color', __('رنگ کنترل تعداد', 'hooshyar-woo-elements'), [$w . '.hyw-qty, ' . $w . '.hyw-qty button, ' . $w . '.hyw-qty input' => 'color:{{VALUE}};']);
            $this->c_color('p_qty_bg', __('پس‌زمینه کنترل تعداد', 'hooshyar-woo-elements'), [$w . '.hyw-qty' => 'background-color:{{VALUE}};']);
            $this->c_color('p_qty_border', __('حاشیه کنترل تعداد', 'hooshyar-woo-elements'), [$w . '.hyw-qty' => 'border-color:{{VALUE}};']);
        }]);
        $this->style_block('p_fav', __('دکمه علاقه‌مندی', 'hooshyar-woo-elements'), '.hyw-fav', ['color', 'bg', 'border', 'radius'], ['condition' => ['show_wishlist' => 'yes'], 'extra' => function () use ($w) {
            $this->c_color('p_fav_active', __('رنگ حالت فعال', 'hooshyar-woo-elements'), [$w . '.hyw-fav.is-active' => 'color:{{VALUE}};']);
            $this->c_size('p_fav_size', __('اندازه دکمه', 'hooshyar-woo-elements'), [$w . '.hyw-fav' => 'width:{{SIZE}}{{UNIT}};height:{{SIZE}}{{UNIT}};'], [20, 64]);
        }]);
        $this->style_block('p_featured', __('نشان محصول ویژه', 'hooshyar-woo-elements'), '.hyw-featured-badge', ['color', 'bg', 'typo', 'border', 'radius', 'padding'], ['condition' => ['show_featured_badge' => 'yes']]);
        $this->style_block('p_attrs', __('ویژگی‌های محصول', 'hooshyar-woo-elements'), '.hyw-attr-list, {{WRAPPER}} .hyw-attribute', ['color', 'typo'], ['extra' => function () use ($w) {
            $this->c_color('p_attr_bg', __('پس‌زمینه', 'hooshyar-woo-elements'), [$w . '.hyw-attr-list li, ' . $w . '.hyw-attribute' => 'background-color:{{VALUE}};']);
            $this->c_color('p_attr_border', __('رنگ حاشیه', 'hooshyar-woo-elements'), [$w . '.hyw-attr-list li, ' . $w . '.hyw-attribute' => 'border-color:{{VALUE}};']);
            $this->c_size('p_attr_radius', __('گردی گوشه‌ها', 'hooshyar-woo-elements'), [$w . '.hyw-attr-list li, ' . $w . '.hyw-attribute' => 'border-radius:{{SIZE}}{{UNIT}};'], [0, 30]);
        }]);
        $this->style_block('p_label', __('برچسب سفارشی', 'hooshyar-woo-elements'), '.hyw-custom-label', ['color', 'bg', 'typo', 'border', 'radius', 'padding'], ['condition' => ['show_custom_label' => 'yes']]);
        $this->style_block('p_more', __('دکمه بارگذاری بیشتر', 'hooshyar-woo-elements'), '.hyw-load-more', ['color', 'bg', 'typo', 'border', 'radius', 'padding'], ['condition' => ['load_mode' => 'button'], 'extra' => function () use ($w) {
            $this->c_color('p_more_color_hover', __('رنگ در Hover', 'hooshyar-woo-elements'), [$w . '.hyw-load-more:hover' => 'color:{{VALUE}};']);
            $this->c_color('p_more_bg_hover', __('پس‌زمینه در Hover', 'hooshyar-woo-elements'), [$w . '.hyw-load-more:hover' => 'background-color:{{VALUE}};']);
        }]);
    }

    protected function render_widget() {
        $s = $this->safe_settings();
        $layout = in_array(($s['layout'] ?? ''), HYW_Helpers::LAYOUTS, true) ? $s['layout'] : 'grid';
        $s['layout'] = $layout;
        $skins = self::get_skin_options();
        $skin = isset($skins[$s['skin'] ?? '']) ? $s['skin'] : 'modern';
        $limit = wp_is_mobile() ? max(1, (int) ($s['limit_mobile'] ?? 4)) : max(1, (int) ($s['limit_desktop'] ?? 8));
        $query_settings = HYW_Helpers::sanitize_product_settings($s);
        $result = HYW_Helpers::query_products($this->mode, $query_settings, 0, $limit);
        $products = $result['products'];
        $is_carousel = $this->uses_carousel($s);

        echo '<div' . $this->wrapper_attrs($s, ['hyw-products-widget', 'hyw-layout-' . $layout, 'hyw-skin-' . $skin]) . ' data-mode="' . esc_attr($this->mode) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributes escaped in wrapper_attrs().
        $fallbacks = [
            'sale' => __('پیشنهادهای ویژه', 'hooshyar-woo-elements'), 'latest' => __('جدیدترین محصولات', 'hooshyar-woo-elements'), 'featured' => __('محصولات ویژه', 'hooshyar-woo-elements'),
            'bestselling' => __('پرفروش‌ترین محصولات', 'hooshyar-woo-elements'), 'toprated' => __('محبوب‌ترین محصولات', 'hooshyar-woo-elements'),
        ];
        $this->render_heading($s, $fallbacks[$this->mode] ?? __('محصولات', 'hooshyar-woo-elements'));
        if (!$products) {
            echo '<div class="hyw-empty">' . esc_html__('محصولی برای نمایش با فیلترهای انتخاب‌شده یافت نشد.', 'hooshyar-woo-elements') . '</div></div>';
            return;
        }
        $this->render_collection($s, count($products), function ($i) use ($products, $query_settings, $layout) {
            HYW_Product_Card::render($products[$i], $query_settings, HYW_Product_Card::template_for($layout, $i));
        });

        $load_mode = $s['load_mode'] ?? 'button';
        if (!$is_carousel && $load_mode !== 'none' && $result['has_more']) {
            $payload = ['mode' => $this->mode, 'settings' => $query_settings, 'offset' => count($products), 'limit' => max(1, (int) ($s['load_amount'] ?? 4)), 'nonce' => wp_create_nonce('hyw_load_products')];
            echo '<script type="application/json" class="hyw-load-config">' . wp_json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>';
            if ($load_mode === 'scroll') {
                echo '<div class="hyw-load-sentinel" aria-hidden="true"></div>';
            } else {
                echo '<div class="hyw-load-wrap"><button type="button" class="hyw-load-more">' . esc_html(($s['load_text'] ?? '') !== '' ? $s['load_text'] : __('بارگذاری محصولات بیشتر', 'hooshyar-woo-elements')) . '</button></div>';
            }
        }
        echo '</div>';
    }
}

class HYW_Sale_Products_Widget extends HYW_Products_Widget { protected $mode = 'sale'; }
class HYW_Latest_Products_Widget extends HYW_Products_Widget { protected $mode = 'latest'; }
class HYW_Featured_Products_Widget extends HYW_Products_Widget { protected $mode = 'featured'; }
class HYW_Bestselling_Products_Widget extends HYW_Products_Widget { protected $mode = 'bestselling'; }
class HYW_Top_Rated_Products_Widget extends HYW_Products_Widget { protected $mode = 'toprated'; }
