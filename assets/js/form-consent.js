(() => {
 'use strict';
 if(window.karpovkaForms)return;
 let serial=0;
 const errorSlots=new WeakMap(),groupSlots=new WeakMap(),slotAnchors=new Map();
 const placeErrorSlot=slot=>{
  const anchor=slotAnchors.get(slot);if(!anchor?.isConnected||!slot.isConnected)return;
  const rect=anchor.getBoundingClientRect(),parent=slot.offsetParent;
  if(parent){const bounds=parent.getBoundingClientRect();slot.style.left=(rect.left-bounds.left+parent.scrollLeft-parent.clientLeft)+'px';slot.style.top=(rect.bottom-bounds.top+parent.scrollTop-parent.clientTop)+'px';}
  else{slot.style.left=(rect.left+scrollX)+'px';slot.style.top=(rect.bottom+scrollY)+'px';}
  slot.style.width=rect.width+'px';
 };
 window.addEventListener('resize',()=>slotAnchors.forEach((anchor,slot)=>placeErrorSlot(slot)));
 const ensureErrorSlot=input=>{
  if(!input?.name||['hidden','submit','button','reset','file'].includes(input.type))return null;
  if(input.type==='radio'&&input.name!=='rating')return null;
  if(input.type==='checkbox'&&!['consent','publication_consent'].includes(input.name))return null;
  if(errorSlots.get(input)?.isConnected)return errorSlots.get(input);
  const grouped=['checkbox','radio'].includes(input.type)?input.closest('[data-form-consent],[data-site-rating]'):null;
  if(grouped&&groupSlots.get(grouped)?.isConnected){errorSlots.set(input,groupSlots.get(grouped));return groupSlots.get(grouped);}
  const slot=document.createElement('span');slot.className='kp-field-error-slot';
  const anchor=grouped||input,host=anchor.parentElement;if(host&&getComputedStyle(host).position==='static')host.style.position='relative';anchor.insertAdjacentElement('afterend',slot);slotAnchors.set(slot,anchor);placeErrorSlot(slot);errorSlots.set(input,slot);if(grouped)groupSlots.set(grouped,slot);return slot;
 };
 const field=(form,name)=>Array.from(form.elements).find(node=>node.name===name);
 const pending=form=>['1','true'].includes(form.dataset.submitting);
 const sync=form=>{
  const consent=form.querySelector('[data-personal-consent]');if(!consent||pending(form))return;
  form.querySelectorAll('[type="submit"]').forEach(button=>{button.disabled=!consent.checked;});
 };
 const clearErrors=form=>{
  form.querySelectorAll('.kp-field-error').forEach(node=>node.remove());
  form.querySelectorAll('[data-kp-invalid]').forEach(node=>{
   node.removeAttribute('aria-invalid');
   const ids=(node.getAttribute('aria-describedby')||'').split(' ').filter(id=>id&&!id.startsWith('kp-field-error-'));
   if(ids.length)node.setAttribute('aria-describedby',ids.join(' '));else node.removeAttribute('aria-describedby');
   delete node.dataset.kpInvalid;
  });
 };
 const clearFieldError=input=>{
  if(!input?.dataset?.kpInvalid)return;
  const removed=[];
  const ids=(input.getAttribute('aria-describedby')||'').split(' ').filter(id=>{
   if(!id.startsWith('kp-field-error-'))return Boolean(id);
   const error=document.getElementById(id);if(error){removed.push(error.textContent);error.remove();}return false;
  });
  if(ids.length)input.setAttribute('aria-describedby',ids.join(' '));else input.removeAttribute('aria-describedby');
  input.removeAttribute('aria-invalid');delete input.dataset.kpInvalid;
  const notice=input.form?.querySelector('[data-submission-message].is-error,[data-cert-status].is-error');
  if(notice&&removed.includes(notice.textContent)){notice.textContent='';notice.classList.remove('is-error');}
 };
 document.addEventListener('input',event=>clearFieldError(event.target));
 document.addEventListener('change',event=>{if(event.target.matches('select,input[type="checkbox"],input[type="radio"],input[type="date"]'))clearFieldError(event.target);});
 const showErrors=(form,errors)=>{
  let first;
  for(const [name,text] of Object.entries(errors||{})){
   let input=field(form,name);
   if(input?.type==='hidden'&&['checkin','checkout'].includes(name))input=form.querySelector('[data-range-display]')||input;
   if(!input)continue;
   const group=input.closest('[data-form-consent], [data-site-rating], .site-modal__field, .r-form__field, .c-form__field, .f-form__field, .acc-form__field, .house-booking__field, .certificate-builder__field')||input.parentElement;
   const error=document.createElement('span');error.className='kp-field-error';error.id='kp-field-error-'+(++serial);error.textContent=text;error.setAttribute('role','alert');
   const slot=ensureErrorSlot(input);(slot||group).append(error);error.title=text;if(slot)placeErrorSlot(slot);input.dataset.kpInvalid='1';input.setAttribute('aria-invalid','true');
   input.setAttribute('aria-describedby',((input.getAttribute('aria-describedby')||'')+' '+error.id).trim());
   first ||= input;
  }
  if(first&&!first.hidden&&first.type!=='hidden')first.focus({preventScroll:true});
  if(first)first.closest('[data-form-consent],.site-modal__field')?.scrollIntoView({block:'nearest'});
 };
 const validISO=value=>{
  if(!/^\d{4}-\d{2}-\d{2}$/.test(value))return false;
  const date=new Date(value+'T12:00:00Z');return !Number.isNaN(date.getTime())&&date.toISOString().slice(0,10)===value;
 };
 const validate=form=>{
  clearErrors(form);const errors={},seen=new Set();
  for(const input of Array.from(form.elements)){
   if(!input.name||input.disabled||['submit','button','reset','hidden'].includes(input.type)||seen.has(input.name))continue;
   seen.add(input.name);const value=String(input.value||'').trim();
   if(input.required&&((input.type==='checkbox'&&!input.checked)||(input.type==='radio'&&!form.querySelector('input[type="radio"][name="'+input.name+'"]:checked'))||(!['checkbox','radio'].includes(input.type)&&!value))){errors[input.name]=input.name==='consent'?'Подтвердите согласие на обработку персональных данных.':'Заполните это поле.';continue;}
   if(!value)continue;
   if(input.name==='name'&&(value.length<2||value.length>100))errors.name='Укажите имя от 2 до 100 символов.';
   if(input.type==='tel'&&!/^[78]\d{10}$/.test(value.replace(/\D/g,'')))errors[input.name]='Введите телефон полностью: +7 (000) 000 00 00.';
   if(input.type==='email'&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value))errors[input.name]='Укажите корректный адрес электронной почты.';
   const min=Number(input.getAttribute('minlength')),max=Number(input.getAttribute('maxlength'));
   if(min&&value.length<min)errors[input.name]='Минимум '+min+' символов.';
   if(max&&value.length>max)errors[input.name]='Максимум '+max+' символов.';
   if(input.type==='number'&&(!Number.isFinite(Number(value))||input.validity.rangeUnderflow||input.validity.rangeOverflow||input.validity.stepMismatch))errors[input.name]='Укажите значение в допустимом диапазоне.';
   if(input.type==='date'&&!validISO(value))errors[input.name]='Проверьте дату.';
   if(input.type==='date'&&validISO(value)&&value<(window.karpovkaFormToday||input.min))errors[input.name]='Дата не может быть раньше сегодняшней.';
  }
  const start=field(form,'checkin')?.value||'',end=field(form,'checkout')?.value||'';
  if(start||end){
   if(!validISO(start))errors.checkin='Выберите дату заезда.';
   if(!validISO(end))errors.checkout='Выберите дату выезда.';
   if(validISO(start)&&validISO(end)&&end<=start)errors.checkout='Дата выезда должна быть позже даты заезда.';
  }
  if(form.matches('[data-certificate-form]')&&field(form,'contact')?.value==='email'&&!field(form,'email')?.value.trim())errors.email='Укажите почту для выбранного способа связи.';
  if(Object.keys(errors).length){showErrors(form,errors);return false;}return true;
 };
 const prepare=form=>{
  if(form.dataset.kpConsentReady||!form.querySelector('[data-personal-consent]'))return;
  form.dataset.kpConsentReady='1';form.noValidate=true;sync(form);
  Array.from(form.elements).forEach(ensureErrorSlot);
  form.addEventListener('change',()=>sync(form));
  form.addEventListener('reset',()=>setTimeout(()=>{clearErrors(form);sync(form);},0));
 };
 document.querySelectorAll('form').forEach(prepare);
 new MutationObserver(changes=>{for(const change of changes)for(const node of change.addedNodes)if(node.nodeType===1){if(node.matches('form'))prepare(node);node.querySelectorAll('form').forEach(prepare);}}).observe(document.body,{childList:true,subtree:true});
 document.addEventListener('submit',event=>{
  const form=event.target;
  if(!form.querySelector('[data-personal-consent]'))return;
  if(!validate(form)){event.preventDefault();event.stopImmediatePropagation();}
 },true);
 window.karpovkaForms={validate,clearErrors,showErrors,sync};
})();
