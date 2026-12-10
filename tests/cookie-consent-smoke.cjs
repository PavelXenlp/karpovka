const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
class El {
 constructor(){this.listeners={};this.hidden=true;this.isConnected=true;}
 addEventListener(type,fn){this.listeners[type]=fn;}
 click(){this.listeners.click?.();}
 focus(){this.focused=true;}
}
const phpPath=require.resolve('../inc/cookie_consent.php').replaceAll('\\','/').replaceAll("'","\\'");
const script=require('node:child_process').execFileSync('php',['-r',"define('ABSPATH',__DIR__); function add_action(...$args){} require '"+phpPath+"'; echo karpovka_cookie_consent_js();"],{encoding:'utf8'});
const run=(saved=null,brokenStorage=false)=>{
 const banner=new El(),accept=new El(),necessary=new El(),settings=new El(),scripts=[];
 let stored=saved,loads=0,reloads=0;
 banner.querySelector=(s)=>s==='[data-cookie-accept]'?accept:necessary;
 const context={document:{querySelector:()=>banner,querySelectorAll:()=>[settings],createElement:()=>new El(),head:{append:(s)=>scripts.push(s)}},
  window:{HotBot:{init(options){assert.equal(options.appId,'68a46df03177b0b0a071ab4c');loads++;}},location:{reload(){reloads++;}}},
  localStorage:{getItem(){if(brokenStorage)throw Error('Storage blocked');return stored;},setItem(k,v){if(brokenStorage)throw Error('Storage blocked');stored=v;}}};
 vm.runInNewContext(script,context);
 return {banner,accept,necessary,settings,scripts,get saved(){return stored;},get loads(){return loads;},get reloads(){return reloads;}};
};
let page=run();assert(!page.banner.hidden);assert.equal(page.scripts.length,0,'Chat must not load before consent');
page.necessary.click();assert(page.banner.hidden);assert.equal(page.scripts.length,0);assert.equal(JSON.parse(page.saved).optional,false);
page=run(page.saved);assert(page.banner.hidden);assert.equal(page.scripts.length,0);
page.settings.click();assert(!page.banner.hidden&&page.necessary.focused);page.accept.click();assert.equal(page.scripts.length,1);
page.scripts[0].listeners.load();assert.equal(page.loads,1);
page.settings.click();page.accept.click();assert.equal(page.scripts.length,1,'Repeated accept loaded duplicate widget');
page=run(page.saved);assert(page.banner.hidden&&page.scripts.length===1);
page.settings.click();page.necessary.click();assert.equal(page.reloads,1);assert.equal(JSON.parse(page.saved).optional,false);
for(const invalid of ['{bad json',JSON.stringify({version:1,optional:'yes',time:Date.now()}),JSON.stringify({version:1,optional:true,time:Date.now()-181*86400000}),JSON.stringify({version:1,optional:true,time:Date.now()+86400000})]){
 page=run(invalid);assert(!page.banner.hidden);assert.equal(page.scripts.length,0,'Invalid/expired consent loaded chat');
}
page=run(null,true);assert(!page.banner.hidden);assert.equal(page.scripts.length,0);page.necessary.click();assert(page.banner.hidden);
console.log('Cookie consent: OK (no chat by default, necessary-only, accept once, saved choices, expiry, revoke, blocked storage)');
