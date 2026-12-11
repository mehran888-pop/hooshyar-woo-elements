<?php
if (!defined('ABSPATH')) exit;

use Elementor\Controls_Manager as HYW_CM;

/** HYW Articles — real WordPress posts in eleven layouts. */
class HYW_Articles_Widget extends HYW_Widget_Base {
    protected $carousel_defaults = ['slides' => [3, 2, 1], 'gap' => 20, 'autoplay' => 'no', 'loop' => 'yes', 'dots' => 'yes', 'arrows' => 'yes'];
    private $s = [];

    public function get_name() { return 'hyw-articles'; }
    public function get_title() { return __('HYW Articles — مقالات و اخبار (هوشیار)', 'hooshyar-woo-elements'); }
    public function get_icon() { return 'eicon-post-list'; }
    public function get_style_depends() { return ['hyw-elements', 'hyw-articles']; }
    public function get_script_depends() { return ['hyw-core']; }
    public function get_keywords() { return ['hooshyar', 'hyw', 'blog', 'news', 'posts', 'مقاله', 'خبر', 'بلاگ']; }

    public static function layouts() {
        return [
            'grid' => __('Article Grid — شبکه مقالات', 'hooshyar-woo-elements'),
            'editorial_grid' => __('Editorial Grid — شبکه سردبیری', 'hooshyar-woo-elements'),
            'masonry' => __('Masonry Articles — آجری', 'hooshyar-woo-elements'),
            'featured' => __('Featured Article — مقاله شاخص', 'hooshyar-woo-elements'),
            'featured_list' => __('Featured Article + List — شاخص + فهرست', 'hooshyar-woo-elements'),
            'carousel' => __('Article Carousel — کاروسل مقالات', 'hooshyar-woo-elements'),
            'news_slider' => __('News Slider — اسلایدر خبری', 'hooshyar-woo-elements'),
            'magazine' => __('Magazine Layout — مجله‌ای', 'hooshyar-woo-elements'),
            'horizontal' => __('Horizontal Article Cards — کارت افقی', 'hooshyar-woo-elements'),
            'asymmetric' => __('Asymmetric News Layout — خبری نامتقارن', 'hooshyar-woo-elements'),
            '3d_cards' => __('3D Article Cards — کارت سه‌بعدی', 'hooshyar-woo-elements'),
        ];
    }

    protected function uses_carousel($s) { return in_array(($s['layout'] ?? 'grid'), ['carousel', 'news_slider'], true); }

    protected function carousel_conditions() { return ['condition' => ['layout' => ['carousel', 'news_slider']]]; }

    private function post_types() {
        $types = ['post' => __('نوشته‌ها', 'hooshyar-woo-elements')];
        foreach (get_post_types(['public' => true, '_builtin' => false], 'objects') as $type) {
            if (in_array($type->name, ['product', 'elementor_library', 'e-landing-page', 'e-floating-buttons'], true)) continue;
            $types[$type->name] = $type->label;
        }
        return $types;
    }

