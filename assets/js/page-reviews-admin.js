(() => {
 'use strict';
 document.querySelectorAll('[data-page-reviews-editor]').forEach((root) => {
  if (root.dataset.ready) return;
  root.dataset.ready = '1';
  const source = root.querySelector('[data-reviews-json]');
  const list = root.querySelector('[data-reviews-admin-list]');
  const status = root.querySelector('[data-reviews-import-status]');
  const fileInput = root.querySelector('[data-reviews-file]');
  let items;
  try { items = JSON.parse(source.value || '[]'); if (!Array.isArray(items)) throw new Error(); }
  catch { status.textContent = 'Не удалось прочитать сохранённые отзывы. Обновите редактор.'; return; }
  let page = 0;
  const pageSize = 20;
  const sync = () => { source.value = JSON.stringify(items.filter((item) => item.text || item.name || item.photos?.length)); };
  const makeField = (card, title, key, item, multiline = false) => {
   const label = document.createElement('label'); label.style.cssText='display:block;margin:10px 0;font-weight:500'; label.textContent=title;
   const input = document.createElement(multiline ? 'textarea' : 'input');
   input.style.cssText='display:block;width:100%;margin-top:4px';
   if (multiline) input.rows = key === 'text' ? 4 : 2;
   input.value = key === 'photos' ? (item.photos || []).join('\n') : item[key] || '';
   input.addEventListener('input', () => {
    item[key] = key === 'photos' ? [...new Set(input.value.split(/\r?\n/).map((url) => url.trim()).filter(Boolean))] : input.value;
    sync();
   });
   label.append(input); card.append(label); return input;
  };
  const render = () => {
   page = Math.max(0, Math.min(page, Math.ceil(items.length/pageSize)-1));
   list.replaceChildren();
   items.slice(page*pageSize,(page+1)*pageSize).forEach((item,localIndex) => {
    const index = page*pageSize+localIndex;
    const card = document.createElement('div'); card.style.cssText='padding:16px;margin:12px 0;border:1px solid #c3c4c7;background:#fff';
    if(item._kp_hidden)card.classList.add('kp-item-is-hidden');
    const visibility=document.createElement('div');visibility.className='kp-item-visibility';
    const toggle=document.createElement('button');toggle.type='button';toggle.className='button';toggle.textContent=item._kp_hidden?'Показать':'Скрыть';toggle.setAttribute('aria-pressed',String(Boolean(item._kp_hidden)));
    const state=document.createElement('span');state.textContent=item._kp_hidden?'Скрыто на сайте':'Показывается на сайте';
    toggle.addEventListener('click',()=>{if(item._kp_hidden)delete item._kp_hidden;else item._kp_hidden=1;sync();render();});
    visibility.append(toggle,state);card.append(visibility);
    const title = document.createElement('strong'); title.textContent=`Отзыв ${index+1}`; card.append(title);
    makeField(card,'Имя автора','name',item);
    makeField(card,'Дата','date',item);
    const ratingLabel=document.createElement('label'); ratingLabel.textContent='Оценка: ';
    const rating=document.createElement('select');
    [5,4,3,2,1].forEach((value) => { const option=document.createElement('option'); option.value=value; option.textContent='★'.repeat(value); option.selected=Number(item.stars)===value; rating.append(option); });
    rating.addEventListener('change',()=>{item.stars=Number(rating.value);sync();}); ratingLabel.append(rating);card.append(ratingLabel);
    makeField(card,'Текст отзыва','text',item,true);
    const topics=document.createElement('fieldset');topics.style.cssText='padding:10px;margin:12px 0;border:1px solid #ddd';
    const legend=document.createElement('legend');legend.textContent='Темы отзыва — можно выбрать несколько';topics.append(legend);
    Object.entries(window.karpovkaReviewTopics || {}).forEach(([slug,labelText])=>{
     const label=document.createElement('label');label.style.cssText='display:inline-flex;align-items:center;gap:5px;margin:5px 14px 5px 0';
     const input=document.createElement('input');input.type='checkbox';input.checked=(item.topics || []).includes(slug);
     input.addEventListener('change',()=>{const selected=new Set(item.topics || []);input.checked?selected.add(slug):selected.delete(slug);item.topics=[...selected];sync();});
     label.append(input,document.createTextNode(labelText));topics.append(label);
    });card.append(topics);
    makeField(card,'Источник отзыва','source',item);makeField(card,'Ссылка на оригинал отзыва','url',item);
    const remove=document.createElement('button');remove.type='button';remove.className='button-link-delete';remove.textContent='Удалить отзыв';remove.style.marginTop='12px';
    remove.addEventListener('click',()=>{items.splice(index,1);sync();render();});card.append(remove);
    if(item._kp_hidden)card.querySelectorAll('input,textarea,select').forEach(field=>field.disabled=true);
    list.append(card);
   });
   root.querySelector('[data-reviews-admin-count]').textContent=`${items.length ? page*pageSize+1 : 0}–${Math.min(items.length,(page+1)*pageSize)} из ${items.length}`;
   root.querySelector('[data-reviews-admin-prev]').disabled=page===0;
   root.querySelector('[data-reviews-admin-next]').disabled=(page+1)*pageSize>=items.length;
  };
  root.querySelector('[data-reviews-admin-prev]').addEventListener('click',()=>{--page;render();});
  root.querySelector('[data-reviews-admin-next]').addEventListener('click',()=>{++page;render();});
  root.querySelector('[data-reviews-admin-add]').addEventListener('click',()=>{items.push({name:'',text:'',date:'',stars:5,photos:[],avatar:'',source:'',url:'',topics:[]});page=Math.floor((items.length-1)/pageSize);render();});
  fileInput.addEventListener('change',async()=>{
   const file=fileInput.files[0];if(!file)return;
   if(file.size>5242880){status.textContent='Размер JSON не должен превышать 5 МБ.';fileInput.value='';return;}
   fileInput.disabled=true;status.textContent='Читаем и распределяем отзывы…';
   try{
    const body=new FormData();body.set('action','karpovka_import_page_reviews');body.set('post_id',root.dataset.postId);body.set('nonce',root.dataset.importNonce);body.set('json',await file.text());
    const response=await fetch(root.dataset.importUrl,{method:'POST',body,credentials:'same-origin'});
    const result=await response.json();if(!result.success)throw new Error(result.data?.message || 'Не удалось прочитать JSON.');
    const replace=root.querySelector('[data-reviews-import-mode]').value==='replace';
    const combined=replace?[]:items.filter((item)=>item.text || item.name || item.photos?.length);
    const key=(item)=>JSON.stringify([item.name || '',item.date || '',item.text || '']);
    const known=new Map(combined.map((item)=>[key(item),item]));let added=0,merged=0;
    result.data.items.forEach((item)=>{
     const existing=known.get(key(item));
     if(existing){existing.photos=[...new Set([...(existing.photos || []),...item.photos])];existing.topics=[...new Set([...(existing.topics || []),...(item.topics || [])])];if(!existing.avatar)existing.avatar=item.avatar;++merged;}
     else{combined.push(item);known.set(key(item),item);++added;}
    });
    items=combined;page=0;sync();render();
    status.textContent=`${replace?'Список заменён. ':''}Добавлено: ${added}. Объединено дублей: ${merged}. Пропущено пустых записей: ${result.data.skipped}. Нажмите «Обновить», чтобы сохранить отзывы на этой странице.`;
   }catch(error){status.textContent=error.message || 'Не удалось импортировать отзывы. Текущий список сохранён.';}
   finally{fileInput.disabled=false;fileInput.value='';}
  });
  source.form?.addEventListener('submit',sync);
  render();
 });
})();
