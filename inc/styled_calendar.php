<?php
if (!defined('ABSPATH')) exit;
add_action('wp_footer',function(){ ?>
<style>
.kp-calendar[hidden]{display:none!important}.kp-calendar{position:fixed;z-index:1900;box-sizing:border-box;width:320px;max-width:calc(100vw - 16px);max-height:calc(100dvh - 16px);overflow-y:auto;padding:18px;background:#0e332b;color:#f8f5ee;border:1px solid #c8a46c80;box-shadow:0 16px 48px #0007;font:14px/1.4 var(--sans,sans-serif);border-radius:0}
.kp-calendar__head{display:grid;grid-template-columns:32px 1fr 32px;gap:8px;align-items:center;margin-bottom:16px}.kp-calendar__month{text-align:center;text-transform:capitalize;color:#c8a46c;font-weight:600}.kp-calendar button{font:inherit;cursor:pointer;border-radius:0}.kp-calendar__nav{height:32px;border:1px solid #c8a46c55;background:transparent;color:#c8a46c;font-size:23px!important}.kp-calendar__week,.kp-calendar__grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px}.kp-calendar__week span{text-align:center;font-size:11px;color:#c8a46c;padding-bottom:8px}.kp-calendar__day{min-width:0;height:34px;padding:0;border:1px solid transparent;background:transparent;color:#f8f5ee}.kp-calendar__day:hover:not(:disabled),.kp-calendar__day:focus-visible{border-color:#c8a46c;background:#c8a46c22}.kp-calendar__day.is-today{border-color:#c8a46c66}.kp-calendar__day.is-selected{background:#c8a46c!important;color:#0e332b!important;border-color:#c8a46c}.kp-calendar button:disabled{opacity:.25;cursor:default}.kp-calendar__day.is-other{color:#8faaa0}.kp-calendar__footer{display:flex;justify-content:space-between;gap:10px;margin-top:14px;padding-top:12px;border-top:1px solid #c8a46c33}.kp-calendar__footer button{padding:4px 0;background:none;color:#c8a46c;border:0;font-size:12px}.kp-calendar :focus-visible{outline:2px solid #c8a46c;outline-offset:2px}.kp-calendar__label{margin:0 0 12px;color:#c8a46c;font-size:12px}
form input[type=date]::-webkit-calendar-picker-indicator{pointer-events:none}
</style>
<script>
(()=>{
 if(window.karpovkaStyledCalendar)return;window.karpovkaStyledCalendar=true;
 let panel,input,view,trigger;
 const iso=d=>d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');
 const parse=s=>{if(!/^\d{4}-\d{2}-\d{2}$/.test(s||''))return null;const d=new Date(s+'T12:00:00');return !isNaN(d)&&iso(d)===s?d:null;};
 const min=()=>input.min||window.karpovkaFormToday||iso(new Date());
 const allowed=day=>day>=min()&&(!input.max||day<=input.max);
 const position=()=>{if(!panel||panel.hidden||!input)return;const r=input.getBoundingClientRect();if(r.bottom<0||r.top>innerHeight){close();return;}const w=panel.offsetWidth,h=panel.offsetHeight;panel.style.left=Math.max(8,Math.min(r.left,innerWidth-w-8))+'px';panel.style.top=Math.max(8,r.bottom+h+8<=innerHeight?r.bottom+8:r.top-h-8)+'px';};
 const close=(focus=false)=>{if(!panel||panel.hidden)return;panel.hidden=true;input?.setAttribute('aria-expanded','false');if(focus&&trigger?.isConnected)trigger.focus({preventScroll:true});};
 const choose=day=>{if(!allowed(day))return;input.value=day;input.dispatchEvent(new Event('input',{bubbles:true}));input.dispatchEvent(new Event('change',{bubbles:true}));close(true);};
 const render=()=>{
   const y=view.getFullYear(),m=view.getMonth(),first=new Date(y,m,1,12),offset=(first.getDay()+6)%7;
   panel.querySelector('[data-cal-month]').textContent=view.toLocaleDateString('ru-RU',{month:'long',year:'numeric'});
   const prevLast=iso(new Date(y,m,0,12)),nextFirst=iso(new Date(y,m+1,1,12));
   panel.querySelector('[data-cal-prev]').disabled=prevLast<min();panel.querySelector('[data-cal-next]').disabled=Boolean(input.max&&nextFirst>input.max);
   panel.querySelector('[data-cal-today]').disabled=!allowed(window.karpovkaFormToday||iso(new Date()));
   panel.querySelector('[data-cal-grid]').replaceChildren(...Array.from({length:42},(_,i)=>{
     const d=new Date(y,m,1-offset+i,12),value=iso(d),button=document.createElement('button');button.type='button';button.className='kp-calendar__day';button.dataset.calDay=value;button.textContent=d.getDate();button.disabled=!allowed(value);button.classList.toggle('is-other',d.getMonth()!==m);button.classList.toggle('is-today',value===(window.karpovkaFormToday||iso(new Date())));button.classList.toggle('is-selected',value===input.value);button.setAttribute('aria-label',d.toLocaleDateString('ru-RU',{day:'numeric',month:'long',year:'numeric'}));button.setAttribute('aria-pressed',String(value===input.value));return button;
   }));position();
 };
 const create=()=>{
   panel=document.createElement('div');panel.className='kp-calendar';panel.id='kp-calendar';panel.hidden=true;panel.setAttribute('role','dialog');panel.setAttribute('aria-label','Выбор даты');
   panel.innerHTML='<p class="kp-calendar__label" data-cal-label></p><div class="kp-calendar__head"><button type="button" class="kp-calendar__nav" data-cal-prev aria-label="Предыдущий месяц">‹</button><strong class="kp-calendar__month" data-cal-month aria-live="polite"></strong><button type="button" class="kp-calendar__nav" data-cal-next aria-label="Следующий месяц">›</button></div><div class="kp-calendar__week" aria-hidden="true"><span>Пн</span><span>Вт</span><span>Ср</span><span>Чт</span><span>Пт</span><span>Сб</span><span>Вс</span></div><div class="kp-calendar__grid" data-cal-grid></div><div class="kp-calendar__footer"><button type="button" data-cal-clear>Очистить</button><button type="button" data-cal-today>Сегодня</button><button type="button" data-cal-close>Готово</button></div>';
   document.body.append(panel);
   panel.addEventListener('click',e=>{const b=e.target.closest('button');if(!b||b.disabled)return;if(b.dataset.calDay){choose(b.dataset.calDay);return;}if(b.hasAttribute('data-cal-close'))close(true);if(b.hasAttribute('data-cal-clear')){input.value='';input.dispatchEvent(new Event('input',{bubbles:true}));input.dispatchEvent(new Event('change',{bubbles:true}));close(true);}if(b.hasAttribute('data-cal-today'))choose(window.karpovkaFormToday||iso(new Date()));if(b.hasAttribute('data-cal-prev')||b.hasAttribute('data-cal-next')){view=new Date(view.getFullYear(),view.getMonth()+(b.hasAttribute('data-cal-prev')?-1:1),1,12);render();}});
 };
 const open=field=>{
   if(field.disabled||field.readOnly||!field.form)return;
   if(panel&&!panel.hidden&&input===field){close();return;}
   if(!panel)create();if(input)input.setAttribute('aria-expanded','false');input=field;trigger=field;
   view=parse(input.value)||parse(min())||new Date();if(iso(view)<min())view=parse(min());if(input.max&&iso(view)>input.max)view=parse(input.max);
   panel.querySelector('[data-cal-label]').textContent=input.labels?.[0]?.textContent.trim()||'Выберите дату';
   input.setAttribute('aria-controls','kp-calendar');input.setAttribute('aria-expanded','true');panel.hidden=false;render();
 };
 document.addEventListener('pointerdown',e=>{if(e.target.matches('form input[type=date]')&&!e.target.disabled&&!e.target.readOnly)e.preventDefault();},true);
 document.addEventListener('click',e=>{if(e.target.matches('form input[type=date]')){e.preventDefault();e.stopImmediatePropagation();open(e.target);return;}if(panel&&!panel.hidden&&!panel.contains(e.target))close();},true);
 document.addEventListener('keydown',e=>{
   if(e.target.matches('form input[type=date]')&&['Enter',' ','ArrowDown'].includes(e.key)){e.preventDefault();e.stopImmediatePropagation();open(e.target);panel?.querySelector('.is-selected:not(:disabled),[data-cal-day]:not(:disabled)')?.focus();return;}
   if(!panel||panel.hidden)return;
   if(e.key==='Escape'){e.preventDefault();e.stopImmediatePropagation();close(true);return;}
   if(e.target.dataset.calDay&&['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(e.key)){e.preventDefault();const d=parse(e.target.dataset.calDay);d.setDate(d.getDate()+({ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7}[e.key]));const day=iso(d);if(allowed(day)){view=d;render();panel.querySelector('[data-cal-day="'+day+'"]')?.focus();}}
 },true);
 document.addEventListener('focusin',e=>{if(panel&&!panel.hidden&&e.target!==input&&!panel.contains(e.target))close();});
 document.addEventListener('submit',()=>close(),true);
 window.addEventListener('resize',position);document.addEventListener('scroll',position,true);
})();
</script>
<?php },5);
