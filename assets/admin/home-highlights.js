(() => {
 'use strict';
 if(window.karpovkaHighlightsAdminReady)return;
 window.karpovkaHighlightsAdminReady=true;
 document.addEventListener('change',event=>{
  if(!event.target.matches('[data-kph-interaction]'))return;
  const row=event.target.closest('.kp-highlight-row'),direct=event.target.value==='link';
  row.querySelectorAll('[data-kph-modal-fields]').forEach(fields=>{fields.hidden=direct;});
  row.querySelector('[data-kph-direct-fields]').hidden=!direct;
 });
 document.addEventListener('click', event => {
  const button=event.target.closest('button');
  const panel=button?.closest('[data-kph-panel]');
  if(!panel)return;
  if(!button.matches('[data-kph-condition-delete],[data-kph-condition-add],[data-kph-add],[data-kph-toggle],[data-kph-delete],[data-kph-up],[data-kph-down],[data-kph-media]'))return;
  event.preventDefault();
  event.stopPropagation();
  const rows=panel.querySelector('[data-kph-rows]');
  const row=button.closest('.kp-highlight-row');
  if(button.hasAttribute('data-kph-condition-delete'))button.closest('[data-kph-condition]').remove();
  if(button.hasAttribute('data-kph-condition-add')){
   const list=row.querySelector('[data-kph-conditions]');
   const next=Array.from(list.querySelectorAll('input[name]')).reduce((max,input)=>Math.max(max,Number(input.name.match(/\[conditions\]\[(\d+)\]/)?.[1]??-1)),-1)+1;
   const wrapper=document.createElement('div');wrapper.className='ofs-cond-row';wrapper.dataset.kphCondition='';
   for(const [key,placeholder] of [['icon','fa-regular fa-calendar'],['text','Пн — Чт']]){
    const input=document.createElement('input');input.type='text';input.name=`${list.dataset.prefix}[conditions][${next}][${key}]`;input.placeholder=placeholder;input.setAttribute('aria-label',key==='icon'?'Иконка условия':'Текст условия');wrapper.append(input);
   }
   const remove=document.createElement('button');remove.type='button';remove.className='button';remove.dataset.kphConditionDelete='';remove.textContent='−';remove.setAttribute('aria-label','Удалить условие');wrapper.append(remove);list.append(wrapper);
  }
  if(button.hasAttribute('data-kph-add')){
   const next=Array.from(rows.querySelectorAll('input[name]')).reduce((max,input)=>Math.max(max,Number(input.name.match(/\[slides\]\[(\d+)\]/)?.[1]??-1)), -1)+1;
   rows.insertAdjacentHTML('beforeend',panel.querySelector('template').innerHTML.replaceAll('__INDEX__',String(next)));
  }
  if(button.hasAttribute('data-kph-toggle')){
   const input=row.querySelector('[data-kph-hidden]');
   const hidden=input.value!=='1'; input.value=hidden?'1':'0';
   button.textContent=hidden?'Показать':'Скрыть';
   const fields=row.querySelector('fieldset'); fields.inert=hidden;
   fields.style.opacity=hidden?'.45':''; fields.style.pointerEvents=hidden?'none':'';
   row.querySelector('[data-kph-status]').hidden=!hidden;
  }
  if(button.hasAttribute('data-kph-delete')&&confirm('Удалить слайд? Для сохранения данных используйте «Скрыть».'))row.remove();
  if(button.hasAttribute('data-kph-up')&&row.previousElementSibling)rows.insertBefore(row,row.previousElementSibling);
  if(button.hasAttribute('data-kph-down')&&row.nextElementSibling)rows.insertBefore(row.nextElementSibling,row);
  if(button.hasAttribute('data-kph-media')){
   const frame=wp.media({title:'Изображение слайда',multiple:false,library:{type:'image'}});
   frame.on('select',()=>{button.parentElement.querySelector('input').value=frame.state().get('selection').first().toJSON().url;}); frame.open();
  }
 },true);
})();
