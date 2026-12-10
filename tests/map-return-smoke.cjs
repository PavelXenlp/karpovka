const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync('assets/js/script.js','utf8').replace(/\r\n/g,'\n');
const begin=source.indexOf('// Одноразовый возврат к карте:');
const end=source.indexOf('// ─── Интерактивная карта территории',begin);
assert(begin>=0&&end>begin);
const script=source.slice(begin,end),home='https://example.test/karpovka/',house=home+'dom/morskoy/';
function storage(){const values=new Map();return {getItem:key=>values.get(key)??null,setItem:(key,value)=>values.set(key,value),removeItem:key=>values.delete(key)};}
function page(url,store,state={custom:'preserve'},type='navigate'){
 const docEvents={},windowEvents={},frames=[],scrolls=[],events=[];
 const section={getBoundingClientRect:()=>({top:1200-window.scrollY})};
 const document={addEventListener:(name,fn)=>(docEvents[name]??=[]).push(fn),dispatchEvent(event){events.push(event.type);(docEvents[event.type]||[]).forEach(fn=>fn(event))},getElementById:id=>id==='nav'?{getBoundingClientRect:()=>({height:80})}:id==='map'&&url===home?section:null};
 const window={location:new URL(url),sessionStorage:store,scrollY:0,history:{state,replaceCalls:0,replaceState(next){this.state=next;this.replaceCalls++}},performance:{getEntriesByType:()=>[{type}]},addEventListener:(name,fn)=>(windowEvents[name]??=[]).push(fn),requestAnimationFrame:fn=>frames.push(fn),scrollTo(options){scrolls.push(options);this.scrollY=options.top}};
 vm.runInNewContext(script,{window,document,URL,Date,Math,JSON,CustomEvent:class {constructor(type){this.type=type}}});
 return {window,events,scrolls,show(persisted=false){(windowEvents.pageshow||[]).forEach(fn=>fn({persisted}));while(frames.length)frames.shift()()},click(href,isMap=false,extra={}){
   const link={href,target:extra.target||'',hasAttribute:()=>false,matches:()=>isMap};
   const {target,...eventExtra}=extra;
   (docEvents.click||[]).forEach(fn=>fn({button:0,target:{closest:()=>link},...eventExtra}));
 }};
}
function journey(){const store=storage(),start=page(home,store);start.show();start.click(house,true);const destination=page(house,store);destination.show();return {store,start,destination};}
let trip=journey();
assert.equal(trip.start.window.history.state.custom,'preserve');assert.equal(trip.start.window.history.replaceCalls,1);
assert.deepEqual(trip.start.events,['karpovka:map-leave']);
trip.start.show(true);assert.equal(trip.start.scrolls[0].top,1120);assert.equal(trip.store.getItem('karpovka-map-return'),null);
trip.start.show(true);assert.equal(trip.start.scrolls.length,1,'Return must be consumed once');
// Повторный просмотр другого дома в той же вкладке.
trip.start.click(home+'dom/vip/',true);page(home+'dom/vip/',trip.store).show();trip.start.show(true);assert.equal(trip.start.scrolls.length,2);
// Возврат с полной загрузкой страницы вместо BFCache.
trip=journey();const reloadedHome=page(home,trip.store,trip.start.window.history.state,'back_forward');reloadedHome.show();assert.equal(reloadedHome.scrolls.length,1);
// Ссылка на другую страницу отменяет специальный возврат, даже при history.go(-2).
trip=journey();trip.destination.click(home+'spa/');trip.start.show(true);assert.equal(trip.start.scrolls.length,0);
// Программный уход на третью страницу тоже отменяет возврат.
trip=journey();page(home+'cafe/',trip.store).show();trip.start.show(true);assert.equal(trip.start.scrolls.length,0);
// Внешняя страница не содержит нашего JS: возвращение на объект через BFCache отменяет запись.
trip=journey();trip.destination.show(true);trip.start.show(true);assert.equal(trip.start.scrolls.length,0);
// Перезагрузка самого объекта допустима, обычный новый заход на главную — нет.
trip=journey();page(house,trip.store,{},'reload').show();trip.start.show(true);assert.equal(trip.start.scrolls.length,1);
trip=journey();page(home,trip.store,trip.start.window.history.state).show();assert.equal(trip.store.getItem('karpovka-map-return'),null);
// Другая запись истории с тем же URL не должна прокручиваться.
trip=journey();const otherEntry=page(home,trip.store,{},'back_forward');otherEntry.show();assert.equal(otherEntry.scrolls.length,0);
for(const extra of [{ctrlKey:true},{metaKey:true},{shiftKey:true},{button:1},{target:'_blank'}]){
 const store=storage(),start=page(home,store);start.click(house,true,extra);assert.equal(store.getItem('karpovka-map-return'),null);
}
// Недоступное хранилище не ломает обычный переход и снятие блокировки.
const blocked={getItem(){throw Error('blocked')},setItem(){throw Error('blocked')},removeItem(){throw Error('blocked')}};
const fallback=page(home,blocked);fallback.show();fallback.click(house,true);assert.deepEqual(fallback.events,['karpovka:map-leave']);
console.log('Map return: OK (direct Back, BFCache/reload, one use, repeated houses, intermediate pages, entry identity, new tabs, blocked storage)');