    protected function register_controls() {
        $this->start_controls_section('content', ['label' => __('محتوا (Content)', 'hooshyar-woo-elements')]);
        $this->add_heading_controls();
        $this->end_controls_section();

        $this->start_controls_section('layout_section', ['label' => __('چیدمان (Layout)', 'hooshyar-woo-elements')]);
        $this->add_control('layout', ['label' => __('چیدمان', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => self::layouts(), 'default' => 'grid']);
        $this->add_responsive_control('columns', ['label' => __('تعداد ستون', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => ['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5'], 'default' => '3', 'tablet_default' => '2', 'mobile_default' => '1',
            'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-cols:{{VALUE}};'], 'condition' => ['layout' => ['grid', 'masonry', 'horizontal', '3d_cards', 'asymmetric', 'editorial_grid']]]);
        $this->add_control('image_ratio', ['label' => __('نسبت تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => '', 'options' => ['' => __('پیش‌فرض چیدمان', 'hooshyar-woo-elements'), '16/9' => '16:9', '3/2' => '3:2', '4/3' => '4:3', '1/1' => '1:1', '4/5' => '4:5', 'auto' => __('ابعاد اصلی', 'hooshyar-woo-elements')], 'selectors' => ['{{WRAPPER}} .hyw-widget' => '--hyw-ratio:{{VALUE}};']]);
        $this->add_control('image_size', ['label' => __('اندازه فایل تصویر', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'medium_large', 'options' => ['medium' => 'Medium', 'medium_large' => 'Medium Large', 'large' => 'Large', 'full' => 'Full']]);
        $this->add_control('article_title_tag', ['label' => __('تگ عنوان مقاله', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'h3', 'options' => ['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'div']]);
        $this->end_controls_section();

        $this->start_controls_section('query', ['label' => __('منبع و کوئری (Query)', 'hooshyar-woo-elements')]);
        $this->add_control('post_type', ['label' => __('نوع محتوا', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'options' => $this->post_types(), 'default' => 'post']);
        $this->add_control('categories', ['label' => __('انتخاب دسته‌بندی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::term_options('category'), 'label_block' => true, 'condition' => ['post_type' => 'post']]);
        $this->add_control('tags', ['label' => __('انتخاب برچسب', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::term_options('post_tag'), 'label_block' => true, 'condition' => ['post_type' => 'post']]);
        $this->add_control('include_posts', ['label' => __('انتخاب نوشته‌های خاص', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::post_options('post'), 'label_block' => true, 'condition' => ['post_type' => 'post']]);
        $this->add_control('exclude_posts', ['label' => __('حذف نوشته‌های خاص', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT2, 'multiple' => true, 'options' => HYW_Helpers::post_options('post'), 'label_block' => true, 'condition' => ['post_type' => 'post']]);
        $this->add_control('include_ids_text', ['label' => __('شناسه نوشته‌ها (با کاما)', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'label_block' => true, 'placeholder' => '12, 45, 78', 'description' => __('برای انواع محتوای سفارشی یا نوشته‌هایی که در فهرست بالا نیستند.', 'hooshyar-woo-elements')]);
        $this->c_switch('exclude_current', __('حذف نوشته فعلی', 'hooshyar-woo-elements'), 'yes');
        $this->c_switch('ignore_sticky', __('نادیده گرفتن نوشته‌های سنجاق‌شده', 'hooshyar-woo-elements'), 'yes');
        $this->add_control('posts_count', ['label' => __('تعداد نوشته‌ها', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 50, 'default' => 6]);
        $this->add_control('offset', ['label' => __('رد شدن از چند نوشته اول', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 0, 'max' => 100, 'default' => 0]);
        $this->add_control('orderby', ['label' => __('مرتب‌سازی', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'date', 'options' => [
            'date' => __('تاریخ انتشار', 'hooshyar-woo-elements'), 'modified' => __('آخرین به‌روزرسانی', 'hooshyar-woo-elements'), 'title' => __('عنوان', 'hooshyar-woo-elements'), 'comment_count' => __('بیشترین دیدگاه', 'hooshyar-woo-elements'),
            'menu_order' => __('ترتیب دلخواه (Order)', 'hooshyar-woo-elements'), 'post__in' => __('همان ترتیب نوشته‌های انتخاب‌شده', 'hooshyar-woo-elements'), 'rand' => __('تصادفی', 'hooshyar-woo-elements'),
        ]]);
        $this->add_control('order', ['label' => __('ترتیب نمایش', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'DESC', 'options' => ['DESC' => __('نزولی (جدید به قدیم)', 'hooshyar-woo-elements'), 'ASC' => __('صعودی (قدیم به جدید)', 'hooshyar-woo-elements')]]);
        $this->add_control('pagination', ['label' => __('صفحه‌بندی (Pagination)', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'none', 'options' => ['none' => __('بدون صفحه‌بندی', 'hooshyar-woo-elements'), 'numbers' => __('شماره صفحات', 'hooshyar-woo-elements'), 'prev_next' => __('قبلی / بعدی', 'hooshyar-woo-elements'), 'both' => __('شماره صفحات + قبلی/بعدی', 'hooshyar-woo-elements')], 'condition' => ['layout!' => ['carousel', 'news_slider']]]);
        $this->add_control('max_pages', ['label' => __('حداکثر تعداد صفحات', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 0, 'max' => 100, 'default' => 0, 'description' => __('صفر یعنی بدون محدودیت.', 'hooshyar-woo-elements'), 'condition' => ['layout!' => ['carousel', 'news_slider'], 'pagination!' => 'none']]);
        $this->end_controls_section();

        $this->start_controls_section('elements', ['label' => __('اجزا (Elements)', 'hooshyar-woo-elements')]);
        $elements = [
            'show_thumb' => [__('تصویر شاخص', 'hooshyar-woo-elements'), 'yes'], 'show_title' => [__('عنوان', 'hooshyar-woo-elements'), 'yes'], 'show_excerpt' => [__('خلاصه', 'hooshyar-woo-elements'), 'yes'],
            'show_category' => [__('دسته‌بندی', 'hooshyar-woo-elements'), 'yes'], 'show_author' => [__('نویسنده', 'hooshyar-woo-elements'), 'yes'], 'show_date' => [__('تاریخ انتشار', 'hooshyar-woo-elements'), 'yes'],
            'show_read_time' => [__('زمان مطالعه', 'hooshyar-woo-elements'), 'yes'], 'show_comments' => [__('تعداد دیدگاه', 'hooshyar-woo-elements'), ''], 'show_read_more' => [__('دکمه ادامه مطلب', 'hooshyar-woo-elements'), 'yes'],
        ];
        foreach ($elements as $id => $element) $this->c_switch($id, $element[0], $element[1]);
        $this->add_control('excerpt_words', ['label' => __('تعداد کلمات خلاصه', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 5, 'max' => 80, 'default' => 20, 'condition' => ['show_excerpt' => 'yes']]);
        $this->c_switch('show_avatar', __('تصویر نویسنده', 'hooshyar-woo-elements'), '', ['condition' => ['show_author' => 'yes']]);
        $this->add_control('date_format', ['label' => __('قالب تاریخ', 'hooshyar-woo-elements'), 'type' => HYW_CM::SELECT, 'default' => 'site', 'options' => ['site' => __('قالب تنظیمات سایت', 'hooshyar-woo-elements'), 'relative' => __('نسبی (مثلاً ۳ روز پیش)', 'hooshyar-woo-elements'), 'short' => __('کوتاه (روز و ماه)', 'hooshyar-woo-elements')], 'condition' => ['show_date' => 'yes']]);
        $this->add_control('read_more_text', ['label' => __('متن ادامه مطلب', 'hooshyar-woo-elements'), 'type' => HYW_CM::TEXT, 'default' => __('ادامه مطلب', 'hooshyar-woo-elements'), 'condition' => ['show_read_more' => 'yes']]);
        $this->end_controls_section();

        $this->register_carousel_controls($this->carousel_conditions());
        $this->register_animation_section();

        $this->register_common_style_controls();
        $w = '{{WRAPPER}} ';
        $this->style_block('a_thumb', __('تصویر شاخص', 'hooshyar-woo-elements'), '.hyw-article-media', ['bg', 'radius'], ['condition' => ['show_thumb' => 'yes'], 'extra' => function () use ($w) {
            $this->add_group_control(\Elementor\Group_Control_Css_Filter::get_type(), ['name' => 'a_thumb_filter', 'selector' => $w . '.hyw-article-img']);
            $this->c_color('a_overlay', __('رنگ لایه روی تصویر (کارت‌های Overlay)', 'hooshyar-woo-elements'), [$w . '.hyw-widget' => '--hyw-article-scrim:{{VALUE}};']);
        }]);
        $this->style_block('a_cat', __('دسته‌بندی', 'hooshyar-woo-elements'), '.hyw-article-cat', ['color', 'bg', 'typo', 'radius', 'padding'], ['condition' => ['show_category' => 'yes']]);
        $this->style_block('a_title', __('عنوان', 'hooshyar-woo-elements'), '.hyw-article-title a', ['color', 'typo'], ['condition' => ['show_title' => 'yes'], 'extra' => function () use ($w) {
            $this->c_color('a_title_hover', __('رنگ در Hover', 'hooshyar-woo-elements'), [$w . '.hyw-article-title a:hover' => 'color:{{VALUE}};']);
            $this->add_control('a_title_lines', ['label' => __('حداکثر تعداد خط', 'hooshyar-woo-elements'), 'type' => HYW_CM::NUMBER, 'min' => 1, 'max' => 6, 'selectors' => [$w . '.hyw-widget' => '--hyw-title-lines:{{VALUE}};']]);
        }]);
        $this->style_block('a_excerpt', __('خلاصه', 'hooshyar-woo-elements'), '.hyw-article-excerpt', ['color', 'typo', 'margin'], ['condition' => ['show_excerpt' => 'yes']]);
        $this->style_block('a_author', __('نویسنده', 'hooshyar-woo-elements'), '.hyw-meta-author', ['color', 'typo'], ['condition' => ['show_author' => 'yes'], 'extra' => function () use ($w) {
            $this->c_size('a_avatar_size', __('اندازه تصویر نویسنده', 'hooshyar-woo-elements'), [$w . '.hyw-meta-author img' => 'width:{{SIZE}}{{UNIT}};height:{{SIZE}}{{UNIT}};'], [14, 64]);
        }]);
        $this->style_block('a_date', __('تاریخ انتشار', 'hooshyar-woo-elements'), '.hyw-meta-date', ['color', 'typo'], ['condition' => ['show_date' => 'yes']]);
        $this->style_block('a_time', __('زمان مطالعه', 'hooshyar-woo-elements'), '.hyw-meta-time', ['color', 'typo'], ['condition' => ['show_read_time' => 'yes']]);
        $this->style_block('a_comments', __('تعداد دیدگاه', 'hooshyar-woo-elements'), '.hyw-meta-comments', ['color', 'typo'], ['condition' => ['show_comments' => 'yes']]);
        $this->style_block('a_more', __('دکمه ادامه مطلب', 'hooshyar-woo-elements'), '.hyw-article-more', ['color', 'bg', 'typo', 'border', 'radius', 'padding'], ['condition' => ['show_read_more' => 'yes'], 'extra' => function () use ($w) {
            $this->c_color('a_more_hover', __('رنگ در Hover', 'hooshyar-woo-elements'), [$w . '.hyw-article-more:hover' => 'color:{{VALUE}};']);
            $this->c_color('a_more_bg_hover', __('پس‌زمینه در Hover', 'hooshyar-woo-elements'), [$w . '.hyw-article-more:hover' => 'background-color:{{VALUE}};']);
        }]);
        $this->style_block('a_pag', __('صفحه‌بندی', 'hooshyar-woo-elements'), '.hyw-pagination .page-numbers', ['color', 'bg', 'typo', 'border', 'radius'], ['condition' => ['pagination!' => 'none', 'layout!' => ['carousel', 'news_slider']], 'extra' => function () use ($w) {
            $this->c_color('a_pag_active', __('رنگ صفحه فعال', 'hooshyar-woo-elements'), [$w . '.hyw-pagination .page-numbers.current' => 'color:{{VALUE}};']);
            $this->c_color('a_pag_active_bg', __('پس‌زمینه صفحه فعال', 'hooshyar-woo-elements'), [$w . '.hyw-pagination .page-numbers.current' => 'background-color:{{VALUE}};border-color:{{VALUE}};']);
            $this->add_responsive_control('a_pag_align', ['label' => __('تراز', 'hooshyar-woo-elements'), 'type' => HYW_CM::CHOOSE, 'options' => ['flex-start' => ['title' => __('ابتدا', 'hooshyar-woo-elements'), 'icon' => 'eicon-h-align-right'], 'center' => ['title' => __('وسط', 'hooshyar-woo-elements'), 'icon' => 'eicon-h-align-center'], 'flex-end' => ['title' => __('انتها', 'hooshyar-woo-elements'), 'icon' => 'eicon-h-align-left']], 'selectors' => [$w . '.hyw-pagination' => 'justify-content:{{VALUE}};']]);
        }]);
        $this->register_carousel_style_controls($this->carousel_conditions());
    }

    /* ------------------------------------------------------------------ */

    private function page_var() { return 'hyw_p_' . preg_replace('/[^a-z0-9]/i', '', (string) $this->get_id()); }

    private function build_query($s, $paged, $per_page) {
        $types = $this->post_types();
        $post_type = isset($types[$s['post_type'] ?? 'post']) ? $s['post_type'] : 'post';
        $orderby = in_array(($s['orderby'] ?? 'date'), ['date', 'modified', 'title', 'comment_count', 'menu_order', 'post__in', 'rand'], true) ? $s['orderby'] : 'date';
        $offset = max(0, (int) ($s['offset'] ?? 0));
        $args = [
            'post_type' => $post_type, 'post_status' => 'publish', 'posts_per_page' => $per_page,
            'orderby' => $orderby, 'order' => (($s['order'] ?? 'DESC') === 'ASC') ? 'ASC' : 'DESC',
            'ignore_sticky_posts' => $this->on($s, 'ignore_sticky'), 'has_password' => false,
            // offset breaks WP paging, so compute it manually and keep found_rows for pagination.
            'offset' => $offset + ($paged - 1) * $per_page,
        ];
        $include = array_values(array_unique(array_merge(HYW_Helpers::ids($s['include_posts'] ?? []), HYW_Helpers::ids($s['include_ids_text'] ?? ''))));
        $exclude = HYW_Helpers::ids($s['exclude_posts'] ?? []);
        if ($this->on($s, 'exclude_current') && is_singular()) {
            $current = (int) get_queried_object_id();
            if ($current) $exclude[] = $current;
        }
        if ($include) {
            $include = array_values(array_diff($include, $exclude));
            $args['post__in'] = $include ? $include : [0];
        } elseif ($exclude) {
            $args['post__not_in'] = array_values(array_unique($exclude));
        }
        if ($orderby === 'post__in' && empty($args['post__in'])) $args['orderby'] = 'date';
        if ($post_type === 'post') {
            $cats = HYW_Helpers::ids($s['categories'] ?? []);
            if ($cats) $args['category__in'] = $cats;
            $tags = HYW_Helpers::ids($s['tags'] ?? []);
            if ($tags) $args['tag__in'] = $tags;
        }
        return new WP_Query($args);
    }

    private function template_for($layout, $i) {
        switch ($layout) {
            case 'editorial_grid': return $i === 0 ? 'overlay' : 'minimal';
            case 'featured': return 'hero';
            case 'featured_list': return $i === 0 ? 'overlay' : 'row';
            case 'news_slider': return 'hero';
            case 'magazine': return $i === 0 ? 'overlay' : ($i <= 2 ? 'stack' : 'minimal');
            case 'horizontal': return 'row';
            case 'asymmetric': return ($i % 4 === 0) ? 'overlay' : 'stack';
            case '3d_cards': return 'tilt';
            default: return 'stack';
        }
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        $layout = isset(self::layouts()[$s['layout'] ?? 'grid']) ? $s['layout'] : 'grid';
        $s['layout'] = $layout;
        $this->s = $s;
        $per_page = max(1, min(50, (int) ($s['posts_count'] ?? 6)));
        $is_carousel = $this->uses_carousel($s);
        $pagination = $is_carousel ? 'none' : ($s['pagination'] ?? 'none');
        $page_var = $this->page_var();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public page number.
        $paged = ($pagination !== 'none' && isset($_GET[$page_var])) ? max(1, absint(wp_unslash($_GET[$page_var]))) : 1;
        $max_pages = max(0, (int) ($s['max_pages'] ?? 0));
        if ($max_pages > 0) $paged = min($paged, $max_pages);
        $query = $this->build_query($s, $paged, $per_page);
        $posts = $query->posts;

        echo '<div' . $this->wrapper_attrs($s, ['hyw-articles-widget', 'hyw-articles-' . str_replace('_', '-', $layout)]) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        $this->render_heading($s, '');
        if (!$posts) {
            echo '<div class="hyw-empty">' . esc_html__('نوشته‌ای برای نمایش با این تنظیمات یافت نشد.', 'hooshyar-woo-elements') . '</div></div>';
            return;
        }
        $count = count($posts);
        $card = function ($i) use ($posts, $layout) { $this->render_card($posts[$i], $this->template_for($layout, $i), $i); };

        if ($is_carousel) {
            $force = $layout === 'news_slider' ? ['slides' => 1.0, 'scroll' => 1, 'peek' => 0.0, 'center' => false] : [];
            $this->carousel_open($s, $force, 'hyw-carousel-' . ($layout === 'news_slider' ? 'slider' : 'carousel'));
            for ($i = 0; $i < $count; $i++) $card($i);
            $this->carousel_close();
        } elseif ($layout === 'featured_list') {
            echo '<div class="hyw-art-featured-list"><div class="hyw-art-lead">';
            $card(0);
            echo '</div><div class="hyw-art-list">';
            for ($i = 1; $i < $count; $i++) $card($i);
            echo '</div></div>';
        } elseif ($layout === 'magazine') {
            echo '<div class="hyw-art-magazine"><div class="hyw-art-lead">';
            $card(0);
            echo '</div><div class="hyw-art-secondary">';
            for ($i = 1; $i < min($count, 3); $i++) $card($i);
            echo '</div><ol class="hyw-art-headlines">';
            for ($i = 3; $i < $count; $i++) { echo '<li>'; $card($i); echo '</li>'; }
            echo '</ol></div>';
        } else {
            $classes = [
                'grid' => 'hyw-grid', 'editorial_grid' => 'hyw-art-editorial', 'masonry' => 'hyw-masonry', 'featured' => 'hyw-art-featured',
                'horizontal' => 'hyw-art-horizontal', 'asymmetric' => 'hyw-art-asym', '3d_cards' => 'hyw-grid hyw-grid-3d',
            ];
            echo '<div class="' . esc_attr($classes[$layout]) . '">';
            for ($i = 0; $i < $count; $i++) $card($i);
            echo '</div>';
        }

        if ($pagination !== 'none') {
            $offset = max(0, (int) ($s['offset'] ?? 0));
            $total = (int) ceil(max(0, (int) $query->found_posts - $offset) / $per_page);
            if ($max_pages > 0) $total = min($total, $max_pages);
            if ($total > 1) {
                $links = paginate_links([
                    'base' => esc_url_raw(add_query_arg($page_var, '%#%')), 'format' => '', 'current' => $paged, 'total' => $total, 'type' => 'array',
                    'prev_next' => in_array($pagination, ['prev_next', 'both'], true), 'show_all' => false, 'end_size' => 1, 'mid_size' => 1,
                    'prev_text' => __('قبلی', 'hooshyar-woo-elements'), 'next_text' => __('بعدی', 'hooshyar-woo-elements'),
                ]);
                if (is_array($links)) {
                    if ($pagination === 'prev_next') {
                        $links = array_values(array_filter($links, function ($link) { return strpos($link, 'prev') !== false || strpos($link, 'next') !== false; }));
                    }
                    if ($links) echo '<nav class="hyw-pagination" aria-label="' . esc_attr__('صفحه‌بندی مقالات', 'hooshyar-woo-elements') . '">' . wp_kses_post(implode('', $links)) . '</nav>';
                }
            }
        }
        echo '</div>';
    }

    /* ---------------- Card parts ---------------- */

    private function p_media($post, $size, $link = true) {
        if (!$this->on($this->s, 'show_thumb') || !has_post_thumbnail($post)) return '';
        $img = get_the_post_thumbnail($post, $size, ['class' => 'hyw-article-img', 'loading' => 'lazy', 'decoding' => 'async']);
        if (!$img) return '';
        return $link ? '<a class="hyw-article-media" href="' . esc_url(get_permalink($post)) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>' : '<div class="hyw-article-media">' . $img . '</div>';
    }

    private function p_cat($post) {
        if (!$this->on($this->s, 'show_category')) return '';
        $taxonomy = $post->post_type === 'post' ? 'category' : '';
        if ($taxonomy === '') {
            foreach (get_object_taxonomies($post->post_type, 'objects') as $tax) {
                if ($tax->hierarchical && $tax->public) { $taxonomy = $tax->name; break; }
            }
        }
        if ($taxonomy === '') return '';
        $terms = get_the_terms($post, $taxonomy);
        if (!$terms || is_wp_error($terms)) return '';
        $term = reset($terms);
        $link = get_term_link($term);
        if (is_wp_error($link)) return '<span class="hyw-article-cat">' . esc_html($term->name) . '</span>';
        return '<a class="hyw-article-cat" href="' . esc_url($link) . '">' . esc_html($term->name) . '</a>';
    }

    private function p_title($post) {
        if (!$this->on($this->s, 'show_title')) return '';
        $tag = in_array(($this->s['article_title_tag'] ?? 'h3'), ['h2', 'h3', 'h4', 'div'], true) ? $this->s['article_title_tag'] : 'h3';
        return '<' . $tag . ' class="hyw-article-title"><a href="' . esc_url(get_permalink($post)) . '">' . esc_html(wp_strip_all_tags(get_the_title($post))) . '</a></' . $tag . '>';
    }

    private function p_excerpt($post, $boost = 1) {
        if (!$this->on($this->s, 'show_excerpt')) return '';
        $words = max(5, (int) ($this->s['excerpt_words'] ?? 20)) * $boost;
        $text = has_excerpt($post) ? $post->post_excerpt : strip_shortcodes($post->post_content);
        $text = wp_trim_words(wp_strip_all_tags($text), $words, '…');
        return $text !== '' ? '<p class="hyw-article-excerpt">' . esc_html($text) . '</p>' : '';
    }

    private function p_meta($post, $parts = ['author', 'date', 'time', 'comments']) {
        $s = $this->s;
        $out = '';
        foreach ($parts as $part) {
            if ($part === 'author' && $this->on($s, 'show_author')) {
                $avatar = $this->on($s, 'show_avatar', '') ? get_avatar($post->post_author, 48, '', '', ['class' => 'hyw-avatar']) : '';
                $out .= '<span class="hyw-meta-item hyw-meta-author">' . $avatar . esc_html(get_the_author_meta('display_name', $post->post_author)) . '</span>';
            } elseif ($part === 'date' && $this->on($s, 'show_date')) {
                $format = $s['date_format'] ?? 'site';
                $ts = (int) get_post_timestamp($post);
                if ($format === 'relative') {
                    /* translators: %s: human time diff */
                    $label = sprintf(__('%s پیش', 'hooshyar-woo-elements'), human_time_diff($ts, time()));
                } else {
                    $label = get_the_date($format === 'short' ? 'j F' : '', $post);
                }
                $out .= '<time class="hyw-meta-item hyw-meta-date" datetime="' . esc_attr(get_the_date('c', $post)) . '">' . esc_html($label) . '</time>';
            } elseif ($part === 'time' && $this->on($s, 'show_read_time')) {
                /* translators: %s: minutes */
                $out .= '<span class="hyw-meta-item hyw-meta-time">' . esc_html(sprintf(__('%s دقیقه مطالعه', 'hooshyar-woo-elements'), number_format_i18n(HYW_Helpers::reading_time($post)))) . '</span>';
            } elseif ($part === 'comments' && $this->on($s, 'show_comments', '')) {
                $count = (int) get_comments_number($post);
                /* translators: %s: comments count */
                $out .= '<span class="hyw-meta-item hyw-meta-comments">' . esc_html(sprintf(_n('%s دیدگاه', '%s دیدگاه', $count, 'hooshyar-woo-elements'), number_format_i18n($count))) . '</span>';
            }
        }
        return $out !== '' ? '<div class="hyw-article-meta">' . $out . '</div>' : '';
    }

    private function p_more($post) {
        if (!$this->on($this->s, 'show_read_more')) return '';
        $text = (string) ($this->s['read_more_text'] ?? '');
        if ($text === '') $text = __('ادامه مطلب', 'hooshyar-woo-elements');
        /* translators: %s: post title */
        return '<a class="hyw-article-more" href="' . esc_url(get_permalink($post)) . '" aria-label="' . esc_attr(sprintf(__('ادامه مطلب: %s', 'hooshyar-woo-elements'), wp_strip_all_tags(get_the_title($post)))) . '"><span>' . esc_html($text) . '</span>' . HYW_Helpers::chevron_svg() . '</a>';
    }

    private function render_card($post, $template, $index) {
        $size = in_array(($this->s['image_size'] ?? 'medium_large'), ['medium', 'medium_large', 'large', 'full'], true) ? $this->s['image_size'] : 'medium_large';
        $big = in_array($size, ['medium', 'medium_large'], true) ? 'large' : $size;
        $classes = 'hyw-card hyw-article hyw-article-' . $template . (has_post_thumbnail($post) && $this->on($this->s, 'show_thumb') ? ' has-thumb' : ' no-thumb');
        echo '<article class="' . esc_attr($classes) . '"' . ($template === 'tilt' ? ' data-hyw-tilt="9"' : '') . '>';
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- all parts return escaped HTML.
        switch ($template) {
            case 'overlay': // image fills the card, text sits on a scrim
                echo $this->p_media($post, $big, false);
                echo '<div class="hyw-card-body hyw-article-overlay">' . $this->p_cat($post) . $this->p_title($post) . $this->p_excerpt($post) . $this->p_meta($post) . $this->p_more($post) . '</div>';
                break;
            case 'row': // thumbnail beside text
                echo $this->p_media($post, $size);
                echo '<div class="hyw-card-body hyw-article-rowbody">' . $this->p_cat($post) . $this->p_title($post) . $this->p_excerpt($post) . $this->p_meta($post, ['date', 'time', 'comments']) . $this->p_more($post) . '</div>';
                break;
            case 'hero': // large split: media half + rich text half
                echo '<div class="hyw-article-heromedia">' . $this->p_media($post, $big) . '</div>';
                echo '<div class="hyw-card-body hyw-article-herobody">' . $this->p_cat($post) . $this->p_title($post) . $this->p_excerpt($post, 2) . $this->p_meta($post) . $this->p_more($post) . '</div>';
                break;
            case 'minimal': // text-only numbered headline
                echo '<span class="hyw-article-index" aria-hidden="true"></span>';
                echo '<div class="hyw-card-body hyw-article-minbody">' . $this->p_cat($post) . $this->p_title($post) . $this->p_meta($post, ['date', 'time']) . '</div>';
                break;
            case 'tilt': // layered 3D card
                echo '<div class="hyw-tilt-inner"><div class="hyw-tilt-layer hyw-tilt-glow" aria-hidden="true"></div>';
                echo '<div class="hyw-tilt-layer hyw-tilt-media">' . $this->p_media($post, $size) . $this->p_cat($post) . '</div>';
                echo '<div class="hyw-tilt-layer hyw-card-body hyw-tilt-info">' . $this->p_title($post) . $this->p_excerpt($post) . $this->p_meta($post, ['author', 'date', 'time', 'comments']) . $this->p_more($post) . '</div></div>';
                break;
            default: // stack: image on top, text below
                $media = $this->p_media($post, $size);
                if ($media !== '') echo '<div class="hyw-article-top">' . $media . $this->p_cat($post) . '</div>';
                echo '<div class="hyw-card-body">' . ($media === '' ? $this->p_cat($post) : '') . $this->p_title($post) . $this->p_excerpt($post) . $this->p_meta($post) . $this->p_more($post) . '</div>';
        }
        // phpcs:enable
        echo '</article>';
    }
}
