<?php
if (!defined('ABSPATH')) exit;

add_action('wp_footer','karpovka_render_mail_chooser',100);
function karpovka_render_mail_chooser() {
    static $rendered=false;
    if ($rendered) return;
    $rendered=true;
    ?>
    <style id="karpovka-mail-chooser-css">
    .kp-mail-modal[hidden]{display:none!important}
    .kp-mail-modal{position:fixed;inset:0;z-index:1400;overflow-y:auto;overscroll-behavior:contain;padding:32px 16px;box-sizing:border-box}
    .kp-mail-modal__overlay{position:fixed;inset:0;background:rgba(0,0,0,.7);backdrop-filter:blur(5px)}
    .kp-mail-modal__dialog{position:relative;max-width:520px;box-sizing:border-box;margin:clamp(16px,10vh,100px) auto;padding:36px 28px;background:#103b32;border:1px solid rgba(200,164,108,.5);color:#f8f5ee;border-radius:0}
    .kp-mail-modal__title{font:500 30px/1.2 var(--serif,Georgia,serif);margin:0 40px 12px 0;color:#f8f5ee}
    .kp-mail-modal__address{font-size:16px;line-height:1.6;color:#c8a46c;overflow-wrap:anywhere;user-select:text;margin:0 0 22px}
    .kp-mail-modal__actions{display:grid;gap:12px}
    .kp-mail-modal__actions .btn{width:100%;box-sizing:border-box;text-align:center;border-radius:0}
    .kp-mail-modal__close{position:absolute;top:14px;right:14px;width:34px;height:34px;background:transparent;border:1px solid rgba(200,164,108,.4);color:#c8a46c;cursor:pointer;font-size:26px;line-height:1;border-radius:0}
    .kp-mail-modal__hint{font:13px/1.6 var(--sans,sans-serif);color:rgba(248,245,238,.75);margin:18px 0 0}
    .kp-mail-modal__copy{background:none;border:0;color:#c8a46c;text-decoration:underline;text-underline-offset:3px;cursor:pointer;font:inherit;padding:0}
    .kp-mail-modal__status{font:13px/1.6 var(--sans,sans-serif);margin:8px 0 0;min-height:20px}
    .kp-mail-modal :focus-visible{outline:2px solid #c8a46c;outline-offset:3px}
    @media(max-width:480px){.kp-mail-modal__dialog{padding:30px 20px}.kp-mail-modal__title{font-size:26px}}
    </style>
    <script id="karpovka-mail-chooser-js">
    (()=>{
      'use strict';
      if(window.karpovkaMailChooserReady)return;window.karpovkaMailChooserReady=true;
      let modal,trigger,recipient='',lockedByTheme=false,previousOverflow='';
      const close=()=>{
        if(!modal||modal.hidden)return;
        modal.hidden=true;
        if(lockedByTheme)window.__unlockScroll();else document.body.style.overflow=previousOverflow;
        if(trigger?.isConnected)trigger.focus({preventScroll:true});
      };
      const create=()=>{
        modal=document.createElement('div');modal.className='kp-mail-modal';modal.hidden=true;
        modal.innerHTML='<div class="kp-mail-modal__overlay" data-mail-close></div><div class="kp-mail-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="kp-mail-title" tabindex="-1"><button class="kp-mail-modal__close" type="button" data-mail-close aria-label="Закрыть">×</button><h2 class="kp-mail-modal__title" id="kp-mail-title">Как вам удобно написать?</h2><p class="kp-mail-modal__address" data-mail-address></p><div class="kp-mail-modal__actions"><a class="btn btn--gold" data-mail-yandex>Яндекс Почта</a><a class="btn btn--ghost" data-mail-gmail>Gmail</a><a class="btn btn--ghost" data-mail-app>Почтовое приложение</a></div><p class="kp-mail-modal__hint">Если приложение не открывается, выберите Яндекс Почту или Gmail. Для веб-почты может потребоваться вход в свой аккаунт.</p><p class="kp-mail-modal__hint"><button type="button" class="kp-mail-modal__copy" data-mail-copy>Скопировать адрес</button></p><p class="kp-mail-modal__status" role="status" aria-live="polite" data-mail-status></p></div>';
        document.body.append(modal);
        modal.addEventListener('click',async event=>{
          if(event.target.closest('[data-mail-close]')){close();return;}
          if(event.target.closest('[data-mail-yandex],[data-mail-gmail],[data-mail-app]')){close();return;}
          if(!event.target.closest('[data-mail-copy]'))return;
          let copied=false;
          try{await navigator.clipboard.writeText(recipient);copied=true;}catch{
            const input=document.createElement('textarea');input.value=recipient;input.style.cssText='position:fixed;opacity:0;width:1px;height:1px';modal.append(input);input.select();
            try{copied=document.execCommand('copy');}catch{}input.remove();
          }
          modal.querySelector('[data-mail-status]').textContent=copied?'Адрес скопирован':'Не удалось скопировать. Выделите адрес выше и скопируйте вручную.';
        });
        document.addEventListener('keydown',event=>{
          if(modal.hidden)return;
          if(event.key==='Escape'){event.preventDefault();event.stopPropagation();close();return;}
          if(event.key!=='Tab')return;
          const items=Array.from(modal.querySelectorAll('button,a[href]'));const first=items[0],last=items[items.length-1];
          if(event.shiftKey&&(document.activeElement===first||document.activeElement===modal.querySelector('[role="dialog"]'))){event.preventDefault();last.focus();}
          else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
        });
      };
      document.addEventListener('click',event=>{
        const link=event.target.closest('a[href]');
        if(!link||link.closest('.kp-mail-modal')||event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
        const href=link.getAttribute('href')||'';
        if(!/^mailto:/i.test(href))return;
        let address;
        try{address=decodeURIComponent(href.slice(7).split('?')[0]).trim();}catch{return;}
        if(!address||/[\r\n]/.test(address)||!address.split(/[,;]/).every(item=>/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(item.trim())))return;
        event.preventDefault();
        if(!modal)create();trigger=link;recipient=address;
        modal.querySelector('[data-mail-address]').textContent=address;
        modal.querySelector('[data-mail-yandex]').href='https://mail.yandex.ru/compose?mailto='+encodeURIComponent(href);
        modal.querySelector('[data-mail-gmail]').href='https://mail.google.com/mail/?extsrc=mailto&url='+encodeURIComponent(href);
        modal.querySelector('[data-mail-app]').href=href;
        modal.querySelector('[data-mail-status]').textContent='';
        if(modal.hidden){
          lockedByTheme=typeof window.__lockScroll==='function'&&typeof window.__unlockScroll==='function';
          if(lockedByTheme)window.__lockScroll();else{previousOverflow=document.body.style.overflow;document.body.style.overflow='hidden';}
          modal.hidden=false;
        }
        modal.scrollTop=0;modal.querySelector('[role="dialog"]').focus({preventScroll:true});
      },true);
    })();
    </script>
    <?php
}
