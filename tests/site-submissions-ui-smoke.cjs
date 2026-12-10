const fs = require('fs');
const vm = require('vm');
const assert = require('assert/strict');
let submit, clickContext, requests = [], reset = 0, fail = false, busyResolve;
const nodes = new Map();
const element = () => ({dataset:{},className:'',textContent:'',classList:{toggle(){}},setAttribute(){},append(){},remove(){},focus(){},addEventListener(){}});
const document = {
 querySelectorAll:()=>[], createElement:element,
 addEventListener:(name,fn,capture)=>{if(name==='submit'){assert.equal(capture,true);submit=fn;}if(name==='click')clickContext=fn;},
};
class Data { constructor(form){this.values=new Map(Object.entries(form.values));} get(k){return this.values.get(k)||null;} set(k,v){this.values.set(k,v);} }
const context = {document,FormData:Data,console,Date,Math,Error,SyntaxError,TypeError,window:{karpovkaSubmissions:{url:'/ajax',nonce:'valid',pageId:22},crypto:{randomUUID:()=> 'test-unique-request-123'}},fetch:async(url,options)=>{
 requests.push(options.body);
 if(busyResolve) await new Promise(resolve=>busyResolve=resolve);
 return {ok:!fail,json:async()=>({success:!fail,data:{message:fail?'Ошибка сохранения':'Сохранено'}})};
}};
vm.runInNewContext(fs.readFileSync('assets/js/site-submissions.js','utf8'),context);
// Каждая оценка подсвечивает ровно нужное количество звёзд.
let selected = null;
const ratingEvents = {}, caption = {textContent:''};
const choices = Array.from({length:5},(_,i)=>({value:String(i+1),filled:false,querySelector(){return {value:this.value};},classList:{toggle(name,value){choices[i].filled=value;}},addEventListener(){}}));
const group = {querySelector:(s)=>s==='input:checked'?selected:caption,querySelectorAll:()=>choices,addEventListener:(name,fn)=>ratingEvents[name]=fn};
const ratingDocument = {querySelectorAll:(s)=>s==='[data-site-rating]'?[group]:[],addEventListener(){}};
vm.runInNewContext(fs.readFileSync('assets/js/site-submissions.js','utf8'),{...context,document:ratingDocument});
for(let i=1;i<=5;i++){selected={value:String(i)};ratingEvents.change();assert.equal(choices.filter(c=>c.filled).length,i);assert.equal(caption.textContent,'Ваша оценка: '+i+' из 5');}
function form(kind){
 const button={disabled:false,textContent:'Отправить'};
 return {dataset:{},values:{name:'Анна',phone:'+7 (999) 123 45 67',text:'Прекрасный отдых',rating:'2'},button,
 matches:(s)=>s.includes('form[data-callback-form]')||s.includes(kind),reportValidity:()=>true,
 querySelector:(s)=>s==='[name="phone"]'?{focus(){}}:s==='[type="submit"]'?button:s==='[data-submission-message]'?nodes.get(kind):null,
 querySelectorAll:()=>[],closest:()=>null,append(node){nodes.set(kind,node);},setAttribute(){},removeAttribute(){},reset(){reset++;},
 };
}
const event=(form)=>({target:form,preventDefault(){this.prevented=true;},stopImmediatePropagation(){this.stopped=true;}});
(async()=>{
 let f=form('[data-site-review]'),e=event(f);
 await submit(e);
 assert(e.prevented&&e.stopped); assert.equal(requests.length,1);assert.equal(requests[0].get('form_type'),'review');assert.equal(requests[0].get('rating'),'2');assert.equal(requests[0].get('page_id'),'22');assert.equal(reset,1);assert.equal(f.button.disabled,false);
 fail=true; f=form('#site-booking-form');f.values.checkin='2026-11-20';f.values.checkout='2026-11-22';
 await submit(event(f));
 assert.equal(requests[1].get('form_type'),'booking');assert.equal(reset,1);assert.equal(f.button.disabled,false);assert.equal(nodes.get('#site-booking-form').textContent,'Ошибка сохранения');
 const retryToken=f.dataset.requestToken;fail=false;await submit(event(f));assert.equal(requests[2].get('request_token'),retryToken);assert.equal(reset,2);
 f=form('[data-callback-form]');f.values.phone='123';await submit(event(f));assert.equal(requests.length,3);
 f=form('[data-callback-form]');f.dataset.submitting='1';await submit(event(f));assert.equal(requests.length,3);
 // Даты и покомнатный состав гостей с первого экрана переносятся в окно заявки.
 let rangeArgs,roomArgs;
 const fields=new Map(['checkin','checkout','guests','rooms_count','house','date','name'].map(name=>[name,{value:''}]));
 const modal={querySelector:(s)=>s==='[data-booking-range]'?{karpovkaRange:{setRange:(...args)=>rangeArgs=args}}:s==='[data-booking-guests]'?{karpovkaGuests:{setRooms:args=>roomArgs=args}}:s==='[name="name"]'?{focus(){}}:fields.get(s.match(/name="(.*?)"/)?.[1]),reset(){}};
 document.getElementById=()=>modal;document.body={append(){}};document.createElement=()=>({...element(),click(){modal.reset();}});
 f=form('[data-booking-form]');f.values={checkin:'2026-11-20',checkout:'2026-11-23',guests:'3 взрослых, 1 ребёнок, 2 номера',rooms_count:'2'};
 f.querySelector=()=>null;
 f.querySelectorAll=()=>[{querySelector:s=>({value:s.includes('adults')?'2':'1'})},{querySelector:s=>({value:s.includes('adults')?'1':'0'})}];
 await submit(event(f));
 assert.deepEqual(rangeArgs,['2026-11-20','2026-11-23']);assert.equal(JSON.stringify(roomArgs),JSON.stringify([{adults:2,children:1},{adults:1,children:0}]));assert.equal(fields.get('rooms_count').value,'2');assert.equal(requests.length,3);
 f=form('#site-booking-form');f.dataset.formKey='booking-modal';document.getElementById=()=>f;
 const section={id:'spa-programs',querySelector:()=>({textContent:'СПА-программы'})};
 let info={querySelector:()=>({textContent:'Шоколадный рай'})};
 const trigger={textContent:'Забронировать',closest:s=>s==='section'?section:s.includes('.spa-prog-modal')?info:null,matches:s=>s.includes('.js-open-modal-booking')};
 const clickEvent={target:{closest:s=>s.includes('__close')?null:trigger}};
 clickContext(clickEvent);await submit(event(f));
 assert.equal(requests[3].get('request_subject'),'Шоколадный рай');assert.equal(requests[3].get('form_key'),'booking-modal');assert.equal(requests[3].get('trigger_label'),'Забронировать');
 info=null;clickContext(clickEvent);await submit(event(f));assert.equal(requests[4].get('request_subject'),'СПА-программы');
 console.log('Site submissions UI: OK (real AJAX, rating, page, validation, failure retention, retry, success reset, no double submit)');
})().catch(error=>{console.error(error);process.exitCode=1;});
