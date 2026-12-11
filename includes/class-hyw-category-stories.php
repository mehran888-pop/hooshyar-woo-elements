<?php
if (!defined('ABSPATH')) exit;

use Elementor\Controls_Manager as HYW_CM;

/**
 * Product category stories. The original circular story row is kept as the
 * default layout; ten additional layouts share the collection containers,
 * skins and carousel engine with the product widgets.
 */
class HYW_Category_Stories extends HYW_Widget_Base {
    protected $carousel_defaults = ['slides' => [6, 4, 3], 'gap' => 16, 'autoplay' => 'no', 'loop' => 'no', 'dots' => 'no', 'arrows' => 'yes'];

    public function get_name() { return 'hyw-category-stories'; }
    public function get_title() { return __('استوری دسته‌بندی‌ها (هوشیار)', 'hooshyar-woo-elements'); }
    public function get_icon() { return 'eicon-instagram-post'; }

    protected function register_controls() {
        $this->start_controls_section('content', ['label' => __('محتوا (Content)', 'hooshyar-woo-elements')]);
        $this->add_heading_controls();
        $this->add_control('click_action', ['label' => __('رفتار کلیک', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'story', 'options' => ['story' => __('باز شدن نمایشگر استوری', 'hooshyar-woo-elements'), 'link' => __('رفتن به صفحه دسته‌بندی', 'hooshyar-woo-elements')]]);
        $this->add_control('story_link_text', ['label' => __('متن دکمه مشاهده دسته', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('مشاهده محصولات', 'hooshyar-woo-elements')]);
        $this->c_switch('story_autoplay', __('پخش خودکار استوری‌ها در نمایشگر', 'hooshyar-woo-elements'), '', ['condition' => ['click_action' => 'story']]);
        $this->add_control('story_duration', ['label' => __('مدت هر استوری (ثانیه)', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 2, 'max' => 30, 'default' => 5, 'condition' => ['click_action' => 'story', 'story_autoplay' => 'yes']]);
        $this->add_control('story_products', ['label' => __('تعداد محصول هر دسته در نمایشگر استوری', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 0, 'max' => 30, 'default' => 10, 'condition' => ['click_action' => 'story'],
            'description' => __('با باز شدن استوری هر دسته، همین تعداد از محصولات همان دسته یکی‌یکی نمایش داده می‌شود. عدد ۰ یعنی فقط تصویر خود دسته.', 'hooshyar-woo-elements')]);
        $this->add_control('story_products_source', ['label' => __('کدام محصولات دسته', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'latest', 'options' => [
            'latest' => __('جدیدترین‌ها', 'hooshyar-woo-elements'), 'bestselling' => __('پرفروش‌ترین‌ها', 'hooshyar-woo-elements'), 'sale' => __('تخفیف‌دارها', 'hooshyar-woo-elements'),
            'featured' => __('محصولات ویژه', 'hooshyar-woo-elements'), 'toprated' => __('بالاترین امتیازها', 'hooshyar-woo-elements'), 'rand' => __('تصادفی', 'hooshyar-woo-elements'),
        ], 'condition' => ['click_action' => 'story']]);
        $this->c_switch('story_products_instock', __('فقط محصولات موجود', 'hooshyar-woo-elements'), 'yes', ['condition' => ['click_action' => 'story']]);
        $this->add_control('story_product_text', ['label' => __('متن دکمه محصول در استوری', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('مشاهده و خرید', 'hooshyar-woo-elements'), 'condition' => ['click_action' => 'story']]);
        $this->end_controls_section();

        $this->start_controls_section('layout_section', ['label' => __('چیدمان (Layout)', 'hooshyar-woo-elements')]);
        $this->add_control('layout', ['label' => __('حالت نمایش', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'stories', 'options' => array_merge(['stories' => __('Stories — ردیف استوری دایره‌ای (کلاسیک)', 'hooshyar-woo-elements')], self::get_layout_options())]);
        $this->add_control('skin', ['label' => __('پوسته طراحی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => self::get_skin_options(), 'default' => 'modern', 'condition' => ['layout!' => 'stories']]);
        $this->c_switch('carousel_enable', __('تبدیل به کاروسل', 'hooshyar-woo-elements'), '', ['condition' => ['layout' => ['grid', '3d_cards']]]);
        $this->add_responsive_control('columns', ['label' => __('تعداد ستون', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '8' => '8'], 'default' => '4', 'tablet_default' => '3', 'mobile_default' => '2',
            'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-cols:{{VALUE}};'], 'condition' => ['layout' => ['grid', 'masonry', 'asymmetric', '3d_cards', 'compact_list']]]);
        $this->c_size('hscroll_item_width', __('عرض هر کارت در پیمایش افقی', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-widget' => '--hyw-hscroll-item:{{SIZE}}{{UNIT}};'], [120, 520], ['px', '%'], ['condition' => ['layout' => 'horizontal_scroll']]);
        $this->add_control('story_alignment', ['label' => __('تراز استوری‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::CHOOSE, 'options' => [
            'right' => ['title' => __('راست', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-right'], 'center' => ['title' => __('وسط', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-center'], 'left' => ['title' => __('چپ', 'hooshyar-woo-elements'), 'icon' => 'eicon-text-align-left'],
        ], 'default' => 'center', 'condition' => ['layout' => 'stories'], 'prefix_class' => 'hyw-stories-align-', 'render_type' => 'template',
            'description' => __('کل المان (عنوان و ردیف استوری‌ها) با همین تراز در صفحه قرار می‌گیرد.', 'hooshyar-woo-elements')]); // printed as classes in the markup, not as generated Elementor CSS
        $this->add_control('image_ratio', ['label' => __('نسبت تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => ['' => __('پیش‌فرض چیدمان', 'hooshyar-woo-elements'), '1/1' => '1:1', '4/5' => '4:5', '3/4' => '3:4', '4/3' => '4:3', '16/9' => '16:9'], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-ratio:{{VALUE}};'], 'condition' => ['layout!' => 'stories']]);
        $this->add_control('image_crop', ['label' => __('نحوه برش تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => ['' => __('پر کردن قاب (Cover)', 'hooshyar-woo-elements'), 'contain' => __('نمایش کامل (Contain)', 'hooshyar-woo-elements')], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-fit:{{VALUE}};']]);
        $this->add_control('image_size', ['label' => __('اندازه تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['thumbnail' => __('کوچک', 'hooshyar-woo-elements'), 'medium' => __('متوسط', 'hooshyar-woo-elements'), 'large' => __('بزرگ', 'hooshyar-woo-elements')], 'default' => 'medium']);
        $this->end_controls_section();

        $this->start_controls_section('query', ['label' => __('کوئری دسته‌بندی‌ها (Query)', 'hooshyar-woo-elements')]);
        $this->add_control('category_ids', ['label' => __('انتخاب دسته‌بندی‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::term_options('product_cat'), 'label_block' => true]);
        $this->add_control('limit', ['label' => __('تعداد دسته‌بندی', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 50, 'default' => 12]);
        $this->c_switch('hide_empty', __('عدم نمایش دسته‌های خالی', 'hooshyar-woo-elements'), 'yes');
        $this->c_switch('parents_only', __('فقط دسته‌های اصلی (بدون زیردسته)', 'hooshyar-woo-elements'), '');
        $this->add_control('orderby', ['label' => __('مرتب‌سازی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'name', 'options' => ['name' => __('نام', 'hooshyar-woo-elements'), 'count' => __('تعداد محصول', 'hooshyar-woo-elements'), 'menu_order' => __('ترتیب دلخواه ووکامرس', 'hooshyar-woo-elements'), 'include' => __('همان ترتیب انتخاب', 'hooshyar-woo-elements'), 'id' => __('جدیدترین دسته', 'hooshyar-woo-elements')]]);
        $this->add_control('order', ['label' => __('جهت مرتب‌سازی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'ASC', 'options' => ['ASC' => __('صعودی', 'hooshyar-woo-elements'), 'DESC' => __('نزولی', 'hooshyar-woo-elements')]]);
        $this->end_controls_section();

        $this->start_controls_section('elements', ['label' => __('اجزا (Elements)', 'hooshyar-woo-elements')]);
        $this->c_switch('show_image', __('تصویر دسته', 'hooshyar-woo-elements'), 'yes');
        $this->c_switch('show_title', __('عنوان دسته', 'hooshyar-woo-elements'), 'yes');
        $this->c_switch('show_count', __('تعداد محصولات', 'hooshyar-woo-elements'), '');
        $this->c_switch('show_description', __('توضیح دسته', 'hooshyar-woo-elements'), '', ['condition' => ['layout!' => 'stories']]);
        $this->c_switch('show_button', __('دکمه مشاهده', 'hooshyar-woo-elements'), 'yes', ['condition' => ['layout!' => 'stories']]);
        $this->end_controls_section();

        $this->register_carousel_controls($this->carousel_conditions());
        $this->register_animation_section();

        $this->start_controls_section('story_style', ['label' => __('استوری دایره‌ای', 'hooshyar-woo-elements'), 'tab' => HYW_CM::TAB_STYLE, 'condition' => ['layout' => 'stories']]);
        $this->add_responsive_control('story_size', ['label' => __('قطر استوری', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 48, 'max' => 160]], 'selectors' => ['{{WRAPPER}} .hyw-story-thumb' => 'width:{{SIZE}}{{UNIT}};height:{{SIZE}}{{UNIT}};', '{{WRAPPER}} .hyw-stories .hyw-story' => 'width:calc({{SIZE}}{{UNIT}} + 16px);flex-basis:calc({{SIZE}}{{UNIT}} + 16px);']]);
        $this->add_control('story_radius', ['label' => __('گردی تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['%', 'px'], 'range' => ['%' => ['min' => 0, 'max' => 50], 'px' => ['min' => 0, 'max' => 40]], 'selectors' => ['{{WRAPPER}} .hyw-story-thumb, {{WRAPPER}} .hyw-story-thumb img' => 'border-radius:{{SIZE}}{{UNIT}};']]);
        $this->c_color('story_ring', __('رنگ حلقه استوری', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-story-thumb' => 'border-color:{{VALUE}};']);
        $this->c_size('story_ring_width', __('ضخامت حلقه', 'hooshyar-woo-elements'), ['{{WRAPPER}} .hyw-story-thumb' => 'border-width:{{SIZE}}{{UNIT}};'], [0, 8]);
        $this->add_responsive_control('story_gap', ['label' => __('فاصله استوری‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::SLIDER, 'size_units' => ['px'], 'range' => ['px' => ['min' => 0, 'max' => 40]], 'selectors' => ['{{WRAPPER}} .hyw-stories' => 'gap:{{SIZE}}{{UNIT}};']]);
        $this->end_controls_section();

        $this->register_common_style_controls();
        $this->style_block('c_image', __('تصویر دسته', 'hooshyar-woo-elements'), '.hyw-cat-media', ['bg', 'radius'], ['condition' => ['layout!' => 'stories']]);
        $this->style_block('c_title', __('عنوان دسته', 'hooshyar-woo-elements'), '.hyw-cat-name, {{WRAPPER}} .hyw-story-title', ['color', 'typo', 'margin']);
        $this->style_block('c_count', __('تعداد محصولات', 'hooshyar-woo-elements'), '.hyw-cat-count', ['color', 'bg', 'typo', 'radius', 'padding'], ['condition' => ['show_count' => 'yes']]);
        $this->style_block('c_desc', __('توضیح دسته', 'hooshyar-woo-elements'), '.hyw-cat-desc', ['color', 'typo'], ['condition' => ['show_description' => 'yes', 'layout!' => 'stories']]);
        $this->style_block('c_btn', __('دکمه مشاهده', 'hooshyar-woo-elements'), '.hyw-cat-btn', ['color', 'bg', 'typo', 'border', 'radius', 'padding'], ['condition' => ['show_button' => 'yes', 'layout!' => 'stories']]);
        $this->register_carousel_style_controls($this->carousel_conditions());
    }

    private function template_for($layout, $index) {
        switch ($layout) {
            case 'stories': return 'circle';
            case 'asymmetric': return ($index % 5 === 0) ? 'tile' : 'stack';
            case 'masonry': return 'tile';
            case 'slider': return 'showcase';
            case '3d_cards': return 'tilt';
            case 'featured': return $index === 0 ? 'showcase' : 'row';
            case 'editorial': return 'editorial';
            case 'compact_list': return 'row';
            default: return 'stack';
        }
    }

    protected function render_widget() {
        $s = $this->safe_settings();
        $layouts = array_merge(['stories'], HYW_Helpers::LAYOUTS);
        $layout = in_array(($s['layout'] ?? ''), $layouts, true) ? $s['layout'] : 'stories';
        $s['layout'] = $layout;
        $orderby = in_array(($s['orderby'] ?? ''), ['name', 'count', 'menu_order', 'include', 'id'], true) ? $s['orderby'] : 'name';
        $args = ['taxonomy' => 'product_cat', 'hide_empty' => $this->on($s, 'hide_empty'), 'number' => max(1, (int) ($s['limit'] ?? 12)), 'orderby' => $orderby, 'order' => (($s['order'] ?? 'ASC') === 'DESC') ? 'DESC' : 'ASC'];
        $include = HYW_Helpers::ids($s['category_ids'] ?? []);
        if ($include) $args['include'] = $include;
        elseif ($orderby === 'include') $args['orderby'] = 'name';
        if ($this->on($s, 'parents_only', '') && !$include) $args['parent'] = 0;
        $terms = get_terms($args);
        if (is_wp_error($terms) || empty($terms)) {
            echo '<div class="hyw-widget hyw-empty">' . esc_html__('دسته‌بندی‌ای برای نمایش وجود ندارد.', 'hooshyar-woo-elements') . '</div>';
            return;
        }
        $terms = array_values($terms);
        $is_story = ($s['click_action'] ?? 'story') !== 'link';
        $link_text = (string) ($s['story_link_text'] ?? '');
        if ($link_text === '') $link_text = __('مشاهده محصولات', 'hooshyar-woo-elements');
        $size = in_array(($s['image_size'] ?? ''), ['thumbnail', 'medium', 'large'], true) ? $s['image_size'] : 'medium';
        $skins = self::get_skin_options();
        $skin = isset($skins[$s['skin'] ?? '']) ? $s['skin'] : 'modern';

        $per_story = isset($s['story_products']) && $s['story_products'] !== '' && $s['story_products'] !== null ? max(0, min(30, (int) $s['story_products'])) : 10;
        $source = in_array(($s['story_products_source'] ?? ''), ['latest', 'bestselling', 'sale', 'featured', 'toprated', 'rand'], true) ? $s['story_products_source'] : 'latest';
        $instock = $this->on($s, 'story_products_instock');
        $product_text = (string) ($s['story_product_text'] ?? '');
        if ($product_text === '') $product_text = __('مشاهده و خرید', 'hooshyar-woo-elements');

        $items = [];
        $stories = [];
        foreach ($terms as $term) {
            $thumb_id = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
            $url = get_term_link($term);
            if (is_wp_error($url)) $url = '';
            $items[] = ['term' => $term, 'thumb_id' => $thumb_id, 'url' => $url];
            $big = $thumb_id ? wp_get_attachment_image_url($thumb_id, 'large') : '';
            $story = ['title' => $term->name, 'image' => $big ? $big : wc_placeholder_img_src('woocommerce_single'), 'url' => $url, 'count' => (int) $term->count];
            if ($is_story && $per_story > 0) $story['products'] = $this->story_products((int) $term->term_id, $per_story, $source, $instock);
            $stories[] = $story;
        }

        $classes = ['hyw-story-widget', 'hyw-layout-' . $layout];
        if ($layout !== 'stories') $classes[] = 'hyw-skin-' . $skin;
        $align = $this->story_align($s);
        if ($layout === 'stories') $classes[] = 'hyw-align-' . $align; // the section heading follows the row
        echo '<div' . $this->wrapper_attrs($s, $classes) . ' data-story-link-text="' . esc_attr($link_text) . '" data-story-product-text="' . esc_attr($product_text) . '" data-story-autoplay="' . ($this->on($s, 'story_autoplay', '') ? max(2, (int) ($s['story_duration'] ?? 5)) : 0) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        $this->render_heading($s, __('دسته‌بندی‌های محبوب', 'hooshyar-woo-elements'));

        $render_item = function ($i) use ($items, $s, $layout, $is_story, $link_text, $size) {
            $this->render_item($items[$i], $i, $this->template_for($layout, $i), $s, $is_story, $link_text, $size);
        };
        if ($layout === 'stories') {
            // The alignment is written three ways on purpose (class, inline style, wrapper class from the control),
            // so it survives a stale stylesheet, a stale cached page and a theme that restyles buttons.
            $inline = $align === 'center' ? ' style="justify-content:safe center"' : ($align === 'end' ? ' style="justify-content:safe flex-end"' : '');
            echo '<div class="hyw-stories hyw-stories--' . $align . '"' . $inline . ' role="list" aria-label="' . esc_attr__('استوری دسته‌بندی محصولات', 'hooshyar-woo-elements') . '">';
            for ($i = 0; $i < count($items); $i++) $render_item($i);
            echo '</div>';
        } else {
            $this->render_collection($s, count($items), $render_item, ' data-hyw-items');
        }
        if ($is_story) {
            echo '<script type="application/json" class="hyw-story-data">' . wp_json_encode($stories, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
        }
        echo '</div>';
    }

    /**
     * Alignment of the stories row as a class of our own markup: start | center | end.
     * It is deliberately not left to Elementor's generated page CSS, so the row looks the same on the
     * live page as in the editor even when that CSS file is stale, cached or not loaded at all.
     */
    private function story_align($s) {
        $align = isset($s['story_alignment']) && is_string($s['story_alignment']) ? $s['story_alignment'] : 'center';
        if ($align === 'flex-start' || $align === 'start') return 'start';
        if ($align === 'flex-end' || $align === 'end') return 'end';
        if ($align === 'right') return is_rtl() ? 'start' : 'end';
        if ($align === 'left') return is_rtl() ? 'end' : 'start';
        return 'center';
    }

    /**
     * Products shown inside one category story: [{id, t: title, i: image, u: url, p: price html, d: discount %, o: out of stock}].
     * Only the list of IDs is cached (it is the expensive query, one per category); titles, prices and
     * stock are read fresh, so nothing a visitor sees is older than the page itself.
     */
    private function story_products($term_id, $count, $source, $instock) {
        if (!function_exists('wc_get_product') || !class_exists('HYW_Helpers')) return [];
        $version = class_exists('WC_Cache_Helper') ? WC_Cache_Helper::get_transient_version('product') : '0';
        $key = 'hyw_story_' . md5(implode('|', [$term_id, $count, $source, $instock ? 1 : 0, $version, get_locale()]));
        $ids = $source === 'rand' ? false : get_transient($key);
        if (!is_array($ids)) {
            $modes = ['latest' => 'latest', 'bestselling' => 'bestselling', 'sale' => 'sale', 'featured' => 'featured', 'toprated' => 'toprated', 'rand' => 'latest'];
            $query = HYW_Helpers::sanitize_product_settings(['categories' => [$term_id], 'orderby' => $source === 'rand' ? 'rand' : '', 'hide_out_of_stock' => $instock ? 'yes' : '']);
            $result = HYW_Helpers::query_products($modes[$source], $query, 0, $count);
            $ids = [];
            foreach ($result['products'] as $product) $ids[] = (int) $product->get_id();
            if ($source !== 'rand') set_transient($key, $ids, HOUR_IN_SECONDS);
        }
        $ids = array_values(array_filter(array_map('absint', $ids)));
        if (!$ids) return [];
        // Two or three queries for the whole story instead of two per product.
        if (function_exists('_prime_post_caches')) _prime_post_caches($ids, true, true);
        $products = [];
        $image_ids = [];
        foreach ($ids as $id) {
            $product = wc_get_product($id);
            if (!$product instanceof WC_Product || $product->get_status() !== 'publish') continue;
            if ($instock && !$product->is_in_stock()) continue;
            $products[] = $product;
            if ($product->get_image_id()) $image_ids[] = (int) $product->get_image_id();
        }
        if ($image_ids && function_exists('_prime_post_caches')) _prime_post_caches($image_ids, false, true);
        $out = [];
        foreach ($products as $product) {
            $id = (int) $product->get_id();
            $image_id = (int) $product->get_image_id();
            $image = $image_id ? wp_get_attachment_image_url($image_id, 'woocommerce_single') : '';
            $row = [
                'id' => (int) $id, 't' => $product->get_name(), 'i' => $image ? $image : wc_placeholder_img_src('woocommerce_single'),
                'u' => get_permalink($id), 'p' => self::compact_price((string) $product->get_price_html()),
            ];
            $percent = (int) HYW_Helpers::discount_percent($product);
            if ($percent > 0) $row['d'] = $percent;
            if (!$product->is_in_stock()) $row['o'] = 1;
            $out[] = $row;
        }
        return $out;
    }

    /** Price for the story viewer: numbers, currency and the struck-through old price only, to keep the page light. */
    private static function compact_price($html) {
        $html = preg_replace('#<span[^>]*class="[^"]*screen-reader-text[^"]*"[^>]*>.*?</span>#is', '', $html);
        if (!is_string($html)) return '';
        return trim((string) preg_replace('/\s+/', ' ', wp_kses($html, ['del' => [], 'ins' => [], 'bdi' => [], 'small' => []])));
    }

    private function image_html($item, $size, $class = 'hyw-cat-img') {
        $name = $item['term']->name;
        if ($item['thumb_id']) return wp_get_attachment_image($item['thumb_id'], $size, false, ['class' => $class, 'loading' => 'lazy', 'decoding' => 'async', 'alt' => $name]);
        return '<img class="' . esc_attr($class) . '" loading="lazy" decoding="async" src="' . esc_url(wc_placeholder_img_src($size === 'thumbnail' ? 'woocommerce_thumbnail' : 'woocommerce_single')) . '" alt="' . esc_attr($name) . '">';
    }

    private function render_item($item, $index, $template, $s, $is_story, $link_text, $size) {
        $term = $item['term'];
        $show_image = $this->on($s, 'show_image');
        $show_title = $this->on($s, 'show_title');
        $show_count = $this->on($s, 'show_count', '');
        $count_html = $show_count ? '<span class="hyw-cat-count">' . esc_html(sprintf(_n('%s محصول', '%s محصول', (int) $term->count, 'hooshyar-woo-elements'), number_format_i18n((int) $term->count))) . '</span>' : '';

        if ($template === 'circle') {
            $open = $is_story
                ? '<button type="button" class="hyw-story" role="listitem" data-story-index="' . esc_attr($index) . '" aria-label="' . esc_attr($term->name) . '">'
                : '<a class="hyw-story" role="listitem" href="' . esc_url($item['url']) . '" aria-label="' . esc_attr($term->name) . '">';
            echo $open; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            if ($show_image) echo '<span class="hyw-story-thumb">' . $this->image_html($item, $size, 'hyw-story-img') . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            if ($show_title) echo '<span class="hyw-story-title">' . esc_html($term->name) . '</span>';
            echo $count_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $is_story ? '</button>' : '</a>';
            return;
        }

        $big = in_array($template, ['tile', 'showcase', 'editorial'], true) && $size !== 'large' ? 'large' : $size;
        $media = $show_image ? $this->image_html($item, $big) : '';
        $title = $show_title ? '<span class="hyw-cat-name">' . esc_html($term->name) . '</span>' : '';
        $desc = '';
        if ($this->on($s, 'show_description', '') && $term->description !== '') {
            $desc = '<span class="hyw-cat-desc">' . esc_html(wp_trim_words(wp_strip_all_tags($term->description), in_array($template, ['showcase', 'editorial'], true) ? 30 : 12, '…')) . '</span>';
        }
        $button = $this->on($s, 'show_button') ? '<span class="hyw-cat-btn">' . esc_html($link_text) . HYW_Helpers::chevron_svg() . '</span>' : '';
        $attrs = ' class="hyw-card hyw-cat-card hyw-card-' . esc_attr($template) . ($is_story ? ' hyw-story' : '') . '" href="' . esc_url($item['url']) . '"';
        if ($is_story) $attrs .= ' data-story-index="' . esc_attr($index) . '"';
        if ($template === 'tilt') $attrs .= ' data-hyw-tilt="10"';
        if (!$show_title) $attrs .= ' aria-label="' . esc_attr($term->name) . '"';
        echo '<a' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- all fragments below are escaped where they are built.
        switch ($template) {
            case 'tile':
                echo '<span class="hyw-cat-media hyw-tile-media">' . $media . '</span>';
                echo '<span class="hyw-card-body hyw-tile-overlay">' . $count_html . $title . $desc . $button . '</span>';
                break;
            case 'row':
                if ($media) echo '<span class="hyw-cat-media hyw-row-thumb">' . $media . '</span>';
                echo '<span class="hyw-card-body hyw-row-main"><span class="hyw-row-info">' . $title . $desc . '</span><span class="hyw-row-side">' . $count_html . '<span class="hyw-cat-arrow" aria-hidden="true">' . HYW_Helpers::chevron_svg() . '</span></span></span>';
                break;
            case 'showcase':
                echo '<span class="hyw-cat-media hyw-showcase-media">' . $media . '</span>';
                echo '<span class="hyw-card-body hyw-showcase-body">' . $count_html . $title . $desc . $button . '</span>';
                break;
            case 'editorial':
                echo '<span class="hyw-cat-media hyw-editorial-figure"><span class="hyw-editorial-index" aria-hidden="true"></span>' . $media . '</span>';
                echo '<span class="hyw-card-body hyw-editorial-text">' . $count_html . $title . $desc . $button . '</span>';
                break;
            case 'tilt':
                echo '<span class="hyw-tilt-inner"><span class="hyw-tilt-layer hyw-tilt-glow" aria-hidden="true"></span>';
                echo '<span class="hyw-tilt-layer hyw-cat-media hyw-tilt-media">' . $media . '</span>';
                echo '<span class="hyw-tilt-layer hyw-card-body hyw-tilt-info">' . $title . $count_html . $desc . $button . '</span></span>';
                break;
            default:
                if ($media) echo '<span class="hyw-cat-media hyw-stack-media">' . $media . '</span>';
                echo '<span class="hyw-card-body">' . $title . $count_html . $desc . $button . '</span>';
        }
        // phpcs:enable
        echo '</a>';
    }
}
