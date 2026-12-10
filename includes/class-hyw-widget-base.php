<?php
if (!defined('ABSPATH')) exit;
abstract class HYW_Widget_Base extends \Elementor\Widget_Base {
    public function get_categories() { return ['general']; }
    public function get_style_depends() { return ['hyw-elements']; }
    public function get_script_depends() { return ['hyw-elements']; }
    protected function register_common_style_controls() {
        $this->start_controls_section('hyw_style_section', ['label' => __('استایل و نمایش', 'hooshyar-woo-elements'), 'tab' => \Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('title_color', ['label'=>__('رنگ عنوان','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'selectors'=>['{{WRAPPER}} .hyw-heading'=>'color: {{VALUE}};']]);
        $this->add_control('accent_color', ['label'=>__('رنگ تأکیدی','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#c49a52','selectors'=>['{{WRAPPER}} .hyw-widget'=>'--hyw-accent: {{VALUE}};']]);
        $this->add_control('font_source',['label'=>__('فونت المان','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT,'options'=>['inherit'=>__('فونت پیش‌فرض قالب (پیشنهادی)','hooshyar-woo-elements'),'global'=>__('فونت عمومی المنتور','hooshyar-woo-elements')],'default'=>'inherit']);
        $this->add_responsive_control('section_gap', ['label'=>__('فاصله کارت‌ها','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>0,'max'=>50]],'default'=>['size'=>16],'selectors'=>['{{WRAPPER}} .hyw-grid'=>'gap: {{SIZE}}{{UNIT}};']]);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'hyw_heading_typography','label'=>__('تایپوگرافی عنوان بخش','hooshyar-woo-elements'),'selector'=>'{{WRAPPER}} .hyw-heading']);
        $this->add_control('card_background',['label'=>__('پس‌زمینه کارت محصول','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#ffffff','selectors'=>['{{WRAPPER}} .hyw-product'=>'background-color:{{VALUE}};']]);
        $this->add_control('card_border_color',['label'=>__('رنگ حاشیه کارت','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#eceef1','selectors'=>['{{WRAPPER}} .hyw-product'=>'border-color:{{VALUE}};']]);
        $this->add_group_control(\Elementor\Group_Control_Border::get_type(), ['name'=>'hyw_card_border','label'=>__('حاشیه کارت','hooshyar-woo-elements'),'selector'=>'{{WRAPPER}} .hyw-product']);
        $this->add_group_control(\Elementor\Group_Control_Box_Shadow::get_type(), ['name'=>'hyw_card_shadow','label'=>__('سایه کارت','hooshyar-woo-elements'),'selector'=>'{{WRAPPER}} .hyw-product']);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'hyw_product_name_typography','label'=>__('تایپوگرافی نام محصول','hooshyar-woo-elements'),'selector'=>'{{WRAPPER}} .hyw-product-name']);
        $this->add_group_control(\Elementor\Group_Control_Typography::get_type(), ['name'=>'hyw_product_price_typography','label'=>__('تایپوگرافی قیمت','hooshyar-woo-elements'),'selector'=>'{{WRAPPER}} .hyw-price']);
        $this->add_responsive_control('card_inner_padding',['label'=>__('فاصله داخلی کارت','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::DIMENSIONS,'size_units'=>['px','em'],'selectors'=>['{{WRAPPER}} .hyw-product-body'=>'padding:{{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->end_controls_section();
    }
    protected function render_heading($settings, $fallback) {
        $title = isset($settings['title']) ? $settings['title'] : $fallback;
        if ($title === '' && empty($settings['show_heading'])) return;
        echo '<div class="hyw-section-head"><div><'.esc_attr($settings['title_tag'] ?? 'h2').' class="hyw-heading">'.esc_html($title).'</'.esc_attr($settings['title_tag'] ?? 'h2').'>';
        if (!empty($settings['subtitle'])) echo '<p>'.esc_html($settings['subtitle']).'</p>';
        echo '</div>';
        if (!empty($settings['more_text']) && !empty($settings['more_url']['url'])) echo '<a class="hyw-more" href="'.esc_url($settings['more_url']['url']).'">'.esc_html($settings['more_text']).'</a>';
        echo '</div>';
    }
    protected function add_heading_controls() {
        $this->add_control('title', ['label'=>__('عنوان','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('عنوان بخش','hooshyar-woo-elements')]);
        $this->add_control('subtitle', ['label'=>__('زیرعنوان','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>'']);
        $this->add_control('title_tag', ['label'=>__('تگ عنوان','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT,'options'=>['h2'=>'H2','h3'=>'H3','h4'=>'H4'],'default'=>'h2']);
        $this->add_control('more_text', ['label'=>__('متن لینک بیشتر','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>'']);
        $this->add_control('more_url', ['label'=>__('لینک بیشتر','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::URL,'default'=>['url'=>'']]);
    }
    public function product_card($product, $settings) {
        if (!$product instanceof WC_Product) return;
        $id = $product->get_id();
        $image = $product->get_image_id() ? wp_get_attachment_image_url($product->get_image_id(), 'woocommerce_thumbnail') : wc_placeholder_img_src('woocommerce_thumbnail');
        $image_full = $product->get_image_id() ? wp_get_attachment_image_url($product->get_image_id(), 'large') : $image;
        $is_variable = $product->is_type('variable');
        $variations = [];
        if ($is_variable) {
            foreach ($product->get_available_variations() as $v) {
                $variations[] = ['variation_id'=>(int)$v['variation_id'],'attributes'=>$v['attributes'],'is_in_stock'=>(bool)$v['is_in_stock'],'is_purchasable'=>(bool)$v['is_purchasable'],'price_html'=>$v['price_html']];
            }
        }
        $qty_enabled = ($settings['show_quantity'] ?? 'yes') === 'yes';
        echo '<article class="hyw-product" data-product-id="'.esc_attr($id).'" data-variable="'.($is_variable?'1':'0').'" data-variations="'.esc_attr(wp_json_encode($variations)).'">';
        echo '<div class="hyw-product-image"><a href="'.esc_url(get_permalink($id)).'"><img loading="lazy" decoding="async" src="'.esc_url($image). '" alt="'.esc_attr($product->get_name()).'"></a>';
        if ($product->is_on_sale()) {
            $regular = (float)$product->get_regular_price(); $sale = (float)$product->get_sale_price();
            if ($is_variable) { $regular=(float)$product->get_variation_regular_price('min'); $sale=(float)$product->get_variation_sale_price('min'); }
            $percent = $regular > 0 && $sale > 0 ? round((($regular-$sale)/$regular)*100) : 0;
            if ($percent > 0) echo '<span class="hyw-badge">'.esc_html($percent).'<b>٪</b></span>';
        }
        echo '<button class="hyw-fav" type="button" aria-label="'.esc_attr__('علاقه‌مندی','hooshyar-woo-elements').'">♡</button></div>';
        echo '<div class="hyw-product-body"><a class="hyw-product-name" href="'.esc_url(get_permalink($id)).'">'.esc_html($product->get_name()).'</a>';
        echo '<div class="hyw-price" data-price-wrap>'.wp_kses_post($product->get_price_html()).'</div>';
        if ($product->is_on_sale() && ($settings['show_sale_timer'] ?? 'yes') === 'yes') {
            $sale_end = $product->get_date_on_sale_to();
            $sale_end_ts = $sale_end ? $sale_end->getTimestamp() : (!empty($settings['sale_end_override']) ? strtotime($settings['sale_end_override']) : false);
            if ($sale_end_ts && $sale_end_ts > time()) echo '<div class="hyw-sale-countdown" data-sale-end="'.esc_attr($sale_end_ts).'"><span>'.esc_html__('پایان تخفیف:','hooshyar-woo-elements').'</span> <b>--:--:--</b></div>';
        }
        if ($is_variable && !empty($settings['show_variations']) && $settings['show_variations']==='yes') {
            $attrs = $product->get_variation_attributes();
            echo '<div class="hyw-attributes">';
            foreach ($attrs as $attribute_name => $options) {
                $label = wc_attribute_label($attribute_name);
                echo '<label class="screen-reader-text">'.esc_html($label).'</label><select class="hyw-attribute" data-attribute="'.esc_attr('attribute_'.sanitize_title($attribute_name)).'"><option value="">'.esc_html(sprintf(__('انتخاب %s','hooshyar-woo-elements'),$label)).'</option>';
                foreach ($options as $option) {
                    $term = taxonomy_exists($attribute_name) ? get_term_by('slug',$option,$attribute_name) : false;
                    $label_option = $term && !is_wp_error($term) ? $term->name : $option;
                    echo '<option value="'.esc_attr($option).'">'.esc_html($label_option).'</option>';
                }
                echo '</select>';
            }
            echo '</div>';
        }
        if ($qty_enabled && $product->is_purchasable() && $product->is_in_stock()) echo '<div class="hyw-buy-row"><div class="hyw-qty"><button type="button" class="hyw-qty-minus" aria-label="'.esc_attr__('کاهش تعداد','hooshyar-woo-elements').'">−</button><input type="number" class="hyw-qty-input" min="1" value="1" inputmode="numeric" aria-label="'.esc_attr__('تعداد','hooshyar-woo-elements').'"/><button type="button" class="hyw-qty-plus" aria-label="'.esc_attr__('افزایش تعداد','hooshyar-woo-elements').'">+</button></div><button type="button" class="hyw-add-cart" aria-label="'.esc_attr__('افزودن به سبد خرید','hooshyar-woo-elements').'" '.($is_variable?'data-requires-variation="1"':'').'><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg></button></div>';
        echo '<div class="hyw-feedback" aria-live="polite"></div></div></article>';
    }
}
