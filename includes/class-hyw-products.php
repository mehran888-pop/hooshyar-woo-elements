<?php
if (!defined('ABSPATH')) exit;
class HYW_Products_Widget extends HYW_Widget_Base {
    protected $mode = 'latest';
    public function get_name(){return 'hyw-'.$this->mode.'-products';}
    public function get_title(){$titles=['sale'=>'محصولات تخفیف‌دار (هوشیار)','latest'=>'جدیدترین محصولات (هوشیار)','featured'=>'محصولات ویژه (هوشیار)','bestselling'=>'پرفروش‌ترین محصولات (هوشیار)','toprated'=>'محصولات برتر (هوشیار)']; return __($titles[$this->mode] ?? 'محصولات ووکامرس','hooshyar-woo-elements');}
    public function get_icon(){return $this->mode==='sale'?'eicon-price-list':'eicon-products';}
    protected function register_controls(){
        $this->start_controls_section('content',['label'=>__('محتوا و فیلترها','hooshyar-woo-elements')]);$this->add_heading_controls();
        $this->add_control('source_note',['type'=>\Elementor\Controls_Manager::RAW_HTML,'raw'=>$this->mode==='sale'?__('فقط محصولات دارای قیمت تخفیف فعال ووکامرس دریافت می‌شوند.','hooshyar-woo-elements'):__('محصولات بر اساس تاریخ انتشار، از جدیدترین به قدیمی‌ترین مرتب می‌شوند.','hooshyar-woo-elements')]);
        $cats=get_terms(['taxonomy'=>'product_cat','hide_empty'=>false]);$cat_opts=[];if(!is_wp_error($cats))foreach($cats as $t)$cat_opts[$t->term_id]=$t->name;
        $tags=get_terms(['taxonomy'=>'product_tag','hide_empty'=>false]);$tag_opts=[];if(!is_wp_error($tags))foreach($tags as $t)$tag_opts[$t->term_id]=$t->name;
        $this->add_control('categories',['label'=>__('فیلتر دسته‌بندی','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT2,'multiple'=>true,'options'=>$cat_opts,'label_block'=>true]);
        $this->add_control('tags',['label'=>__('فیلتر برچسب محصول','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT2,'multiple'=>true,'options'=>$tag_opts,'label_block'=>true]);
        $this->add_control('featured',['label'=>__('فقط محصولات ویژه','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'']);
        $this->add_control('stock_status',['label'=>__('وضعیت موجودی','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT,'options'=>[''=>'همه','instock'=>'فقط موجود','outofstock'=>'فقط ناموجود'],'default'=>'instock']);
        $this->add_control('limit_desktop',['label'=>__('تعداد نمایش اولیه در دسکتاپ','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::NUMBER,'min'=>1,'max'=>48,'default'=>8]);
        $this->add_control('limit_mobile',['label'=>__('تعداد نمایش اولیه در موبایل','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::NUMBER,'min'=>1,'max'=>24,'default'=>4]);
        if(in_array($this->mode,['latest','sale','featured','bestselling','toprated'],true)){
            $this->add_control('load_amount',['label'=>__('تعداد در هر بار بارگذاری','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::NUMBER,'min'=>1,'max'=>24,'default'=>4]);
            $this->add_control('load_mode',['label'=>__('روش بارگذاری','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT,'options'=>['button'=>'دکمه بارگذاری بیشتر','scroll'=>'اسکرول خودکار'],'default'=>'button']);
            $this->add_control('load_text',['label'=>__('متن دکمه','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>__('بارگذاری محصولات بیشتر','hooshyar-woo-elements')]);
        }
        $this->add_control('show_variations',['label'=>__('نمایش انتخاب ویژگی محصول متغیر','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes']);
        $this->add_control('show_quantity',['label'=>__('نمایش کنترل تعداد و سبد خرید','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes']);
        $this->add_control('show_sale_timer',['label'=>__('نمایش تایمر پایان تخفیف','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes']);
        if($this->mode==='sale')$this->add_control('sale_end_override',['label'=>__('زمان پایان کمپین (در صورت نداشتن زمان برای محصول)','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::DATE_TIME,'default'=>'','description'=>__('اگر برای محصول زمان پایان تخفیف ثبت نشده باشد، این زمان برای تایمر استفاده می‌شود.','hooshyar-woo-elements')]);
        $this->end_controls_section();
        $this->start_controls_section('layout',['label'=>__('چیدمان واکنش‌گرا','hooshyar-woo-elements'),'tab'=>\Elementor\Controls_Manager::TAB_CONTENT]);
        $this->add_responsive_control('columns',['label'=>__('تعداد ستون','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SELECT,'options'=>['1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴','5'=>'۵','6'=>'۶'],'desktop_default'=>'4','tablet_default'=>'3','mobile_default'=>'2','selectors'=>['{{WRAPPER}} .hyw-grid'=>'grid-template-columns:repeat({{VALUE}},minmax(0,1fr));']]);
        $this->add_control('card_radius',['label'=>__('گردی کارت‌ها','hooshyar-woo-elements'),'type'=>\Elementor\Controls_Manager::SLIDER,'size_units'=>['px'],'range'=>['px'=>['min'=>0,'max'=>30]],'default'=>['size'=>14],'selectors'=>['{{WRAPPER}} .hyw-product'=>'border-radius:{{SIZE}}{{UNIT}};']]);
        $this->end_controls_section();$this->register_common_style_controls();
    }
    private function query_args($s,$offset=0,$limit=null){
        $args=['status'=>'publish','limit'=>$limit?:max(1,(int)($s['limit_desktop']??8)),'orderby'=>'date','order'=>'DESC','return'=>'objects','paginate'=>false];
        if($this->mode==='sale')$args['include']=wc_get_product_ids_on_sale();
        if($this->mode==='featured')$args['featured']=true;
        if($this->mode==='bestselling')$args['orderby']='popularity';
        if($this->mode==='toprated')$args['orderby']='rating';
        if(!empty($s['categories']))$args['category']=array_map(function($id){$t=get_term((int)$id,'product_cat');return $t&&!is_wp_error($t)?$t->slug:'';},(array)$s['categories']);
        if(!empty($s['tags']))$args['tag']=array_map(function($id){$t=get_term((int)$id,'product_tag');return $t&&!is_wp_error($t)?$t->slug:'';},(array)$s['tags']);
        if(($s['stock_status']??'')!=='')$args['stock_status']=$s['stock_status'];
        if(($s['featured']??'')==='yes')$args['featured']=true;
        if($offset>0)$args['offset']=$offset;
        return $args;
    }
    protected function render(){
        $s=$this->get_settings_for_display();$desktop_limit=max(1,(int)($s['limit_desktop']??8));$mobile_limit=max(1,(int)($s['limit_mobile']??4));$limit=wp_is_mobile()?$mobile_limit:$desktop_limit;$products=wc_get_products($this->query_args($s,0,$limit));
        echo '<div class="hyw-widget hyw-products-widget '.(($s['font_source']??'inherit')==='global'?'hyw-font-global':'hyw-font-inherit').'" data-mode="'.esc_attr($this->mode).'">';$fallbacks=['sale'=>__('پیشنهادهای ویژه','hooshyar-woo-elements'),'latest'=>__('جدیدترین محصولات','hooshyar-woo-elements'),'featured'=>__('محصولات ویژه','hooshyar-woo-elements'),'bestselling'=>__('پرفروش‌ترین محصولات','hooshyar-woo-elements'),'toprated'=>__('محبوب‌ترین محصولات','hooshyar-woo-elements')];$this->render_heading($s,$fallbacks[$this->mode]??__('محصولات','hooshyar-woo-elements'));
        if(empty($products)){echo '<div class="hyw-empty">'.esc_html__('محصولی برای نمایش با فیلترهای انتخاب‌شده یافت نشد.','hooshyar-woo-elements').'</div></div>';return;}
        echo '<div class="hyw-grid" data-products-grid>';
        foreach($products as $product)$this->product_card($product,$s);
        echo '</div>';
        if(in_array($this->mode,['latest','sale','featured','bestselling','toprated'],true)){
            $payload=['mode'=>$this->mode,'settings'=>['categories'=>array_map('absint',(array)($s['categories']??[])),'tags'=>array_map('absint',(array)($s['tags']??[])),'stock_status'=>$s['stock_status']??'instock','featured'=>$s['featured']??'','show_variations'=>$s['show_variations']??'yes','show_quantity'=>$s['show_quantity']??'yes','show_sale_timer'=>$s['show_sale_timer']??'yes','sale_end_override'=>$s['sale_end_override']??''],'offset'=>$limit,'limit'=>max(1,(int)($s['load_amount']??4)),'nonce'=>wp_create_nonce('hyw_load_products')];
            echo '<script type="application/json" class="hyw-load-config">'.wp_json_encode($payload).'</script>';
            if(($s['load_mode']??'button')==='button')echo '<div class="hyw-load-wrap"><button type="button" class="hyw-load-more">'.esc_html($s['load_text']??__('بارگذاری محصولات بیشتر','hooshyar-woo-elements')).'</button></div>';
            else echo '<div class="hyw-load-sentinel" aria-hidden="true"></div>';
        }
        echo '</div>';
    }
}


class HYW_Sale_Products_Widget extends HYW_Products_Widget {
    protected $mode = 'sale';
}

class HYW_Latest_Products_Widget extends HYW_Products_Widget {
    protected $mode = 'latest';
}

class HYW_Featured_Products_Widget extends HYW_Products_Widget { protected $mode = 'featured'; }
class HYW_Bestselling_Products_Widget extends HYW_Products_Widget { protected $mode = 'bestselling'; }
class HYW_Top_Rated_Products_Widget extends HYW_Products_Widget { protected $mode = 'toprated'; }
