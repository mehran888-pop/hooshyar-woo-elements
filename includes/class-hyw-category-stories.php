<?php
if (!defined('ABSPATH')) exit;
class HYW_Category_Stories extends HYW_Widget_Base {
    public function get_name(){return 'hyw-category-stories';}
    public function get_title(){return __('استوری دسته‌بندی‌ها (هوشیار)','hooshyar-woo-elements');}
    public function get_icon(){return 'eicon-instagram-post';}
    protected function register_controls(){
        $this->start_controls_section('content',['label'=>__('محتوا','hooshyar-woo-elements')]);
        $this->add_heading_controls();
        $terms=get_terms(['taxonomy'=>'product_cat','hide_empty'=>false]); $options=[];
        if(!is_wp_error($terms)) foreach($terms as $term) $options[$term->term_id]=$term->name;
        $this->add_control('category_ids',['label'=>__('انتخاب دسته‌بندی‌ها','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT2,'multiple'=>true,'options'=>$options,'label_block'=>true]);
        $this->add_control('limit',['label'=>__('تعداد دسته‌بندی','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::NUMBER,'min'=>1,'max'=>50,'default'=>12]);
        $this->add_control('hide_empty',['label'=>__('عدم نمایش دسته‌های خالی','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes']);
        $this->add_control('image_size',['label'=>__('اندازه تصویر','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT,'options'=>['thumbnail'=>'کوچک','medium'=>'متوسط','large'=>'بزرگ'],'default'=>'medium']);
        $this->add_control('show_title',['label'=>__('نمایش عنوان دسته','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes']);
        $this->add_control('story_alignment',['label'=>__('تراز استوری‌ها','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::CHOOSE,'options'=>['right'=>['title'=>__('راست','hooshyar-woo-elements'),'icon'=>'eicon-text-align-right'],'center'=>['title'=>__('وسط','hooshyar-woo-elements'),'icon'=>'eicon-text-align-center'],'left'=>['title'=>__('چپ','hooshyar-woo-elements'),'icon'=>'eicon-text-align-left']],'default'=>'center','selectors'=>['{{WRAPPER}} .hyw-stories'=>'justify-content:{{VALUE}};']]);
        $this->add_control('story_link_text',['label'=>__('متن دکمه مشاهده دسته','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('مشاهده محصولات','hooshyar-woo-elements')]);
        $this->end_controls_section();
        $this->start_controls_section('story_style',['label'=>__('استایل استوری','hooshyar-woo-elements'),'tab'=>\Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_responsive_control('story_size',['label'=>__('قطر استوری','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>48,'max'=>160]],'default'=>['size'=>78],'selectors'=>['{{WRAPPER}} .hyw-story-thumb'=>'width:{{SIZE}}{{UNIT}};height:{{SIZE}}{{UNIT}};']]);
        $this->add_control('story_radius',['label'=>__('گردی تصویر','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['%','px'],'range'=>['%'=>['min'=>0,'max'=>50],'px'=>['min'=>0,'max'=>40]],'default'=>['size'=>50,'unit'=>'%'],'selectors'=>['{{WRAPPER}} .hyw-story-thumb img'=>'border-radius:{{SIZE}}{{UNIT}};']]);
        $this->add_control('story_ring',['label'=>__('رنگ حلقه استوری','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#c49a52','selectors'=>['{{WRAPPER}} .hyw-story-thumb'=>'border-color:{{VALUE}};']]);
        $this->add_responsive_control('story_gap',['label'=>__('فاصله استوری‌ها','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>0,'max'=>40]],'default'=>['size'=>16],'selectors'=>['{{WRAPPER}} .hyw-stories'=>'gap:{{SIZE}}{{UNIT}};']]);
        $this->end_controls_section();
        $this->register_common_style_controls();
    }
    protected function render(){
        $s=$this->get_settings_for_display(); $args=['taxonomy'=>'product_cat','hide_empty'=>($s['hide_empty']??'yes')==='yes','number'=>max(1,(int)($s['limit']??12)),'orderby'=>'name','order'=>'ASC'];
        if(!empty($s['category_ids'])) $args['include']=array_map('absint',(array)$s['category_ids']);
        $terms=get_terms($args); if(is_wp_error($terms)||empty($terms)){echo '<div class="hyw-widget hyw-empty">'.esc_html__('دسته‌بندی‌ای برای نمایش وجود ندارد.','hooshyar-woo-elements').'</div>';return;}
        echo '<div class="hyw-widget hyw-story-widget '.(($s['font_source']??'inherit')==='global'?'hyw-font-global':'hyw-font-inherit').'">'; $this->render_heading($s,__('دسته‌بندی‌های محبوب','hooshyar-woo-elements'));
        echo '<div class="hyw-stories" role="list" aria-label="'.esc_attr__('استوری دسته‌بندی محصولات','hooshyar-woo-elements').'">'; $stories=[];
        foreach($terms as $term){$thumb_id=(int)get_term_meta($term->term_id,'thumbnail_id',true);$img=$thumb_id?wp_get_attachment_image_url($thumb_id,$s['image_size']??'medium'):wc_placeholder_img_src();$stories[]=['title'=>$term->name,'image'=>$img,'url'=>get_term_link($term)];
            echo '<button type="button" class="hyw-story" role="listitem" data-story-index="'.(count($stories)-1).'" aria-label="'.esc_attr($term->name).'">';
            echo '<span class="hyw-story-thumb"><img loading="lazy" decoding="async" src="'.esc_url($img).'" alt="'.esc_attr($term->name).'"></span>';
            if(($s['show_title']??'yes')==='yes') echo '<span class="hyw-story-title">'.esc_html($term->name).'</span>';
            echo '</button>';
        }
        echo '</div><script type="application/json" class="hyw-story-data">'.wp_json_encode($stories,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP).'</script></div>';
    }
}
