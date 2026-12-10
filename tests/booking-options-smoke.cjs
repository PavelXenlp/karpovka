const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
class FixedDate extends Date {constructor(...args){super(...(args.length?args:[2026,8,1,12]));}}
class Node {
 constructor(){this.value='';this.dataset={};this.events={};this.attributes={};this.classes=new Set();this.children=[];this.hidden=false;this.disabled=false;this.classList={toggle:(name,on)=>on?this.classes.add(name):this.classes.delete(name)};}
 setAttribute(k,v){this.attributes[k]=v;} addEventListener(k,fn){this.events[k]=fn;} replaceChildren(...nodes){this.children=nodes;} focus(){this.focused=true;}
 querySelectorAll(){return this.children;}
 querySelector(selector){return selector==='button:not(:disabled)'?this.children.find(n=>!n.disabled):this.children.find(n=>selector.includes(n.dataset.rangeDay));}
 closest(selector){return selector==='[data-range-day]'?this:null;}
 fire(type,event={}){this.events[type]?.(event);}
}
const form=new Node(),picker=new Node();
const parts=new Map(['[name="date"]','[name="checkin"]','[name="checkout"]','[data-range-panel]','[data-range-grid]','[data-range-month]','[data-range-hint]','[data-range-prev]','[data-range-next]','[data-range-clear]','[data-range-close]'].map(s=>[s,new Node()]));
parts.get('[data-range-panel]').hidden=true;
picker.closest=()=>form;picker.querySelector=s=>{assert(parts.has(s),'Unexpected selector '+s);return parts.get(s);};picker.contains=target=>target===picker;
const document={querySelectorAll:()=>[picker],createElement:()=>new Node(),addEventListener(){}};
const window={};
vm.runInNewContext(fs.readFileSync('assets/js/booking-options.js','utf8'),{window,document,Date:FixedDate,Number,String,Array,Boolean});
const math=window.karpovkaBookingRangeMath,grid=parts.get('[data-range-grid]'),input=parts.get('[name="date"]'),panel=parts.get('[data-range-panel]');
assert.equal(math.rangeText('2026-09-12','2026-09-21'),'12.09.26-21.09.26');
assert.equal(math.parse('2026-02-30'),null);assert.equal(math.monthDays(2026,8).length,42);
input.fire('click');assert.equal(panel.hidden,false);assert.equal(math.parse(grid.children[0].dataset.rangeDay).getDay(),1);
const click=day=>grid.fire('click',{target:grid.children.find(n=>n.dataset.rangeDay===day)});
click('2026-09-12');assert.equal(picker.karpovkaRange.isComplete(),false);assert.equal(parts.get('[data-range-close]').disabled,true);
click('2026-09-21');assert.equal(input.value,'12.09.26-21.09.26');assert.equal(panel.hidden,true);assert.equal(grid.children.filter(n=>n.classes.has('is-between')).length,10);
assert.equal(parts.get('[name="checkin"]').value,'2026-09-12');assert.equal(parts.get('[name="checkout"]').value,'2026-09-21');
input.fire('click');click('2026-09-25');click('2026-09-23');assert.equal(parts.get('[name="checkin"]').value,'2026-09-23');assert.equal(parts.get('[name="checkout"]').value,'');
parts.get('[data-range-next]').fire('click');click('2026-10-02');assert.equal(input.value,'23.09.26-02.10.26');
form.fire('reset');assert.equal(input.value,'');assert(picker.karpovkaRange.isComplete());
const markup=fs.readFileSync('includes/booking-options.php','utf8');
for(const selector of parts.keys()){const attr=selector.match(/^\[(data-[^\]]+)\]$/);if(attr)assert(markup.includes(attr[1]),'Missing markup '+selector);}
console.log('Booking range: OK (two clicks, inclusive highlight, exact format, reversed date, month boundary, hidden ISO fields, reset, markup selectors)');
