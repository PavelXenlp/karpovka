const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
class Classes{constructor(){this.values=new Set();}add(v){this.values.add(v);}remove(v){this.values.delete(v);}contains(v){return this.values.has(v);}toggle(v,force){const yes=force===undefined?!this.contains(v):force;yes?this.add(v):this.remove(v);return yes;}}
class El{
 constructor(){this.dataset={};this.attributes={};this.textContent='';this.classList=new Classes();this.children=[];this.listeners={};this.hidden=false;this.isConnected=true;}
 setAttribute(k,v){this.attributes[k]=v;}removeAttribute(k){delete this.attributes[k];}getAttribute(k){return this.attributes[k];}
 addEventListener(type,fn){(this.listeners[type] ||= []).push(fn);}
 async fire(type,event={}){event={type,target:this,preventDefault(){this.prevented=true;},...event};for(const fn of this.listeners[type]||[])await fn(event);return event;}
 append(...nodes){nodes.forEach((node)=>{node.parent=this;this.children.push(node);});}
 replaceChildren(...nodes){this.children=[];this.append(...nodes);}
 remove(){if(this.parent)this.parent.children=this.parent.children.filter((node)=>node!==this);this.isConnected=false;}
 focus(){this.focused=true;}scrollIntoView(options){this.scrolls=(this.scrolls||0)+1;this.scrollOptions=options;}
 querySelector(){return null;}querySelectorAll(){return [];}closest(){return null;}
}
const section=new El(),grid=new El();let controls,filters,release,requests=0;
const eventFor=(node)=>({target:node,preventDefault(){this.prevented=true;}});
const attach=(node)=>{node.section=section;return node;};
const makeLink=(kind,page,topic='')=>{const node=attach(new El());node.href=`https://example.test/spa/?reviews_page=${page}${topic?'&review_topic='+topic:''}#reviews`;node.textContent=kind==='more'?`Показать ещё ${page===3?2:6}`:String(page);node.closest=(s)=>s===(kind==='more'?'[data-reviews-more]':'[data-reviews-pagination] a')?node:null;return node;};
const makeFilters=(topic)=>{const el=new El();el.topic=topic;el.clone=()=>makeFilters(topic);el.replaceWith=(next)=>{filters=next;};return el;};
const topicLink=(topic)=>{const el=attach(new El());el.href='https://example.test/spa/'+(topic?'?review_topic='+topic:'')+'#reviews';el.closest=(s)=>s==='[data-reviews-topic]'?el:null;return el;};
const makeCard=(number)=>{
 const card=attach(new El());card.number=number;card.clone=()=>makeCard(number);card.getBoundingClientRect=()=>({top:0});
 card.text=new El();card.text.scrollHeight=(number===1||number===3)?500:100;card.text.clientHeight=200;
 card.toggle=attach(new El());card.toggle.hidden=true;card.toggle.closest=(s)=>s==='[data-review-toggle-text]'?card.toggle:s==='.page-review'?card:null;
 card.querySelector=(s)=>s==='[data-review-text]'?card.text:s==='[data-review-toggle-text]'?card.toggle:null;
 card.photos=[];
 card.querySelectorAll=(s)=>s==='[data-review-photo]'?card.photos:[];return card;
};
const makeControls=(page,topic='')=>{
 const pages=topic==='spa'?2:topic==='activities'?1:3;
 const el=new El();el.count=new El();el.status=new El();el.more=page<pages?makeLink('more',page+1,topic):null;el.pages=Array.from({length:pages},(_,i)=>makeLink('page',i+1,topic));
 el.clone=()=>makeControls(page,topic);el.replaceWith=(next)=>{controls=next;};return el;
};
controls=makeControls(1);filters=makeFilters('');grid.append(...Array.from({length:6},(_,i)=>makeCard(i+1)));
grid.querySelectorAll=(s)=>s==='.page-review'?grid.children.filter((card)=>card.number):[];
section.dataset={currentPage:'1',total:'14',start:'1'};
section.contains=(node)=>node?.section===section;
section.querySelector=(s)=>({'[data-reviews-grid]':grid,'.page-reviews__controls':controls,'[data-reviews-count]':controls.count,'[data-reviews-load-status]':controls.status,'[data-reviews-filters]':filters}[s]||null);
const incoming=(page,topic='')=>{
 const total=topic==='spa'?7:topic==='activities'?0:14;
 const el=new El();el.dataset={currentPage:String(page),total:String(total),start:total?String((page-1)*6+1):'0',topic};
 el.querySelectorAll=()=>Array.from({length:Math.max(0,Math.min(6,total-(page-1)*6))},(_,i)=>makeCard((page-1)*6+i+1));
 el.querySelector=(s)=>s==='.page-reviews__controls'?makeControls(page,topic):s==='[data-reviews-filters]'?makeFilters(topic):null;return el;
};
const context={
 document:{querySelectorAll:()=>[section],importNode:(node)=>node.clone?node.clone():node,createElement:()=>new El()},
 window:{location:{href:'https://example.test/spa/',origin:'https://example.test'},history:{state:null,replaceState(state,unused,url){this.url=url;}},matchMedia:()=>({matches:false}),addEventListener(){}},
 URL,requestAnimationFrame(fn){fn();},
 DOMParser:class{parseFromString(text){const data=JSON.parse(text);return{querySelector:()=>incoming(data.page,data.topic)};}},
 fetch:async(url)=>{requests++;await new Promise((resolve)=>{release=resolve;});const query=new URL(url).searchParams;return{ok:true,text:async()=>JSON.stringify({page:Number(query.get('reviews_page')||1),topic:query.get('review_topic')||''})};},
};
vm.runInNewContext(fs.readFileSync(require.resolve('../assets/js/page-reviews.js'),'utf8'),context);
(async()=>{
 assert.equal(grid.children[0].toggle.hidden,false,'Clipped text must expand');assert.equal(grid.children[1].toggle.hidden,true,'Fitting text must not show a button');
 const firstCard=grid.children[0];await section.fire('click',eventFor(firstCard.toggle));assert(!firstCard.classList.contains('is-expanded'),'Cards must stay collapsed when opening a modal');
 const toSecond=section.fire('click',eventFor(controls.pages[1]));await section.fire('click',eventFor(controls.pages[1]));assert.equal(requests,1,'Duplicate page requests');release();await toSecond;
 assert.equal(grid.children.length,6);assert.equal(grid.children[0].number,7);assert.equal(section.dataset.currentPage,'2');assert.match(controls.count.textContent,/7–12/);assert.equal(section.scrollOptions.block,'start');assert.match(context.window.history.url,/reviews_page=2/);
 const scrolls=section.scrolls;const addLast=section.fire('click',eventFor(controls.more));release();await addLast;
 assert.equal(grid.children.length,8);assert.equal(controls.more,null);assert.match(controls.count.textContent,/7–14/);assert.equal(section.scrolls,scrolls,'Show more should keep scroll position');
 const back=section.fire('click',eventFor(controls.pages[0]));release();await back;assert.equal(grid.children.length,6);assert.equal(grid.children[0].number,1);
 const more=section.fire('click',eventFor(controls.more));release();await more;assert.equal(grid.children.length,12);assert.equal(new Set(grid.children.map((c)=>c.number)).size,12);
 const spa=section.fire('click',eventFor(topicLink('spa')));release();await spa;
 assert.equal(section.dataset.topic,'spa');assert.equal(section.dataset.total,'7');assert.equal(filters.topic,'spa');assert.match(controls.more.href,/review_topic=spa/);
 const spaNext=section.fire('click',eventFor(controls.pages[1]));release();await spaNext;assert.equal(grid.children.length,1);assert.equal(section.dataset.topic,'spa');
 const empty=section.fire('click',eventFor(topicLink('activities')));release();await empty;assert.equal(grid.querySelectorAll('.page-review').length,0);assert.equal(controls.count.textContent,'Найдено 0 отзывов');
 const all=section.fire('click',eventFor(topicLink('')));release();await all;assert.equal(grid.children.length,6);assert.equal(section.dataset.topic,'');
 context.fetch=async()=>{throw new Error('Нет связи');};await section.fire('click',eventFor(controls.pages[2]));assert.equal(grid.children.length,6);assert.match(controls.status.textContent,/Нет связи/);assert.equal(section.attributes['aria-busy'],undefined);
 console.log('Reviews UI: OK (overflow buttons, fixed cards, AJAX pagination + scroll, show more, errors)');
})().catch((error)=>{console.error(error);process.exitCode=1;});
