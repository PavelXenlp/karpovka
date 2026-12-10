/* Полный отзыв и единая внешняя прокрутка модальных окон. */
(() => {
 'use strict';
 const cards = '.page-review, [data-review], .c-review';
 const roots = '.site-modal, .review-modal, .map-modal, .acc-modal, .spa-prog-modal, .bath-modal, .dining-modal, .act-modal, .events-modal, .offers-modal, .fishing-modal';
 let modal, trigger;
 const prepare = (root) => {
  if(root.dataset.outerScrollReady)return;
  root.dataset.outerScrollReady='true';
  // Выводим окна из секций с transform/overflow, чтобы фон занимал весь экран.
  document.body.append(root);
  root.addEventListener('click',(event)=>{
   if(event.target===root)root.querySelector('[class$="__overlay"]')?.click();
  });
  new MutationObserver((changes)=>{
   if(changes.some((change)=>change.attributeName==='hidden')&&!root.hidden)root.scrollTop=0;
  }).observe(root,{attributes:true,attributeFilter:['hidden']});
 };
 document.querySelectorAll(roots).forEach(prepare);
 const close = () => {
  if(!modal||modal.hidden)return;
  modal.hidden=true;
  window.__unlockScroll();
  if(trigger?.isConnected)trigger.focus({preventScroll:true});
 };
 const open = (card) => {
  if(!modal){
   modal=document.createElement('div');
   modal.className='review-modal';modal.hidden=true;
   modal.innerHTML='<div class="review-modal__overlay" data-full-review-close></div><div class="review-modal__dialog" role="dialog" aria-modal="true" aria-label="Отзыв гостя" tabindex="-1"><button class="review-modal__close" type="button" data-full-review-close aria-label="Закрыть отзыв">×</button><div class="review-modal__stars"></div><div class="review-modal__text"></div><div class="review-modal__name"></div><div class="review-modal__date"></div></div>';
   prepare(modal);
   modal.addEventListener('click',(event)=>{if(event.target.closest('[data-full-review-close]'))close();});
  }
  const pick=(selector)=>card.querySelector(selector);
  modal.querySelector('.review-modal__stars').textContent=pick('.page-review__stars, .review__stars, .c-review__stars')?.textContent||'';
  const content=modal.querySelector('.review-modal__text');
  content.replaceChildren();
  const text=pick('[data-review-text], .review__text, .c-review__text');
  if(text)Array.from(text.childNodes).forEach((node)=>content.append(node.cloneNode(true)));
  content.querySelectorAll('svg').forEach((node)=>node.remove());
  modal.querySelector('.review-modal__name').textContent=pick('.page-review__author strong, .review__name, .c-review__name')?.textContent||'Гость';
  modal.querySelector('.review-modal__date').textContent=pick('.page-review__date, .review__date, .c-review__date')?.textContent||'';
  trigger=card;card.setAttribute('tabindex','0');
  if(modal.hidden){modal.hidden=false;window.__lockScroll();}
  modal.scrollTop=0;
  modal.querySelector('.review-modal__dialog').focus({preventScroll:true});
 };
 document.querySelectorAll(cards).forEach((card)=>{
  card.setAttribute('tabindex','0');card.setAttribute('aria-haspopup','dialog');
 });
 document.addEventListener('click',(event)=>{
  const card=event.target.closest(cards);
  if(!card||event.target.closest('a')||window.getSelection()?.toString())return;
  event.preventDefault();open(card);
 });
 document.addEventListener('keydown',(event)=>{
  if(!modal?.hidden&&modal){
   if(event.key==='Escape'){event.preventDefault();close();return;}
   if(event.key==='Tab'){
    const buttons=modal.querySelectorAll('button, a[href], input, textarea, select, [tabindex="0"]');
    const first=buttons[0],last=buttons[buttons.length-1];
    if(event.shiftKey&&(document.activeElement===first||document.activeElement===modal.querySelector('[role="dialog"]'))){event.preventDefault();last.focus();}
    else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
   }
  }
  const card=event.target.closest(cards);
  if(card&&event.target===card&&(event.key==='Enter'||event.key===' ')){event.preventDefault();open(card);}
 });
})();
