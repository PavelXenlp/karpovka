const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {chromium} = require(process.env.KARPOVKA_PLAYWRIGHT_MODULE || 'C:/Users/kosol/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
(async () => {
  const browser = await chromium.launch({headless:true,executablePath:process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe'});
  try {
    const page = await browser.newPage({viewport:{width:1000,height:850}});
    const errors=[]; page.on('pageerror',e=>errors.push(e.message));
    const card=(index,title)=>`<div class="ofs-card"><h3>${title}</h3><label>Название<input name="offers_sections[spa][0][cards][${index}][title]" value="${title}" required></label><label>Описание<textarea name="offers_sections[spa][0][cards][${index}][desc]">Текст ${index}</textarea></label><input type="checkbox" name="offers_sections[spa][0][cards][${index}][badge_hot]" value="1" checked><span class="delete-card">Удалить карточку</span></div>`;
    await page.setContent(`<html><head><style>body{font:14px Arial;padding:20px;background:#f0f0f1}.ofs-card{padding:14px;margin:12px 0;border:1px solid #ccc;background:white}label{display:block;margin:10px 0}input,textarea{display:block;width:90%}.button{padding:5px 12px}</style></head><body><form id="post"><div id="cards">${card(0,'Для двоих')}${card(1,'День восстановления')}</div><input name="untouched" value="Сохранить"><button type="submit">Обновить</button></form></body></html>`);
    await page.addStyleTag({content:fs.readFileSync(path.join(__dirname,'../assets/admin/item-visibility.css'),'utf8')});
    await page.evaluate(()=>window.karpovkaItemVisibility={roots:{offers_sections:'offers_sections'},hidden:{offers_sections:[['spa','0','cards','0']]}});
    await page.addScriptTag({path:path.join(__dirname,'../assets/admin/item-visibility.js')});
    const first=page.locator('.ofs-card').nth(0);
    assert.equal(await first.locator('input[type="text"],input:not([type])').isDisabled(),true);
    assert.equal(await first.locator('.kp-item-visibility__toggle').textContent(),'Показать');
    await first.locator('.kp-item-visibility__toggle').click();
    assert.equal(await first.locator('input:not([type])').isEnabled(),true);
    await first.locator('.kp-item-visibility__toggle').click();
    const posted=await page.evaluate(()=>{
      document.querySelector('#post').dispatchEvent(new Event('submit',{bubbles:true,cancelable:true}));
      return [...new FormData(document.querySelector('#post')).entries()];
    });
    assert(posted.some(([key,value])=>key==='offers_sections[spa][0][cards][0][title]' && value==='Для двоих'),'Hidden card data missing from POST');
    assert(posted.some(([key,value])=>key.endsWith('[badge_hot]') && value==='1'),'Hidden checkbox missing');
    assert.deepEqual(posted.filter(([key])=>key.endsWith('[title]')).map(([,value])=>value),['Для двоих','День восстановления'],'Hiding must not reorder cards in POST');
    const payload=JSON.parse(posted.find(([key])=>key==='karpovka_item_visibility')[1]);
    assert.equal(payload[0].hidden,true);
    assert.equal(payload[0].signatures[3].title,'Для двоих');
    assert.equal(payload[1].hidden,false);
    const delayed=await page.evaluate(async()=>{
      await new Promise(resolve=>setTimeout(resolve,30));
      return [...new FormData(document.querySelector('#post')).entries()];
    });
    assert(delayed.some(([key,value])=>key==='offers_sections[spa][0][cards][0][title]' && value==='Для двоих'),'Delayed WordPress serialization loses hidden card data');
    await page.evaluate((html)=>document.querySelector('#cards').insertAdjacentHTML('beforeend',html),card(4,'Новая карточка'));
    await page.waitForFunction(()=>document.querySelectorAll('.kp-item-visibility__toggle').length===3);
    assert.equal(await page.locator('.ofs-card').nth(2).locator('.kp-item-visibility__toggle').textContent(),'Скрыть');
    await page.evaluate(()=>{
      const clone=document.querySelector('.ofs-card').cloneNode(true);
      clone.querySelectorAll('[name]').forEach(field=>field.name=field.name.replace('[cards][0]','[cards][6]'));
      document.querySelector('#cards').append(clone);
    });
    await page.waitForFunction(()=>document.querySelectorAll('.kp-item-visibility__toggle').length===4);
    assert.equal(await page.locator('.ofs-card').nth(3).locator('input:not([type])').isEnabled(),true,'Cloning a hidden card must not lose disabled field data');
    await page.evaluate(()=>document.querySelectorAll('.ofs-card')[1].remove());
    const afterDelete=await page.evaluate(()=>{
      document.querySelector('#post').dispatchEvent(new Event('submit',{bubbles:true,cancelable:true}));
      return JSON.parse(document.querySelector('[name="karpovka_item_visibility"]').value);
    });
    assert.equal(afterDelete.length,3);
    assert.equal(afterDelete[1].signatures[3]._kp_position,1);
    await page.route('https://visibility-test.local/save',route=>route.fulfill({status:200,contentType:'text/html',body:'Saved'}));
    await page.evaluate(()=>{
      const target=document.createElement('iframe');target.name='saveSink';target.hidden=true;document.body.append(target);
      const form=document.querySelector('#post');form.action='https://visibility-test.local/save';form.method='post';form.target='saveSink';
    });
    const [request]=await Promise.all([
      page.waitForRequest('https://visibility-test.local/save'),
      page.getByRole('button',{name:'Обновить',exact:true}).click(),
    ]);
    const nativePost=new URLSearchParams(request.postData());
    assert.equal(nativePost.get('offers_sections[spa][0][cards][0][title]'),'Для двоих','Real native submission dropped the hidden title');
    assert.equal(nativePost.get('offers_sections[spa][0][cards][0][desc]'),'Текст 0','Real submission dropped hidden text');
    // Reopen the saved editor: the same hidden data must have a Show button.
    await page.setContent(`<form id="post"><div id="cards">${card(0,nativePost.get('offers_sections[spa][0][cards][0][title]'))}</div></form>`);
    await page.evaluate(()=>window.karpovkaItemVisibility={roots:{offers_sections:'offers_sections'},hidden:{offers_sections:[['spa','0','cards','0']]}});
    await page.addScriptTag({path:path.join(__dirname,'../assets/admin/item-visibility.js')});
    await page.getByRole('button',{name:'Показать',exact:true}).click();
    assert.equal(await page.locator('.ofs-card input:not([type])').isEnabled(),true,'Reopened hidden card cannot be shown again');
    assert.equal(await page.locator('.ofs-card input:not([type])').inputValue(),'Для двоих');
    // The JSON review editor keeps rows from other editor pages as well.
    await page.setContent('<form id="post"><div data-page-reviews-editor><textarea data-reviews-json></textarea><div data-reviews-admin-list></div><span data-reviews-import-status></span><input type="file" data-reviews-file><button type="button" data-reviews-admin-prev>Назад</button><span data-reviews-admin-count></span><button type="button" data-reviews-admin-next>Далее</button><button type="button" data-reviews-admin-add>Добавить</button></div></form>');
    await page.evaluate(()=>{
      document.querySelector('[data-reviews-json]').value=JSON.stringify(Array.from({length:21},(_,i)=>({name:'Автор '+i,text:'Полный текст '+i,stars:5,topics:[]})));
    });
    await page.addScriptTag({path:path.join(__dirname,'../assets/js/page-reviews-admin.js')});
    await page.getByRole('button',{name:'Скрыть',exact:true}).first().click();
    assert.equal(await page.locator('[data-reviews-admin-list] input').first().isDisabled(),true);
    assert.equal(await page.locator('[data-reviews-json]').evaluate(field=>JSON.parse(field.value)[0]._kp_hidden),1);
    await page.locator('[data-reviews-admin-next]').click();
    assert.equal(await page.locator('[data-reviews-json]').evaluate(field=>JSON.parse(field.value).length),21);
    await page.locator('[data-reviews-admin-prev]').click();
    await page.getByRole('button',{name:'Показать',exact:true}).first().click();
    assert.equal(await page.locator('[data-reviews-admin-list] input').first().isEnabled(),true);
    assert.equal(await page.locator('[data-reviews-json]').evaluate(field=>Boolean(JSON.parse(field.value)[0]._kp_hidden)),false);
    assert.deepEqual(errors,[]);
    console.log('Admin visibility: OK (hide/show, complete delayed/native POST, card order, reopening, checkboxes, dynamic cards, hidden clones, removed neighbors, review editor)');
  } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exit(1);});
