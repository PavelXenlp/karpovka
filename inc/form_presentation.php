<?php
if (!defined('ABSPATH')) exit;
add_action('wp_head',function(){ ?>
<style id="karpovka-form-presentation">
form,form :is(input,textarea,select,button,fieldset),.c-form-layout__form-wrap,.site-modal__dialog,.form-background,.f-form,.acc-form,.r-form,.house-booking,.contacts2__form,.kp-service-request__form,.accommodation-travelline__dialog,.kp-calendar{border-radius:0!important;box-shadow:none!important}
.site-modal form [type=submit]{display:block;width:100%;box-sizing:border-box}
.site-modal .c-form{padding:0!important;border:0;background:transparent}
.acc-booking--photo .acc-form.c-form-layout__form-wrap{padding:0!important}
.c-form-layout__label,:is(.c-form-section,.c-cta-review,.acc-booking,.f-form-section,.kp-service-request) .eyebrow{padding-left:0!important}
.c-form-layout__label::before,.c-form-layout__label::after,.c-form-layout__form-wrap::before,.c-form-layout__form-wrap::after,.c-cta-review__or::before,.c-cta-review__or::after,
:is(.c-form-section,.c-cta-review,.acc-booking,.f-form-section,.kp-service-request) .eyebrow::before,
:is(.c-form-section,.c-cta-review,.acc-booking,.f-form-section,.kp-service-request) .eyebrow::after{display:none!important;content:none!important}
.c-form-section,.c-cta-review,.acc-booking,.f-form-section,.kp-service-request,.c-form-layout,.c-cta-review__inner,.c-cta-review__layout,.acc-booking__inner{box-shadow:none!important}
.kp-service-request .c-form-layout__contacts a{font-size:18px}
@media(max-width:600px){
 :is(.c-form-section,.kp-service-request,.acc-booking,.c-cta-review,.f-form-section){padding-left:0!important;padding-right:0!important}
 :is(.c-form-section,.kp-service-request,.acc-booking,.c-cta-review,.f-form-section)>.container{padding-left:12px!important;padding-right:12px!important}
 .c-form-layout__form-wrap{width:100%!important;min-width:0}
 :is(.c-form,.f-form,.acc-form,.r-form,.house-booking){padding:20px 16px!important}
 .site-modal__dialog{padding:0!important}
 .site-modal__body{padding:26px 16px!important}
 .site-modal .c-form{padding:0!important}
}
@media(max-width:399.98px){.hero .hero__title{font-size:52px!important}}
</style>
<?php },100);

add_action('wp_footer',function(){
    if(!in_array(get_page_template_slug(get_the_ID()),['dining.php','events.php'],true))return;
    $feedback_modal_only=true;
    include dirname(__DIR__).'/includes/feedback.php';
    ?>
<script>
(()=>{
 const modal=document.getElementById('site-modal-cafe-event');if(!modal)return;document.body.append(modal);let trigger;
 const close=()=>{if(modal.hidden)return;modal.hidden=true;window.__unlockScroll?.();trigger?.focus({preventScroll:true});};
 document.addEventListener('click',event=>{
   const closer=event.target.closest('[data-cafe-event-close]');if(closer?.closest('#site-modal-cafe-event')){event.preventDefault();event.stopImmediatePropagation();close();return;}
   const button=event.target.closest('a,button');if(!button)return;
   if(button.closest('#site-modal-cafe-event'))return;
   if(!button.matches('[data-open-cafe-event]')&&!/обсудить\s+(?:мероприяти|событи)/iu.test(button.textContent))return;
   event.preventDefault();event.stopImmediatePropagation();if(!modal.hidden)return;trigger=button;
   const details=button.closest('.dining-modal,.events-modal');if(details&&!details.hidden){details.hidden=true;window.__unlockScroll?.();}
   modal.hidden=false;modal.scrollTop=0;window.__lockScroll?.();modal.querySelector('[name=name]')?.focus({preventScroll:true});
 },true);
 document.addEventListener('keydown',event=>{if(modal.hidden)return;if(event.key==='Escape'){event.preventDefault();event.stopImmediatePropagation();close();}if(event.key==='Tab'){const items=modal.querySelectorAll('button:not(:disabled),input:not([type=hidden]):not(:disabled),textarea,select,a[href]'),first=items[0],last=items[items.length-1];if(event.shiftKey&&document.activeElement===first){event.preventDefault();last?.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first?.focus();}}},true);
})();
</script>
<?php },100);
