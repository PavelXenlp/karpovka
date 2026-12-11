<?php
if (!defined('ABSPATH')) exit;
add_action('wp_footer',function(){ ?>
<style>
.kp-success[hidden]{display:none!important}.kp-success{position:fixed;inset:0;z-index:1800;overflow-y:auto;padding:30px 16px;box-sizing:border-box;overscroll-behavior:contain}.kp-success__shade{position:fixed;inset:0;background:#000a;backdrop-filter:blur(5px)}.kp-success__dialog{position:relative;box-sizing:border-box;max-width:510px;margin:clamp(20px,12vh,110px) auto;padding:48px 30px 30px;text-align:center;background:#0e332b;border:1px solid #c8a46c80;color:#f8f5ee}.kp-success__icon{display:grid;place-items:center;width:88px;height:88px;margin:0 auto 24px;background:#c8a46c22;color:#c8a46c;border-radius:50%}.kp-success__title{font:500 30px/1.2 var(--serif,Georgia,serif);margin:0 0 16px}.kp-success__text{font-size:16px;line-height:1.6;margin:0 0 26px}.kp-success__cross{position:absolute;right:14px;top:10px;background:none;border:0;color:#c8a46c;font-size:30px;cursor:pointer}.kp-success :focus-visible{outline:2px solid #c8a46c;outline-offset:3px}.site-submission-message.is-error,[data-cert-status].is-error{color:#8c0505!important}
</style>
<script>
(()=>{
 if(window.karpovkaShowSubmissionSuccess)return;
 let popup,previous,overflow='',themeLock=false;
 const close=()=>{if(!popup||popup.hidden)return;popup.hidden=true;if(themeLock)window.__unlockScroll();else document.body.style.overflow=overflow;if(previous?.isConnected&&!previous.closest('[hidden]'))previous.focus({preventScroll:true});};
 window.karpovkaShowSubmissionSuccess=(form)=>{
   previous=form?.querySelector('[type="submit"]')||document.activeElement;
   const parent=form?.closest('.site-modal');if(parent&&!parent.hidden){parent.hidden=true;parent.classList.remove('is-closing');window.__unlockScroll?.();}
   form?.querySelector('[data-submission-message]')?.remove();
   if(!popup){popup=document.createElement('div');popup.className='kp-success';popup.hidden=true;popup.innerHTML='<div class="kp-success__shade" data-success-close></div><div class="kp-success__dialog" role="dialog" aria-modal="true" aria-labelledby="kp-success-title" aria-describedby="kp-success-text" tabindex="-1"><button type="button" class="kp-success__cross" data-success-close aria-label="Закрыть">×</button><div class="kp-success__icon"><svg width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m10 25 9 9 20-23"/></svg></div><h2 class="kp-success__title" id="kp-success-title">Заявка успешно отправлена!</h2><p class="kp-success__text" id="kp-success-text">Администратор скоро с вами свяжется!</p><button class="btn btn--gold" type="button" data-success-close>Закрыть</button></div>';document.body.append(popup);popup.addEventListener('click',e=>{if(e.target.closest('[data-success-close]'))close();});document.addEventListener('keydown',e=>{if(popup.hidden)return;if(e.key==='Escape'){e.preventDefault();e.stopImmediatePropagation();close();}if(e.key==='Tab'){const items=popup.querySelectorAll('button'),first=items[0],last=items[items.length-1];if(e.shiftKey&&(document.activeElement===first||document.activeElement===popup.querySelector('[role=dialog]'))){e.preventDefault();last.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}}},true);}
   if(popup.hidden){themeLock=typeof window.__lockScroll==='function'&&typeof window.__unlockScroll==='function';if(themeLock)window.__lockScroll();else{overflow=document.body.style.overflow;document.body.style.overflow='hidden';}popup.hidden=false;}
   popup.scrollTop=0;popup.querySelector('[role=dialog]').focus({preventScroll:true});
 };
})();
</script>
<?php },6);
