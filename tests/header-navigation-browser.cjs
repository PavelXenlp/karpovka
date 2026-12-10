const {chromium}=require('C:/Users/kosol/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const path=require('path'),assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 try{
 const page=await browser.newPage();
 await page.route('https://example.test/**',route=>route.fulfill({body:'<html></html>',contentType:'text/html'}));
 await page.goto('https://example.test/karpovka/');
 await page.setContent('<ul class="nav__links"><li><a href="https://example.test/karpovka/spa/">СПА</a></li><li><a href="https://example.test/karpovka/kafe/">Кафе</a></li><li><a href="https://example.test/karpovka/contacts/">Контакты</a></li></ul><nav class="nav__mobile"><a class="nav__mobile-link" href="https://example.test/karpovka/kafe/">Кафе</a><a class="nav__mobile-cta" href="tel:123">Телефон</a></nav>');
 await page.evaluate(()=>{
  const items=[{label:'СПА',url:'https://example.test/karpovka/spa/'},{label:'Кафе',url:'https://example.test/karpovka/kafe/'},{label:'Контакты',url:'https://example.test/karpovka/contacts/'}];
  window.karpovkaHeaderNavigation={hiddenPaths:[],items,endpoint:'https://example.test/wp-admin/admin-ajax.php'};
  window.freshNav={hiddenPaths:['/karpovka/kafe/'],items};
  window.fetch=async()=>({ok:true,json:async()=>({success:true,data:window.freshNav})});
 });
 await page.addScriptTag({path:path.resolve(__dirname,'../assets/js/header-navigation.js')});
 await page.waitForFunction(()=>document.querySelector('.nav__links a[href$="/kafe/"]').parentElement.hidden);
 assert.equal(await page.locator('.nav__links li:visible').count(),2);
 assert.equal(await page.locator('.nav__mobile-link[href$="/kafe/"]:visible').count(),0);
 await page.evaluate(()=>{
  document.querySelectorAll('a[href$="/kafe/"]').forEach(a=>{if(a.parentElement.matches('li'))a.parentElement.remove();else a.remove();});
  window.freshNav.hiddenPaths=[];window.dispatchEvent(new PageTransitionEvent('pageshow',{persisted:true}));
 });
 await page.waitForFunction(()=>document.querySelector('.nav__links a[href$="/kafe/"]'));
 assert.equal(await page.locator('.nav__links li:visible').count(),3);
 assert.equal(await page.locator('.nav__mobile-link[href$="/kafe/"]:visible').count(),1);
 assert.deepEqual(await page.locator('.nav__links li:visible a').allTextContents(),['СПА','Кафе','Контакты']);
 assert.equal(await page.locator('.nav__mobile-cta').textContent(),'Телефон');
 console.log('Header browser: OK (fresh state overrides cached header, both menus, restoration, order, no gaps/duplicates)');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
