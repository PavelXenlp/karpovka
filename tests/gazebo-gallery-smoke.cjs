const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
class Element {
 constructor(){this.dataset={};this.style={};this.events={};this.attrs={};}
 addEventListener(type,fn){(this.events[type]??=[]).push(fn);}
 setAttribute(key,value){this.attrs[key]=value;}
 fire(type,event={}){for(const fn of this.events[type]||[])fn({preventDefault(){},...event});}
 setPointerCapture(){}
}
function gallery(count){
 const g=new Element(),track=new Element(),prev=new Element(),next=new Element();
 const slides=Array.from({length:count},()=>{const s=new Element();s.querySelectorAll=()=>[{draggable:true}];return s;});
 g.querySelector=s=>s.endsWith('track')?track:s.endsWith('prev')?prev:next;
 g.querySelectorAll=s=>s==='button'?[prev,next]:slides;
 return {g,track,prev,next,slides};
}
const first=gallery(5),large=gallery(3),single=gallery(1);
const context={document:{readyState:'complete',querySelectorAll:()=>[first.g,large.g,single.g]}};
const script=fs.readFileSync('assets/js/gazebo-gallery.js','utf8');vm.runInNewContext(script,context);
large.next.fire('click');assert.equal(large.track.style.transform,'translateX(-100%)');assert.equal(first.track.style.transform,'translateX(-0%)');
large.prev.fire('click');assert.equal(large.track.style.transform,'translateX(-0%)');
large.g.fire('keydown',{key:'ArrowRight'});assert.equal(large.track.style.transform,'translateX(-100%)');
large.g.fire('pointerdown',{target:{closest:()=>null},isPrimary:true,clientX:200,clientY:50,pointerId:1});
large.g.fire('pointerup',{clientX:100,clientY:52,pointerId:1});assert.equal(large.track.style.transform,'translateX(-200%)');
large.next.fire('click');assert.equal(large.track.style.transform,'translateX(-0%)');
assert(single.next.disabled&&single.prev.disabled);single.next.fire('click');assert.equal(single.track.style.transform,'translateX(-0%)');
vm.runInNewContext(script,context);assert.equal(large.next.events.click.length,1);
console.log('Gazebo gallery: OK (independent galleries, arrows, swipe, keyboard, wrap, one-photo case, no duplicate initialization)');
