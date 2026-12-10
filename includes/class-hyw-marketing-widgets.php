<?php
if (!defined('ABSPATH')) exit;

/** Reusable marketing widgets: category filter, hero, banner and editorial slider. */
class HYW_Category_Filter_Widget extends HYW_Widget_Base {
    public function get_name(){return 'hyw-category-filter';}
    public function get_title(){return __('فیلتر و میانبر دسته‌بندی (هوشیار)','hooshyar-woo-elements');}
    public function get_icon(){return 'eicon-filter';}
    protected function register_controls(){
        $this->start_controls_section('content',['label'=>__('محتوا','hooshyar-woo-elements')]);
        $this->add_heading_controls();
        $terms=get_terms(['taxonomy'=>'product_cat','hide_empty'=>false]);$opts=[];
        if(!is_wp_error($terms))foreach($terms as $t)$opts[$t->term_id]=$t->name;
        $this->add_control('category_ids',['label'=>__('دسته‌بندی‌ها','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT2,'multiple'=>true,'options'=>$opts,'label_block'=>true]);
        $this->add_control('display_mode',['label'=>__('نوع نمایش','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT,'options'=>['chips'=>'فیلتر کپسولی','cards'=>'کارت تصویری','dropdown'=>'فهرست کشویی'],'default'=>'chips']);
        $this->add_control('show_count',['label'=>__('نمایش تعداد محصولات','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes']);
        $this->add_control('all_label',['label'=>__('عنوان گزینه همه دسته‌ها','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('همه محصولات','hooshyar-woo-elements')]);
        $this->end_controls_section();
        $this->start_controls_section('style',['label'=>__('استایل','hooshyar-woo-elements'),'tab'=>\Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('chip_bg',['label'=>__('پس‌زمینه آیتم','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#f4f5f7','selectors'=>['{{WRAPPER}} .hyw-cat-filter a,{{WRAPPER}} .hyw-cat-filter select'=>'background:{{VALUE}};']]);
        $this->add_control('chip_color',['label'=>__('رنگ متن','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#252a31','selectors'=>['{{WRAPPER}} .hyw-cat-filter a,{{WRAPPER}} .hyw-cat-filter select'=>'color:{{VALUE}};']]);
        $this->add_responsive_control('filter_gap',['label'=>__('فاصله آیتم‌ها','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'range'=>['px'=>['min'=>0,'max'=>40]],'selectors'=>['{{WRAPPER}} .hyw-cat-filter'=>'gap:{{SIZE}}px;']]);
        $this->end_controls_section();$this->register_common_style_controls();
    }
    protected function render(){
        $s=$this->get_settings_for_display();$args=['taxonomy'=>'product_cat','hide_empty'=>false,'orderby'=>'menu_order','order'=>'ASC'];
        if(!empty($s['category_ids']))$args['include']=array_map('absint',(array)$s['category_ids']);
        $terms=get_terms($args);if(is_wp_error($terms))$terms=[];
        echo '<div class="hyw-widget hyw-category-filter-widget">';$this->render_heading($s,__('دسته‌بندی محصولات','hooshyar-woo-elements'));
        $mode=$s['display_mode']??'chips';
        if($mode==='dropdown'){
            echo '<div class="hyw-cat-filter hyw-cat-dropdown"><select aria-label="'.esc_attr__('انتخاب دسته‌بندی','hooshyar-woo-elements').'" onchange="if(this.value)window.location.href=this.value"><option value="">'.esc_html($s['all_label']??__('همه محصولات','hooshyar-woo-elements')).'</option>';
            foreach($terms as $t)echo '<option value="'.esc_url(get_term_link($t)).'">'.esc_html($t->name).(!empty($s['show_count'])?' ('.absint($t->count).')':'').'</option>';
            echo '</select></div>';
        }else{
            echo '<nav class="hyw-cat-filter '.($mode==='cards'?'hyw-cat-cards':'hyw-cat-chips').'" aria-label="'.esc_attr__('فیلتر دسته‌بندی محصولات','hooshyar-woo-elements').'">';
            echo '<a class="hyw-cat-all" href="'.esc_url(wc_get_page_permalink('shop')).'">'.esc_html($s['all_label']??__('همه محصولات','hooshyar-woo-elements')).'</a>';
            foreach($terms as $t){$img=wp_get_attachment_image_url((int)get_term_meta($t->term_id,'thumbnail_id',true),'medium');echo '<a href="'.esc_url(get_term_link($t)).'">';
                if($mode==='cards'&&$img)echo '<img loading="lazy" src="'.esc_url($img).'" alt="'.esc_attr($t->name).'">';
                echo '<span>'.esc_html($t->name).'</span>';if(!empty($s['show_count']))echo '<small>'.absint($t->count).'</small>';echo '</a>';
            }echo '</nav>';
        }echo '</div>';
    }
}

class HYW_Hero_Widget extends HYW_Widget_Base {
    public function get_name(){return 'hyw-hero';}
    public function get_title(){return __('هیرو حرفه‌ای فروشگاه (هوشیار)','hooshyar-woo-elements');}
    public function get_icon(){return 'eicon-banner';}
    protected function register_controls(){
        $this->start_controls_section('content',['label'=>__('محتوا و تصویر','hooshyar-woo-elements')]);
        $this->add_control('eyebrow',['label'=>__('متن برچسب بالا','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>'COLLECTION 2026']);
        $this->add_control('title',['label'=>__('عنوان اصلی','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('انتخابی متفاوت برای سبک زندگی شما','hooshyar-woo-elements')]);
        $this->add_control('description',['label'=>__('توضیحات','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXTAREA,'default'=>__('محصولات منتخب را با تجربه‌ای ساده و خریدی مطمئن کشف کنید.','hooshyar-woo-elements')]);
        $this->add_control('image',['label'=>__('تصویر اصلی','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::MEDIA,'default'=>['url'=>\Elementor\Utils::get_placeholder_image_src()]]);
        $this->add_control('layout',['label'=>__('قالب هیرو','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT,'options'=>['split'=>'دو ستونه مدرن','overlay'=>'تصویر تمام‌عرض با متن روی تصویر','minimal'=>'مینیمال و تایپوگرافیک'],'default'=>'split']);
        $this->add_control('button_text',['label'=>__('متن دکمه اصلی','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('مشاهده محصولات','hooshyar-woo-elements')]);
        $this->add_control('button_url',['label'=>__('لینک دکمه اصلی','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::URL,'default'=>['url'=>'']]);
        $this->add_control('second_text',['label'=>__('متن دکمه دوم','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>'']);
        $this->add_control('second_url',['label'=>__('لینک دکمه دوم','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::URL,'default'=>['url'=>'']]);
        $this->end_controls_section();
        $this->start_controls_section('style',['label'=>__('استایل هیرو','hooshyar-woo-elements'),'tab'=>\Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('hero_bg',['label'=>__('رنگ پس‌زمینه','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#f2eee8','selectors'=>['{{WRAPPER}} .hyw-hero'=>'background-color:{{VALUE}};']]);
        $this->add_control('hero_text',['label'=>__('رنگ عنوان و متن','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#17191d','selectors'=>['{{WRAPPER}} .hyw-hero'=>'color:{{VALUE}};']]);
        $this->add_control('hero_radius',['label'=>__('گردی قاب','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'range'=>['px'=>['min'=>0,'max'=>60]],'default'=>['size'=>24],'selectors'=>['{{WRAPPER}} .hyw-hero'=>'border-radius:{{SIZE}}px;']]);
        $this->add_responsive_control('hero_height',['label'=>__('حداقل ارتفاع','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px','vh'],'range'=>['px'=>['min'=>260,'max'=>900],'vh'=>['min'=>30,'max'=>100]],'default'=>['size'=>440,'unit'=>'px'],'selectors'=>['{{WRAPPER}} .hyw-hero'=>'min-height:{{SIZE}}{{UNIT}};']]);
        $this->end_controls_section();$this->register_common_style_controls();
    }
    protected function render(){
        $s=$this->get_settings_for_display();$layout=$s['layout']??'split';$img=$s['image']['url']??'';
        echo '<section class="hyw-widget hyw-hero hyw-hero-'.esc_attr($layout).'">';
        if($layout==='overlay'&&$img)echo '<div class="hyw-hero-bg" style="background-image:url('.esc_url($img).')"></div>';
        echo '<div class="hyw-hero-copy">';
        if(!empty($s['eyebrow']))echo '<span class="hyw-hero-eyebrow">'.esc_html($s['eyebrow']).'</span>';
        echo '<h2>'.esc_html($s['title']??'').'</h2><p>'.esc_html($s['description']??'').'</p><div class="hyw-hero-actions">';
        if(!empty($s['button_text']))echo '<a class="hyw-btn-primary" href="'.esc_url($s['button_url']['url']??'#').'"'.(!empty($s['button_url']['is_external'])?' target="_blank" rel="noopener"':'').'>'.esc_html($s['button_text']).'</a>';
        if(!empty($s['second_text']))echo '<a class="hyw-btn-secondary" href="'.esc_url($s['second_url']['url']??'#').'">'.esc_html($s['second_text']).'</a>';
        echo '</div></div>';
        if($layout!=='overlay'&&$img)echo '<div class="hyw-hero-media"><img src="'.esc_url($img).'" alt="'.esc_attr($s['title']??'').'" loading="lazy"></div>';
        echo '</section>';
    }
}

class HYW_Banner_Widget extends HYW_Widget_Base {
    public function get_name(){return 'hyw-promo-banner';}
    public function get_title(){return __('بنر تبلیغاتی خلاق (هوشیار)','hooshyar-woo-elements');}
    public function get_icon(){return 'eicon-call-to-action';}
    protected function register_controls(){
        $this->start_controls_section('content',['label'=>__('محتوا','hooshyar-woo-elements')]);
        $this->add_control('tag',['label'=>__('برچسب','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('پیشنهاد ویژه','hooshyar-woo-elements')]);
        $this->add_control('title',['label'=>__('عنوان','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('فرصت خرید هوشمندانه','hooshyar-woo-elements')]);
        $this->add_control('desc',['label'=>__('توضیحات','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXTAREA,'default'=>__('محصولات منتخب با شرایط ویژه، فقط برای مدت محدود.','hooshyar-woo-elements')]);
        $this->add_control('image',['label'=>__('تصویر بنر','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::MEDIA]);
        $this->add_control('style_type',['label'=>__('استایل بنر','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT,'options'=>['split'=>'تصویر و متن','gradient'=>'گرادیانت تایپوگرافیک','compact'=>'بنر افقی فشرده'],'default'=>'split']);
        $this->add_control('button_text',['label'=>__('متن دکمه','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('همین حالا ببینید','hooshyar-woo-elements')]);
        $this->add_control('button_url',['label'=>__('لینک','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::URL]);
        $this->end_controls_section();
        $this->start_controls_section('style',['label'=>__('استایل','hooshyar-woo-elements'),'tab'=>\Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('bg',['label'=>__('پس‌زمینه','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#202a35','selectors'=>['{{WRAPPER}} .hyw-banner'=>'background-color:{{VALUE}};']]);
        $this->add_control('color',['label'=>__('رنگ متن','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#ffffff','selectors'=>['{{WRAPPER}} .hyw-banner'=>'color:{{VALUE}};']]);
        $this->add_control('radius',['label'=>__('گردی گوشه','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'range'=>['px'=>['min'=>0,'max'=>50]],'default'=>['size'=>20],'selectors'=>['{{WRAPPER}} .hyw-banner'=>'border-radius:{{SIZE}}px;']]);
        $this->end_controls_section();$this->register_common_style_controls();
    }
    protected function render(){
        $s=$this->get_settings_for_display();$type=$s['style_type']??'split';$img=$s['image']['url']??'';
        echo '<section class="hyw-widget hyw-banner hyw-banner-'.esc_attr($type).'"><div class="hyw-banner-copy">';
        if(!empty($s['tag']))echo '<span>'.esc_html($s['tag']).'</span>';
        echo '<h3>'.esc_html($s['title']??'').'</h3><p>'.esc_html($s['desc']??'').'</p>';
        if(!empty($s['button_text']))echo '<a href="'.esc_url($s['button_url']['url']??'#').'">'.esc_html($s['button_text']).' <b aria-hidden="true">←</b></a>';
        echo '</div>';if($img)echo '<div class="hyw-banner-media"><img loading="lazy" src="'.esc_url($img).'" alt="'.esc_attr($s['title']??'').'"></div>';echo '</section>';
    }
}

class HYW_Content_Slider_Widget extends HYW_Widget_Base {
    public function get_name(){return 'hyw-content-slider';}
    public function get_title(){return __('اسلایدر محتوایی حرفه‌ای (هوشیار)','hooshyar-woo-elements');}
    public function get_icon(){return 'eicon-slides';}
    protected function register_controls(){
        $this->start_controls_section('slides',['label'=>__('اسلایدها','hooshyar-woo-elements')]);
        $rep=new \Elementor\Repeater();
        $rep->add_control('title',['label'=>__('عنوان','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('عنوان اسلاید','hooshyar-woo-elements')]);
        $rep->add_control('text',['label'=>__('توضیحات','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXTAREA]);
        $rep->add_control('image',['label'=>__('تصویر','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::MEDIA]);
        $rep->add_control('button',['label'=>__('متن دکمه','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('مشاهده','hooshyar-woo-elements')]);
        $rep->add_control('url',['label'=>__('لینک','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::URL]);
        $this->add_control('slides',['label'=>__('مجموعه اسلایدها','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::REPEATER,'fields'=>$rep->get_controls(),'default'=>[],'title_field'=>'{{{ title }}}']);
        $this->add_control('autoplay',['label'=>__('حرکت خودکار','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes']);
        $this->end_controls_section();
        $this->start_controls_section('style',['label'=>__('استایل','hooshyar-woo-elements'),'tab'=>\Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('slide_radius',['label'=>__('گردی قاب','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'range'=>['px'=>['min'=>0,'max'=>50]],'default'=>['size'=>20],'selectors'=>['{{WRAPPER}} .hyw-slide'=>'border-radius:{{SIZE}}px;']]);
        $this->add_responsive_control('slide_height',['label'=>__('ارتفاع اسلاید','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px','vh'],'range'=>['px'=>['min'=>220,'max'=>800],'vh'=>['min'=>25,'max'=>90]],'default'=>['size'=>400],'selectors'=>['{{WRAPPER}} .hyw-slide'=>'min-height:{{SIZE}}{{UNIT}};']]);
        $this->end_controls_section();$this->register_common_style_controls();
    }
    protected function render(){
        $s=$this->get_settings_for_display();$slides=$s['slides']??[];if(!$slides)return;
        echo '<div class="hyw-widget hyw-slider" data-autoplay="'.(($s['autoplay']??'')==='yes'?'1':'0').'"><div class="hyw-slider-track">';
        foreach($slides as $slide){$img=$slide['image']['url']??'';echo '<article class="hyw-slide"'.($img?' style="background-image:url('.esc_url($img).')"':'').'><div class="hyw-slide-copy"><h3>'.esc_html($slide['title']??'').'</h3><p>'.esc_html($slide['text']??'').'</p>';
            if(!empty($slide['button']))echo '<a href="'.esc_url($slide['url']['url']??'#').'">'.esc_html($slide['button']).'</a>';
            echo '</div></article>';
        }echo '</div><div class="hyw-slider-controls"><button type="button" class="hyw-slider-prev" aria-label="قبلی">‹</button><div class="hyw-slider-dots"></div><button type="button" class="hyw-slider-next" aria-label="بعدی">›</button></div></div>';
    }
}
