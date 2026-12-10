(() => {
 'use strict';
 document.querySelectorAll('[data-home-highlight]').forEach(panel=>{
  const slides=Array.from(panel.querySelectorAll('[data-highlight-slide]'));
  if(panel.dataset.highlightReady)return;
  panel.dataset.highlightReady='1';
  if(slides.length<2)return;
  let index=0,paused=matchMedia('(prefers-reduced-motion: reduce)').matches,timer;
  const pauseButton=panel.querySelector('[data-highlight-pause]');
  const dots=Array.from(panel.querySelectorAll('[data-highlight-dot]'));
  const show=next=>{ index=(next+slides.length)%slides.length;slides.forEach((slide,i)=>{slide.hidden=i!==index;});dots.forEach((dot,i)=>dot.setAttribute('aria-current',i===index?'true':'false')); };
  const schedule=()=>{clearInterval(timer);if(!paused)timer=setInterval(()=>{
   if(document.hidden||panel.matches(':hover')||panel.contains(document.activeElement)||document.querySelector('.fishing-modal:not([hidden])'))return;
   show(index+1);
  },6000);};
  panel.querySelector('[data-highlight-prev]').addEventListener('click',()=>{show(index-1);schedule();});
  panel.querySelector('[data-highlight-next]').addEventListener('click',()=>{show(index+1);schedule();});
  dots.forEach((dot,i)=>dot.addEventListener('click',()=>{show(i);schedule();}));
  const updatePause=()=>{pauseButton.textContent=paused?'▶':'Ⅱ';pauseButton.setAttribute('aria-label',paused?'Включить автоматическую смену':'Остановить автоматическую смену');};
  if(pauseButton)pauseButton.addEventListener('click',()=>{paused=!paused;updatePause();schedule();});
  let start=null,swiped=false;
  panel.addEventListener('touchstart',e=>{start=e.touches[0].clientX;swiped=false;},{passive:true});
  panel.addEventListener('touchend',e=>{if(start!==null&&Math.abs(e.changedTouches[0].clientX-start)>50){swiped=true;show(index+(e.changedTouches[0].clientX<start?1:-1));schedule();}start=null;},{passive:true});
  panel.addEventListener('click',e=>{if(swiped&&e.target.closest('.home-highlights__link')){e.preventDefault();e.stopPropagation();swiped=false;}},true);
  if(pauseButton)updatePause();show(0);schedule();
 });
})();
