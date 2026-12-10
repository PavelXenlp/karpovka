const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
let active,modal,scrollY=420;
const observers=[];
class El {
 constructor(){this.dataset={};this.style={};this.attrs={};this.listeners={};this.children=[];this.childNodes=[];this.hidden=true;this.isConnected=true;this.textContent='';this.classList={add(){},remove(){}};}
 setAttribute(k,v){this.attrs[k]=v;}
 addEventListener(k,fn){(this.listeners[k] ||= []).push(fn);}
 fire(k,event={}){const e={target:this,preventDefault(){this.prevented=true;},...event};(this.listeners[k]||[]).forEach((fn)=>fn(e));return e;}
 append(...nodes){this.children.push(...nodes);}
 replaceChildren(...nodes){this.children=nodes;}
 focus(options){active=this;this.focusOptions=options;}
 querySelector(s){return this.map?.[s]||null;}
 querySelectorAll(s){if(s==='svg')return [];if(s.startsWith('button,'))return this.buttons;return [];}
 closest(s){if(s==='a')return this.isLink?this:null;if(s==='[data-full-review-close]')return this.isCloser?this:null;return this.card||null;}
 set innerHTML(value){
  this.markup=value;this.map={};
  ['.review-modal__stars','.review-modal__text','.review-modal__name','.review-modal__date','.review-modal__dialog'].forEach((key)=>this.map[key]=new El());
  this.map['[role="dialog"]']=this.map['.review-modal__dialog'];
  this.buttons=[new El()];this.buttons.forEach((button)=>button.isCloser=true);
  this.map['[class$="__overlay"]']=new El();
  modal=this;
 }
}
const body=new El(),html=new El();body.style={position:'',top:'',left:'',right:'',width:'',overflow:'',scrollBehavior:''};html.style={overflow:'',scrollBehavior:'smooth'};
const makeCard=(name,text)=>{
 const card=new El();card.card=card;card.map={};
 const author=new El();author.textContent=name;card.map['.page-review__author strong, .review__name, .c-review__name']=author;
 const content=new El();content.childNodes=[{cloneNode(){return{fullText:text};}}];card.map['[data-review-text], .review__text, .c-review__text']=content;
 return card;
};
const first=makeCard('Анна','Полный длинный отзыв'),second=makeCard('Иван','Второй отзыв');
const existing=new El();existing.hidden=true;
const doc=new El();doc.body=body;doc.documentElement=html;doc.querySelectorAll=(s)=>s.startsWith('.site-modal')?[existing]:[first,second];doc.createElement=()=>new El();
Object.defineProperty(doc,'activeElement',{get:()=>active});
const context={document:doc,window:{pageYOffset:420,requestAnimationFrame(fn){fn();},scrollTo(x,y){scrollY=y;},getSelection:()=>({toString:()=>''})},MutationObserver:class{constructor(fn){this.fn=fn;observers.push(this);}observe(root){this.root=root;}}};
vm.createContext(context);
const lockScript=fs.readFileSync(require.resolve('../assets/js/script.js'),'utf8').split('// ─── Nav:')[0];
vm.runInContext(lockScript,context);
vm.runInContext(fs.readFileSync(require.resolve('../assets/js/review-modal.js'),'utf8'),context);
assert(body.children.includes(existing),'Existing modals must move out of clipped sections');
existing.scrollTop=100;existing.hidden=false;observers[0].fn([{attributeName:'hidden'}]);assert.equal(existing.scrollTop,0);
doc.fire('click',{target:first});
assert.equal(modal.hidden,false);assert.equal(body.style.position,'fixed');assert.equal(body.style.top,'-420px');assert.equal(html.style.overflow,'hidden');
assert.equal(modal.map['.review-modal__text'].children[0].fullText,'Полный длинный отзыв');assert.equal(modal.map['.review-modal__name'].textContent,'Анна');
doc.fire('click',{target:second});assert.equal(modal.map['.review-modal__name'].textContent,'Иван');
active=modal.buttons[0];assert(doc.fire('keydown',{key:'Tab'}).prevented);assert.equal(active,modal.buttons[0]);
doc.fire('keydown',{key:'Escape'});assert(modal.hidden);assert.equal(body.style.position,'');assert.equal(html.style.overflow,'');assert.equal(scrollY,420);assert.equal(active,second);
doc.fire('keydown',{target:first,key:'Enter'});assert(!modal.hidden);
modal.fire('click',{target:modal.buttons[0]});assert(modal.hidden);assert.equal(body.style.position,'');
const source=new El();source.isLink=true;source.card=first;doc.fire('click',{target:source});assert(modal.hidden,'Source links must keep their original action');
console.log('Review modal: OK (full text, card click + keyboard, focus trap/return, close, fixed background and scroll restoration)');
