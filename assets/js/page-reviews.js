(() => {
 'use strict';
 const reducedMotion = () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
 document.querySelectorAll('[data-page-reviews]').forEach((section) => {
  let loading = false, scheduled = false;
  const grid = section.querySelector('[data-reviews-grid]');
  const measureCards = () => {
   scheduled=false;
   grid.querySelectorAll('.page-review').forEach((card)=>{
    const text=card.querySelector('[data-review-text]');
    const button=card.querySelector('[data-review-toggle-text]');
    if(!text||!button)return;
    button.hidden=true;
    button.hidden=text.scrollHeight<=text.clientHeight+1;
   });
  };
  const scheduleMeasure = () => {if(!scheduled){scheduled=true;requestAnimationFrame(measureCards);}};
  const prepareCards = scheduleMeasure;
  section.classList.add('is-enhanced');
  window.addEventListener('resize',scheduleMeasure);
  if(document.fonts?.ready)document.fonts.ready.then(scheduleMeasure);
  prepareCards();
  section.addEventListener('click', async (event) => {
   const more=event.target.closest('[data-reviews-more]');
   const pageLink=event.target.closest('[data-reviews-pagination] a');
   const topicLink=event.target.closest('[data-reviews-topic]');
   const link=more||pageLink||topicLink;
   if(!link||!section.contains(link)||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
   const nextUrl=new URL(link.href,window.location.href);
   if(nextUrl.origin!==window.location.origin)return;
   event.preventDefault();if(loading)return;
   const append=Boolean(more);
   const expected=Number(nextUrl.searchParams.get('reviews_page')||1);
   const expectedTopic=nextUrl.searchParams.get('review_topic')||'';
   const status=section.querySelector('[data-reviews-load-status]');
   const previousText=link.textContent;
   loading=true;section.setAttribute('aria-busy','true');link.setAttribute('aria-disabled','true');
   if(append)link.textContent='Загружаем отзывы…';status.textContent='';
   try{
    const response=await fetch(nextUrl.href,{credentials:'same-origin'});
    if(!response.ok)throw new Error('Не удалось загрузить отзывы. Попробуйте ещё раз.');
    const page=new DOMParser().parseFromString(await response.text(),'text/html');
    const incoming=page.querySelector('[data-page-reviews]');
    if(!incoming||Number(incoming.dataset.currentPage)!==expected||(incoming.dataset.topic||'')!==expectedTopic||(append&&expected!==Number(section.dataset.currentPage)+1))throw new Error('Не удалось открыть нужную страницу отзывов. Попробуйте ещё раз.');
    const cards=[...incoming.querySelectorAll('[data-reviews-grid] > article')];
    const controls=incoming.querySelector('.page-reviews__controls');
    if(!controls||(!cards.length&&Number(incoming.dataset.total)>0))throw new Error('Отзывы не найдены. Обновите страницу.');
    const nodes=cards.map((card)=>document.importNode(card,true));
    if(!nodes.length){const empty=document.createElement('p');empty.className='page-reviews__empty';empty.textContent='Пока нет отзывов по этой теме. Выберите другую.';nodes.push(empty);}
    const newControls=document.importNode(controls,true);
    const incomingFilters=incoming.querySelector('[data-reviews-filters]');
    const currentFilters=section.querySelector('[data-reviews-filters]');
    const newFilters=incomingFilters&&currentFilters?document.importNode(incomingFilters,true):null;
    if(append)grid.append(...nodes);else{grid.replaceChildren(...nodes);section.dataset.start=incoming.dataset.start;}
    section.dataset.currentPage=incoming.dataset.currentPage;section.dataset.total=incoming.dataset.total;section.dataset.topic=incoming.dataset.topic||'';
    section.querySelector('.page-reviews__controls').replaceWith(newControls);
    if(newFilters)currentFilters.replaceWith(newFilters);
    const shown=Number(section.dataset.start)-1+grid.querySelectorAll('.page-review').length;
    section.querySelector('[data-reviews-count]').textContent=Number(incoming.dataset.total)?`Показаны ${section.dataset.start}–${shown} из ${incoming.dataset.total} отзывов`:'Найдено 0 отзывов';
    prepareCards();
    if(!append){
     window.history.replaceState(window.history.state,'',nextUrl.href);
     section.setAttribute('tabindex','-1');section.focus({preventScroll:true});
     section.scrollIntoView({block:'start',behavior:reducedMotion()?'auto':'smooth'});
    }
   }catch(error){status.textContent=error.message||'Не удалось загрузить отзывы.';link.textContent=previousText;}
   finally{loading=false;section.removeAttribute('aria-busy');link.removeAttribute('aria-disabled');}
  });
 });
})();
