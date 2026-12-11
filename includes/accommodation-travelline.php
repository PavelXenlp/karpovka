<?php if (!defined('ABSPATH')) exit; ?>
<div class="accommodation-travelline" id="accommodation-travelline" hidden>
  <div class="accommodation-travelline__overlay" data-close-travelline></div>
  <div class="accommodation-travelline__dialog" role="dialog" aria-modal="true" aria-labelledby="accommodation-travelline-title" tabindex="-1">
    <div class="accommodation-travelline__head"><h2 id="accommodation-travelline-title">Подобрать проживание</h2><button type="button" data-close-travelline aria-label="Закрыть форму бронирования">×</button></div>
    <?php include dirname(__DIR__).'/scripts/search_form-ru.html'; ?>
    <p class="accommodation-travelline__fallback">Если форма не загрузилась, <a href="<?php echo esc_url(karpovka_template_url('page_booking.php','/booking/')); ?>">откройте страницу бронирования</a>.</p>
  </div>
</div>
<style>
.accommodation-travelline[hidden]{display:none!important}.accommodation-travelline{position:fixed;inset:0;z-index:1500;overflow-y:auto;overscroll-behavior:contain;padding:32px 16px;box-sizing:border-box;text-align:left}.accommodation-travelline__overlay{position:fixed;inset:0;background:#000a;backdrop-filter:blur(5px)}.accommodation-travelline__dialog{position:relative;max-width:1100px;width:100%;box-sizing:border-box;margin:clamp(16px,10vh,90px) auto;padding:32px;background:#0e332b;border:1px solid #c8a46c77;color:#f8f5ee}.accommodation-travelline__head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:20px;color:#c8a46c}.accommodation-travelline__head h2{margin:0;font:500 clamp(24px,3vw,34px)/1.2 var(--serif,Georgia,serif)}.accommodation-travelline__head button{font-size:30px;color:#c8a46c;cursor:pointer;background:none;border:0;padding:4px 8px}.accommodation-travelline__fallback{margin:16px 0 0;font-size:12px;line-height:1.6;color:#f8f5ee}.accommodation-travelline__fallback a{color:#c8a46c;text-decoration:underline}.accommodation-travelline .tl-container{padding:12px 18px}.accommodation-travelline :focus-visible{outline:2px solid #c8a46c;outline-offset:3px}@media(max-width:600px){.accommodation-travelline{padding:16px 10px}.accommodation-travelline__dialog{padding:22px 16px}.accommodation-travelline .tl-container{padding:10px}}
</style>
<script>
(()=>{
 const panel=document.getElementById('accommodation-travelline');if(!panel||panel.dataset.ready)return;panel.dataset.ready='1';
 document.body.append(panel);
 const triggers=document.querySelectorAll('[data-open-travelline]');let trigger,themeLock=false,oldOverflow='';
 const close=()=>{if(panel.hidden)return;panel.hidden=true;triggers.forEach(button=>button.setAttribute('aria-expanded','false'));if(themeLock)window.__unlockScroll();else document.body.style.overflow=oldOverflow;trigger?.focus({preventScroll:true});};
 const open=button=>{if(!panel.hidden)return;trigger=button;panel.hidden=false;triggers.forEach(button=>button.setAttribute('aria-expanded','true'));themeLock=typeof window.__lockScroll==='function'&&typeof window.__unlockScroll==='function';if(themeLock)window.__lockScroll();else{oldOverflow=document.body.style.overflow;document.body.style.overflow='hidden';}panel.scrollTop=0;panel.querySelector('[role=dialog]').focus({preventScroll:true});requestAnimationFrame(()=>window.dispatchEvent(new Event('resize')));};
 triggers.forEach(button=>button.addEventListener('click',()=>open(button)));
 panel.querySelectorAll('[data-close-travelline]').forEach(button=>button.addEventListener('click',close));
 document.addEventListener('keydown',event=>{if(panel.hidden)return;if(event.key==='Escape'){event.preventDefault();event.stopImmediatePropagation();close();return;}if(event.key==='Tab'){const items=panel.querySelectorAll('button,a[href],iframe'),first=items[0],last=items[items.length-1];if(event.shiftKey&&(document.activeElement===first||document.activeElement===panel.querySelector('[role=dialog]'))){event.preventDefault();last?.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first?.focus();}}},true);
})();
</script>
