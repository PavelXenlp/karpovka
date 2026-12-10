// Проверка событий настоящего скрипта без сервера и отправки заявок.
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
class Element {
  constructor(value = '') { this.value = value; this.dataset = {}; this.listeners = {}; this.disabled = false; this.hidden = false; this.attributes = {}; this.style={setProperty(key,value){this[key]=value;},removeProperty(key){delete this[key==='z-index'?'zIndex':key];}}; }
  get checked() { return this._checked || false; }
  set checked(value) { if (value && this.group) this.group.forEach((el) => { el._checked = false; }); this._checked = value; }
  addEventListener(type, fn) { (this.listeners[type] ||= []).push(fn); }
  dispatchEvent(event) { event.target ||= this; (this.listeners[event.type] || []).forEach((fn) => fn(event)); if (event.bubbles && this.parent) this.parent.dispatchEvent(event); }
  async fire(type, data = {}) { const event = { type, target: this, preventDefault() {}, ...data }; for (const fn of this.listeners[type] || []) await fn(event); }
  setAttribute(name, value) { this.attributes[name] = value; }
  getAttribute(name) { return name === 'src' ? this.src || null : this.attributes[name] || null; }
  removeAttribute(name) { if (name === 'src') delete this.src; delete this.attributes[name]; }
  focus() {}
  setPointerCapture() {}
}
const form = new Element(), root = new Element(), track = new Element();
const fields = Object.fromEntries(['amount','recipient','wish','email','contact','phone','show_recipient','show_wish','show_validity'].map((name) => [name,new Element()]));
Object.assign(fields.amount,{value:'5000'}); fields.contact.value='phone'; fields.recipient.value='Анна'; fields.wish.value='Мой текст';
const layouts = ['center','personal','greeting'].map((value) => new Element(value));
layouts.forEach((el) => { el.group=layouts; }); layouts[0].checked=true;
fields.text_layout={get value() { return layouts.find((el) => el.checked).value; }};
form.elements={namedItem: (name) => fields[name]};
const designs = ['a','b','c','__custom'].map((value) => new Element(value));
designs.forEach((el) => { el.group=designs; el.dataset.image=`${el.value}.png`; }); designs[0].checked=true; designs[3].disabled=true;
const tile=new Element(); tile.querySelector=() => designs[3];
const mapped = new Map();
mapped.set('[data-cert-preview-number]', new Element());
['data-cert-status','data-cert-upload','data-cert-upload-status','data-cert-remove-upload','data-cert-preview','data-cert-background-status','data-cert-preview-image','data-cert-position','data-cert-prev','data-cert-next','data-cert-preview-amount','data-cert-preview-recipient','data-cert-recipient-block','data-cert-preview-wish','data-cert-preview-validity','data-cert-validity-note','data-cert-count','data-cert-wish'].forEach((key) => mapped.set(`[${key}]`,new Element()));
mapped.set('[data-certificate-form]',form); mapped.set('[data-cert-designs]',track); mapped.set('[data-cert-custom-tile]',tile);
mapped.set('[data-cert-personal]',null);
const follow=new Element(), inner=new Element();
let followTop=500;
follow.querySelector=()=>inner;
follow.getBoundingClientRect=()=>({top:followTop,bottom:followTop+2000,height:2000,left:800,width:500});
inner.getBoundingClientRect=()=>({height:400});
mapped.set('[data-cert-follow]',follow);
['recipient','wish'].forEach((name) => mapped.set(`[data-cert-option-panel="${name}"]`,new Element()));
const chooser=mapped.get('[data-cert-wish]'); chooser.options=[{value:''},{value:'Готовое поздравление, не зависящее от суммы'}];
Object.defineProperty(chooser,'selectedIndex',{set(value) { this.value=this.options[value].value; }}); chooser.parent=form;
root.querySelector=(selector) => { assert(mapped.has(selector), `Unknown selector: ${selector}`); return mapped.get(selector); };
root.querySelectorAll=() => [];
track.querySelectorAll=() => designs;
form.querySelector=(selector) => selector.includes(':checked') ? designs.find((el) => el.checked) || null : null;
form.querySelectorAll=(selector) => selector === '[name="text_layout"]' ? layouts : [];
const upload=mapped.get('[data-cert-upload]'); upload.dataset.maxSize='8388608';
const stage=mapped.get('[data-cert-preview]');
const context={
 document:{querySelectorAll:() => [root],querySelector:()=>({getBoundingClientRect:()=>({bottom:90})})}, window:{innerWidth:1200,listeners:{},addEventListener(type,fn){(this.listeners[type] ||= []).push(fn);}}, Intl,requestAnimationFrame(fn){fn();},
 Event:class { constructor(type,options={}) { this.type=type; Object.assign(this,options); } },
 Image:class { constructor() { this.naturalWidth=1200; this.naturalHeight=800; } async decode() {} },
 URL:{createObjectURL:() => 'blob:test-photo',revokeObjectURL() {}},
};
Object.assign(context,context.window);
context.window=context;
context.location={href:'https://example.test/certificates/'};
context.document.createElement=tag=>{
 if(tag!=='a')throw Error('Unexpected element during bundle initialization: '+tag);
 return {set href(value){const url=new URL(value);this.protocol=url.protocol;this.hostname=url.hostname;this.port=url.port;this._href=url.href},get href(){return this._href}};
};
try { vm.runInNewContext(fs.readFileSync(require.resolve('../assets/js/certificate-builder.js'),'utf8'),context); }
catch(error){throw Error('Certificate bundle initialization failed: '+error.message);}
assert.equal(typeof context.karpovkaRenderCertificate,'function','Canvas preview must be included in the deployed file');
assert.equal(typeof context.karpovkaCaptureCertificate,'function','Capture helper must be included in the deployed file');
(async () => {
 assert.equal(inner.style['--cert-preview-offset'],'0px');
 followTop=-200;context.window.listeners.scroll.forEach((fn)=>fn());
 assert.equal(inner.style.position,undefined);assert.equal(inner.style['--cert-preview-offset'],'302px');
 followTop=-1900;context.window.listeners.scroll.forEach((fn)=>fn());
 assert.equal(inner.style['--cert-preview-offset'],'1600px','Preview must stop at section bottom');
 for(const boundaryTop of [-1497,-1498,-1499,-1500,-1501,-1498]){
   followTop=boundaryTop;context.window.listeners.scroll.forEach((fn)=>fn());
   assert.equal(Number.parseFloat(inner.style['--cert-preview-offset']),Math.min(102-boundaryTop,1600),'Preview must remain stable at bottom boundary');
   assert.equal(inner.style.position,undefined,'Scrolling must not switch layout positioning');
 }
 context.window.innerWidth=600;context.window.listeners.resize.forEach((fn)=>fn());
 assert.equal(inner.style['--cert-preview-offset'],'0px','Desktop follow offset must reset on mobile');
 assert.equal(mapped.get('[data-cert-preview-image]').src,'a.png');
 assert.equal(mapped.get('[data-cert-preview-wish]').hidden,true);
 await mapped.get('[data-cert-next]').fire('click');
 assert.equal(mapped.get('[data-cert-preview-image]').src,'b.png');
 await stage.fire('pointerdown',{isPrimary:true,button:0,clientX:100,clientY:10,pointerId:1});
 await stage.fire('pointerup',{clientX:20,clientY:12});
 assert.equal(mapped.get('[data-cert-preview-image]').src,'c.png');
 layouts[1].checked=true; await layouts[1].fire('change');
 assert.equal(stage.dataset.layout,'personal');
 assert.equal(mapped.get('[data-cert-preview-recipient]').textContent,'Анна');
 assert.equal(mapped.get('[data-cert-recipient-block]').hidden,false);
 assert.equal(mapped.get('[data-cert-option-panel="wish"]').hidden,false);
 fields.wish.value='Обновлённое поздравление'; await form.fire('input');
 assert.equal(mapped.get('[data-cert-preview-wish]').textContent,'Обновлённое поздравление');
 fields.show_wish.checked=false; await form.fire('change');
 assert.equal(mapped.get('[data-cert-preview-wish]').hidden,true);
 assert.equal(fields.wish.disabled,true);
 layouts[2].checked=true; await layouts[2].fire('change');
 const ready=mapped.get('[data-cert-preview-wish]').textContent;
 fields.amount.value='25000'; await form.fire('input');
 assert.equal(mapped.get('[data-cert-preview-wish]').textContent,ready);
 assert.equal(mapped.get('[data-cert-preview-amount]').textContent.replace(/\D/g,''),'25000');
 fields.show_validity.checked=true; await form.fire('change');
 assert.equal(mapped.get('[data-cert-preview-validity]').hidden,false);
 assert.match(mapped.get('[data-cert-preview-validity]').textContent,/Дата создания: \d{2}\.\d{2}\.\d{4}\. Срок действия — 12 месяцев с момента оформления\./);
 assert(!mapped.get('[data-cert-preview-validity]').textContent.includes('Действителен до'));
 fields.show_validity.checked=false; await form.fire('change');
 assert.equal(mapped.get('[data-cert-preview-validity]').hidden,false,'Date must remain visible without an optional flag');
 for(const [months,word] of [[1,'месяц'],[2,'месяца'],[12,'месяцев'],[21,'месяц']]) {
   const validity=context.window.karpovkaCertificateValidityDates('2026-11-17',months);
   assert.equal(validity.text,'Дата создания: 17.11.2026. Срок действия — '+months+' '+word+' с момента оформления.');
   assert.equal(validity.end,undefined);
 }
 assert(fs.readFileSync(require.resolve('../includes/certificate-builder.php'),'utf8').includes('Изменения на сайте не затрагивают ранее оформленные сертификаты.'));
 upload.files=[{type:'image/png',size:1000,name:'photo.png'}]; await upload.fire('change');
 assert.equal(mapped.get('[data-cert-preview-image]').src,'blob:test-photo');
 assert.equal(mapped.get('[data-cert-preview-wish]').textContent,ready);
 await mapped.get('[data-cert-next]').fire('click');assert.equal(mapped.get('[data-cert-preview-image]').src,'a.png','Next arrow must cycle from custom photo to first preset');
 await mapped.get('[data-cert-prev]').fire('click');assert.equal(mapped.get('[data-cert-preview-image]').src,'blob:test-photo','Previous arrow must cycle back to the custom photo');
 await mapped.get('[data-cert-remove-upload]').fire('click');
 assert.equal(mapped.get('[data-cert-preview-image]').src,'a.png');
 // Отправка изображения и резервное сохранение данных при ошибке снимка.
 const submitButton=new Element();submitButton.textContent='Оформить сертификат';
 form.querySelector=selector=>selector.includes(':checked')?designs.find(el=>el.checked)||null:selector==='[type="submit"]'?submitButton:null;
 const controls=[fields.amount,fields.recipient,fields.wish,fields.email,fields.contact,fields.phone,submitButton,upload,mapped.get('[data-cert-remove-upload]'),mapped.get('[data-cert-prev]'),mapped.get('[data-cert-next]'),...designs,...layouts];
 form.querySelectorAll=selector=>selector==='[name="text_layout"]'?layouts:controls;
 fields.phone.value='+7 (999) 123 45 67';
 context.FormData=class {constructor(){this.data=new Map(Object.entries(fields).map(([name,field])=>[name,field.value]));}get(key){return this.data.get(key)??null}set(key,value){this.data.set(key,value)}delete(key){this.data.delete(key)}};
 context.window.karpovkaCertificates={url:'/ajax',nonce:'test'};
 let sentBody;
 const reserved={id:819,number:'K-00000819',token:'private-test-token',expires:Date.now()/1000+1800};
 context.fetch=async(url,options)=>{if(options.body.get('reserve_number')==='1')return {json:async()=>({success:true,data:{reservation:{...reserved}}})};sentBody=options.body;return {json:async()=>({success:false,data:{message:'Сервер временно недоступен'}})}};
 context.window.karpovkaCaptureCertificate=async()=>{throw Error('Не удалось подготовить изображение')};
 await form.fire('submit');assert.equal(form.dataset.submitting,'false');assert.equal(submitButton.disabled,false);
 assert.equal(fields.phone.disabled,false);assert.match(mapped.get('[data-cert-status]').textContent,/недоступен/);
 assert.equal(sentBody.data.get('artwork_version'),'fallback');
 assert.match(sentBody.data.get('artwork_error'),/изображение/);
 assert.equal(sentBody.data.has('certificate_artwork'),false);
 context.window.karpovkaCaptureCertificate=async element=>{assert.equal(element,stage);return {type:'image/png',size:12000}};
 context.fetch=async(url,options)=>{sentBody=options.body;return {json:async()=>({success:true,data:{message:'Заявка принята'}})}};
 await form.fire('submit');
 assert.equal(sentBody.data.get('artwork_version'),'2');
 assert.equal(sentBody.data.get('reserved_id'),'819');
 assert.equal(mapped.get('[data-cert-preview-number]').textContent,'№ K-00000819');
 assert.equal(sentBody.data.get('show_validity'),'1');
 assert.equal(sentBody.data.get('certificate_artwork').type,'image/png');
 assert.match(sentBody.data.get('render_created_date'),/^\d{4}-\d{2}-\d{2}$/);
 assert.equal(sentBody.data.get('render_validity_months'),'12');
 assert.equal(mapped.get('[data-cert-status]').textContent,'Заявка принята');
 assert.equal(submitButton.disabled,true,'Unchanged accepted request must not be submitted twice');
 const acceptedBody=sentBody;await form.fire('submit');assert.equal(sentBody,acceptedBody,'Repeated Enter must not create a duplicate request');
 assert.equal(fields.phone.disabled,false,'Contacts must remain editable after success');
 upload.files=[{type:'image/png',size:1000,name:'second-photo.png'}];await upload.fire('change');
 assert.equal(mapped.get('[data-cert-preview-image]').src,'blob:test-photo');
 assert.equal(submitButton.disabled,false,'Changed design must allow a new request');
 await mapped.get('[data-cert-prev]').fire('click');
 assert.equal(mapped.get('[data-cert-preview-image]').src,'c.png','Preset navigation must work after custom upload and accepted request');
 assert.equal(mapped.get('[data-cert-remove-upload]').disabled,false);
 await mapped.get('[data-cert-remove-upload]').fire('click');
 assert.equal(mapped.get('[data-cert-remove-upload]').hidden,true);
 await mapped.get('[data-cert-prev]').fire('click');assert.equal(mapped.get('[data-cert-preview-image]').src,'b.png');
 let finishDecode;
 context.Image=class {constructor(){this.naturalWidth=1200;this.naturalHeight=800}decode(){return new Promise(resolve=>finishDecode=resolve)}};
 upload.files=[{type:'image/png',size:1000,name:'slow-photo.png'}];
 const slowUpload=upload.fire('change');
 await mapped.get('[data-cert-prev]').fire('click');
 finishDecode();await slowUpload;
 assert.equal(mapped.get('[data-cert-preview-image]').src,'a.png','Late upload must not override a preset chosen while decoding');
 assert.equal(upload.disabled,false);
 console.log('Certificate preview: OK (arrows, swipe, layouts, live text, validity, custom photo, PNG submission, retry after capture failure)');
})().catch((error) => { console.error(error); process.exitCode=1; });
