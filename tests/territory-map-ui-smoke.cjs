const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
class Element {
 constructor(dataset={}){this.dataset=dataset;this.events={};this.style={};this.attrs={};this.hidden=false;this.classes=new Set();this.classList={add:v=>this.classes.add(v),remove:v=>this.classes.delete(v),contains:v=>this.classes.has(v),toggle:(v,on)=>on?this.classes.add(v):this.classes.delete(v)};}
 addEventListener(type,fn){(this.events[type]??=[]).push(fn);}
 fire(type,event={}){for(const fn of this.events[type]||[])fn({preventDefault(){},...event});}
 setAttribute(key,value){this.attrs[key]=value;}
 removeAttribute(key){delete this.attrs[key];}
 focus(){document.activeElement=this;}
 getBoundingClientRect(){return {left:0,top:0};}
 setPointerCapture(){}
}
const view=new Element(),image=new Element(),canvas=new Element(),activate=new Element(),deactivate=new Element();
view.clientWidth=1280;view.clientHeight=820;image.naturalWidth=1280;image.naturalHeight=821;image.complete=true;
const house=new Element({x:'.213',y:'.338',title:'Эко-дом',img:'/house.jpg',desc:'Текст дома',price:'от 10 000 ₽',url:'/dom/'});
const spa=new Element({x:'.306',y:'.630',title:'СПА-центр',img:'/spa.jpg',desc:'Текст СПА',price:'',url:'/spa/'});
const parking=new Element({x:'.446',y:'.879',title:'Парковка',img:'',desc:'',price:'',url:''});
const markers=[house,spa,parking],modal=new Element();modal.hidden=true;
const fields=Object.fromEntries(['img','title','desc','price','link','media'].map(key=>[key,new Element()]));
const close=new Element(),overlay=new Element();let locks=0,timers=[];
modal.querySelector=selector=>selector.startsWith('button')?close:fields[selector.match(/data-map-modal-(\w+)/)?.[1]];
modal.querySelectorAll=selector=>selector==='button, a[href]'?[close,...(fields.link.attrs.href?[fields.link]:[])]:[overlay,close];
view.querySelector=selector=>({'[data-map-canvas]':canvas,'.map__img':image,'[data-map-activate]':activate,'[data-map-deactivate]':deactivate}[selector]);
view.querySelectorAll=()=>markers;
const document={activeElement:null,events:{},querySelector:selector=>selector==='[data-map]'?view:modal,addEventListener:Element.prototype.addEventListener,fire:Element.prototype.fire};
const window={events:{},addEventListener:Element.prototype.addEventListener,fire:Element.prototype.fire,__lockScroll(){locks++},__unlockScroll(){locks--}};
const source=fs.readFileSync('assets/js/script.js','utf8').replace(/\r\n/g,'\n');
const begin=source.indexOf("(() => {\n  const view = document.querySelector('[data-map]');");
assert(begin>=0);
const code=source.slice(begin,source.indexOf('})();',begin)+5);
vm.runInNewContext(code,{document,window,Map,Math,Number,parseFloat,setTimeout:fn=>(timers.push(fn),timers.length),clearTimeout(){}});
activate.fire('click');assert(view.classList.contains('is-active'));
assert(parseFloat(parking.style.left)>0&&parseFloat(parking.style.left)<view.clientWidth);
house.fire('click');assert.equal(modal.hidden,false);assert.equal(fields.price.hidden,false);assert.equal(fields.link.attrs.href,'/dom/');assert.equal(fields.img.src,'/house.jpg');assert.equal(locks,1);assert.equal(document.activeElement,close);
spa.fire('click');assert.equal(fields.price.hidden,true);assert.equal(fields.link.attrs.href,'/spa/');assert.equal(locks,1,'Switching markers leaked scroll locks');
fields.link.focus();document.fire('keydown',{key:'Tab'});assert.equal(document.activeElement,close);
close.focus();document.fire('keydown',{key:'Tab',shiftKey:true});assert.equal(document.activeElement,fields.link);
fields.img.fire('error');assert.equal(fields.media.hidden,true);
parking.fire('click');assert.equal(fields.media.hidden,true);assert.equal(fields.link.hidden,true);assert.equal(fields.link.attrs.href,undefined);assert.equal(fields.desc.hidden,true);
document.fire('keydown',{key:'Escape'});timers.shift()();assert(modal.hidden);assert.equal(locks,0);assert.equal(document.activeElement,parking);
house.fire('click');assert.equal(locks,1);
document.fire('karpovka:map-leave');assert(modal.hidden);assert.equal(locks,0,'Leaving for a house must release the fixed background');
deactivate.fire('click');document.fire('karpovka:map-return');assert(view.classList.contains('is-active'));assert.equal(locks,0);
view.clientWidth=375;view.clientHeight=480;window.fire('resize');
const fit=Number(canvas.style.transform.match(/scale\(([\d.]+)\)/)[1]);
assert(image.naturalWidth*fit>=375&&image.naturalHeight*fit>=480,'Map must fill the entire viewport without empty bands');
view.fire('wheel',{clientX:180,clientY:240,deltaY:-100});assert(canvas.style.transform.includes('scale('));
console.log('Territory map UI: OK (desktop/mobile coordinates, zoom, optional fields, image failure, links, focus, Escape, balanced scroll locks)');
