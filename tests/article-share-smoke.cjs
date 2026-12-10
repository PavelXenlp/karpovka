const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const full=fs.readFileSync(require.resolve('../assets/js/script.js'),'utf8');
const source=full.slice(full.indexOf('// ─── Копирование ссылки'),full.indexOf('// ─── Reveal при появлении'));
async function run({clipboard='ok',fallback=true}={}){
 let handler,timeout,removed=false,restored=false,selected=false,prevented=false;
 const notice={textContent:''},classes=new Set();
 const button={dataset:{copyLink:'https://example.test/article/'},querySelector:()=>notice,classList:{add:name=>classes.add(name),remove:name=>classes.delete(name)}};
 const document={addEventListener:(type,fn)=>handler=fn,activeElement:{focus:()=>restored=true},body:{appendChild(){}},execCommand:()=>fallback,
  createElement:()=>({style:{},setAttribute(){},select(){selected=true},remove(){removed=true}})};
 const navigator=clipboard==='missing'?{}:{clipboard:{writeText:async value=>{assert.equal(value,button.dataset.copyLink);if(clipboard==='blocked')throw Error('blocked');}}};
 vm.runInNewContext(source,{document,navigator,window:{location:{href:'fallback'},clearTimeout(){},setTimeout(fn){timeout=fn;return 1}}});
 await handler({target:{closest:()=>null},preventDefault(){throw Error('Unrelated click intercepted')}});
 await handler({target:{closest:()=>button},preventDefault(){prevented=true}});
 assert(prevented&&classes.has('is-copied'));assert.equal(notice.textContent,clipboard==='ok'||fallback?'Ссылка скопирована':'Не удалось скопировать ссылку');
 if(clipboard!=='ok')assert(selected&&removed&&restored,'Fallback must restore focus and remove temporary input');
 timeout();assert.equal(notice.textContent,'');assert(!classes.has('is-copied'));
}
(async()=>{await run();await run({clipboard:'missing'});await run({clipboard:'blocked'});await run({clipboard:'blocked',fallback:false});console.log('Article sharing: OK (clipboard, fallback, honest errors, notice timeout, focus restoration, unrelated links)')})().catch(error=>{console.error(error);process.exitCode=1});
