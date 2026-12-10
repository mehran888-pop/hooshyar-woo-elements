(function($){'use strict';

// Sale countdowns use the product's scheduled WooCommerce sale end date.
function updateSaleTimers(){var now=Math.floor(Date.now()/1000);$('.hyw-sale-countdown[data-sale-end]').each(function(){var $el=$(this),end=parseInt($el.attr('data-sale-end'),10),left=end-now;if(!end||left<=0){$el.text('تخفیف به پایان رسید');return;}var d=Math.floor(left/86400),h=Math.floor((left%86400)/3600),m=Math.floor((left%3600)/60),s=left%60;var pad=function(n){return String(n).padStart(2,'0');};$el.find('b').text((d?d+' روز ':'')+pad(h)+':'+pad(m)+':'+pad(s));});}
updateSaleTimers();window.setInterval(updateSaleTimers,1000);

function notice($card,msg,error){var $n=$card.find('.hyw-feedback');if(!$n.length){$n=$card.children('.hyw-load-error');if(!$n.length)$n=$('<div class="hyw-load-error" role="status"></div>').appendTo($card);}$n.text(msg).toggleClass('is-error',!!error).addClass('is-visible');window.setTimeout(function(){$n.removeClass('is-visible');},3200);}
function getVariation($card){var vars=[];try{vars=JSON.parse($card.attr('data-variations')||'[]');}catch(e){}var attrs={};$card.find('.hyw-attribute').each(function(){attrs[$(this).data('attribute')]=$(this).val();});if(!Object.keys(attrs).length)return {id:0,attrs:{}};if(Object.keys(attrs).some(function(k){return !attrs[k];}))return null;var match=vars.find(function(v){return Object.keys(v.attributes).every(function(k){return !v.attributes[k]||v.attributes[k]===attrs[k];});});return match&&match.is_in_stock&&match.is_purchasable?{id:match.variation_id,attrs:attrs}:null;}
$(document).on('click','.hyw-qty-plus',function(){var $i=$(this).siblings('input');$i.val(Math.max(1,(parseInt($i.val(),10)||1)+1)).trigger('change');});
$(document).on('click','.hyw-qty-minus',function(){var $i=$(this).siblings('input');$i.val(Math.max(1,(parseInt($i.val(),10)||1)-1)).trigger('change');});
$(document).on('click','.hyw-fav',function(){$(this).toggleClass('is-active').text($(this).hasClass('is-active')?'♥':'♡');});
$(document).on('click','.hyw-add-cart',function(){var $btn=$(this),$card=$btn.closest('.hyw-product'),id=parseInt($card.data('product-id'),10),qty=Math.max(1,parseInt($card.find('.hyw-qty-input').val(),10)||1),v={id:0,attrs:{}};if($card.data('variable')){v=getVariation($card);if(!v){notice($card,HYWElements.choose,true);return;}}$btn.prop('disabled',true).addClass('is-loading');$.post(HYWElements.ajaxUrl,{action:'hyw_add_to_cart',nonce:HYWElements.nonce,product_id:id,quantity:qty,variation_id:v.id,variation:v.attrs}).done(function(resp){if(resp&&resp.fragments){$.each(resp.fragments,function(selector,html){$(selector).replaceWith(html);});$(document.body).trigger('added_to_cart',[resp.fragments,resp.cart_hash,$btn]);notice($card,HYWElements.added,false);}else if(resp&&resp.success){notice($card,HYWElements.added,false);}else{notice($card,(resp.data&&resp.data.message)||HYWElements.error,true);}}).fail(function(xhr){var m=xhr.responseJSON&&xhr.responseJSON.data&&xhr.responseJSON.data.message;notice($card,m||HYWElements.error,true);}).always(function(){$btn.prop('disabled',false).removeClass('is-loading');});});
$(document).on('click','.hyw-load-more',function(){loadMore($(this).closest('.hyw-widget'));});
function loadMore($widget){
 if($widget.data('loading')||$widget.data('finished'))return;
 var cfg={};try{cfg=JSON.parse($widget.find('.hyw-load-config').text());}catch(e){return;}
 var $btn=$widget.find('.hyw-load-more');$widget.data('loading',true);
 $btn.prop('disabled',true).addClass('is-loading').attr('aria-busy','true');
 $.post(HYWElements.ajaxUrl,{action:'hyw_load_products',nonce:cfg.nonce,mode:cfg.mode||'latest',offset:cfg.offset,limit:cfg.limit,settings:cfg.settings})
 .done(function(r){
   if(!r||!r.success||!r.data){$widget.find('.hyw-load-error').remove();$('<div class="hyw-load-error" role="status">بارگذاری محصولات انجام نشد. دوباره تلاش کنید.</div>').insertAfter($widget.find('[data-products-grid]'));return;}
   var d=r.data;
   if(d.html){$widget.find('.hyw-load-error').remove();$widget.find('[data-products-grid]').append(d.html);}
   cfg.offset+=parseInt(d.count||0,10);
   $widget.find('.hyw-load-config').text(JSON.stringify(cfg));
   if(!d.has_more||!d.count){$widget.data('finished',true);$btn.text('همه محصولات نمایش داده شدند').prop('disabled',true);}
 })
 .fail(function(){$widget.find('.hyw-load-error').remove();$('<div class="hyw-load-error" role="status">ارتباط با سرور برقرار نشد. دوباره تلاش کنید.</div>').insertAfter($widget.find('[data-products-grid]'));})
 .always(function(){
   $widget.data('loading',false);$btn.removeClass('is-loading').removeAttr('aria-busy');
   if(!$widget.data('finished'))$btn.prop('disabled',false);
 });
}
function initAutoLoad(){
 if(!('IntersectionObserver' in window))return;
 document.querySelectorAll('.hyw-load-sentinel').forEach(function(node){
  if(node.dataset.hywObserved)return;node.dataset.hywObserved='1';
  var observer=new IntersectionObserver(function(entries){
   entries.forEach(function(entry){if(entry.isIntersecting){var $w=$(entry.target).closest('.hyw-widget');loadMore($w);}});
  },{rootMargin:'300px 0px'});
  observer.observe(node);
 });
}
initAutoLoad();
$(document).on('click','.hyw-slider-next',function(){var $s=$(this).closest('.hyw-slider'),$t=$s.find('.hyw-slider-track');$t[0].scrollBy({left:-$t.innerWidth(),behavior:'smooth'});});
$(document).on('click','.hyw-slider-prev',function(){var $s=$(this).closest('.hyw-slider'),$t=$s.find('.hyw-slider-track');$t[0].scrollBy({left:$t.innerWidth(),behavior:'smooth'});});
$('.hyw-slider').each(function(){
 var $s=$(this),$track=$s.find('.hyw-slider-track'),count=$track.children().length,$dots=$s.find('.hyw-slider-dots');
 for(var i=0;i<count;i++)$dots.append('<button type="button" aria-label="رفتن به اسلاید '+(i+1)+'" data-slide="'+i+'"></button>');
 function active(){var w=$track.innerWidth()||1;var idx=Math.round(Math.abs($track[0].scrollLeft)/w);$dots.children().removeClass('is-active').eq(Math.min(idx,count-1)).addClass('is-active');}
 $track.on('scroll',active);$dots.on('click','button',function(){var idx=parseInt($(this).data('slide'),10)||0;$track[0].scrollTo({left:-idx*$track.innerWidth(),behavior:'smooth'});});
 active();
 if($s.data('autoplay')==1&&count>1){var timer=window.setInterval(function(){var idx=Math.round(Math.abs($track[0].scrollLeft)/($track.innerWidth()||1));$track[0].scrollTo({left:-((idx+1)%count)*$track.innerWidth(),behavior:'smooth'});},5000);$s.on('mouseenter focusin',function(){window.clearInterval(timer);});}
});
// Story viewer: one lightweight shared modal per page.
function closeStory(){ $('.hyw-story-modal').remove();$('body').removeClass('hyw-modal-open'); }
function openStory($widget,index){var data=[];try{data=JSON.parse($widget.find('.hyw-story-data').text());}catch(e){}if(!data.length)return;index=(index+data.length)%data.length;closeStory();var item=data[index];var $modal=$('<div class="hyw-story-modal" role="dialog" aria-modal="true"><div class="hyw-story-progress"><span></span></div><button class="hyw-story-close" aria-label="بستن">×</button><button class="hyw-story-prev" aria-label="قبلی">‹</button><div class="hyw-story-content"><img alt=""><strong></strong><a></a></div><button class="hyw-story-next" aria-label="بعدی">›</button></div>');function show(i){index=(i+data.length)%data.length;var x=data[index];$modal.find('img').attr({src:x.image,alt:x.title});$modal.find('strong').text(x.title);$modal.find('a').attr('href',x.url).text('مشاهده محصولات');$modal.find('.hyw-story-progress').html(data.map(function(_,n){return '<i class="'+(n<index?'done':n===index?'current':'')+'"></i>';}).join(''));}show(index);$('body').append($modal).addClass('hyw-modal-open');$modal.on('click','.hyw-story-close',closeStory).on('click','.hyw-story-prev',function(){show(index-1);}).on('click','.hyw-story-next',function(){show(index+1);}).on('click',function(e){if(e.target===this)closeStory();});$(document).on('keydown.hywstory',function(e){if(e.key==='Escape'){closeStory();$(document).off('keydown.hywstory');}if(e.key==='ArrowLeft')show(index+1);if(e.key==='ArrowRight')show(index-1);});}
$(document).on('click','.hyw-story',function(){openStory($(this).closest('.hyw-story-widget'),parseInt($(this).data('story-index'),10)||0);});
})(jQuery);
