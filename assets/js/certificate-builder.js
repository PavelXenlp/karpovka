/* Сборка конструктора сертификатов: node scripts/build-certificate-bundle.cjs. Предпросмотр и PNG используют один canvas. */
(() => {
  'use strict';
  const states = new WeakMap();
  const pictures = new Map();
  const print = Object.freeze({width:2480,height:1748,dpi:300,mmWidth:210,mmHeight:148});
  window.karpovkaCertificatePrint = print;
  const pngDpi = async blob => {
    const buffer=typeof blob.arrayBuffer==='function' ? await blob.arrayBuffer() : await new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=()=>reject(new Error('Не удалось прочитать PNG.'));reader.readAsArrayBuffer(blob);});
    const bytes=new Uint8Array(buffer), view=new DataView(bytes.buffer);
    if(bytes.length<33 || view.getUint32(0)!==0x89504e47 || view.getUint32(12)!==0x49484452)throw new Error('Не удалось прочитать PNG сертификата.');
    const chunk=new Uint8Array(21), data=new DataView(chunk.buffer), ppm=Math.round(print.dpi/.0254);
    data.setUint32(0,9);chunk.set([112,72,89,115],4);data.setUint32(8,ppm);data.setUint32(12,ppm);chunk[16]=1;
    let crc=0xffffffff;
    for(const byte of chunk.subarray(4,17)){crc^=byte;for(let bit=0;bit<8;bit++)crc=(crc>>>1)^((crc&1)?0xedb88320:0);}
    data.setUint32(17,(crc^0xffffffff)>>>0);
    const parts=[bytes.subarray(0,33),chunk];let offset=33;
    while(offset<bytes.length){
      if(offset+12>bytes.length)throw new Error('Неполное изображение сертификата.');
      const length=view.getUint32(offset), end=offset+length+12;
      if(end>bytes.length)throw new Error('Неполное изображение сертификата.');
      if(view.getUint32(offset+4)!==0x70485973)parts.push(bytes.subarray(offset,end));
      offset=end;
    }
    return new Blob(parts,{type:'image/png'});
  };
  window.karpovkaCertificatePngDpi = pngDpi;
  const prepareA5 = stage => {
    if(!document.getElementById('karpovka-certificate-a5-style')){
      const style=document.createElement('style');style.id='karpovka-certificate-a5-style';
      style.textContent=`
      .certificate-preview[data-cert-a5]{display:block;aspect-ratio:210/148;min-height:0!important;padding:0!important;border-width:calc(var(--cert-design-scale,1)*1px);border-radius:calc(var(--cert-design-scale,1)*30px)!important}
      .certificate-preview__surface{position:absolute;width:840px;height:592px;transform-origin:0 0;isolation:isolate;--cert-content-scale:1}
      .certificate-preview[data-cert-a5] .certificate-preview__surface > [data-cert-preview-image]{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
      .certificate-preview[data-cert-a5] .certificate-preview__surface > .certificate-preview__logo{position:absolute;z-index:1;top:20px;left:32px;width:180px;height:54px;object-fit:contain;object-position:left center;filter:drop-shadow(0 1px 3px rgba(0,0,0,.65))}
      .certificate-preview[data-cert-a5] .certificate-preview__surface > .certificate-preview__copy{position:absolute;top:86px;left:32px;width:776px;height:420px;min-height:0;gap:calc(16px*var(--cert-content-scale));padding:calc(28px*var(--cert-content-scale)) calc(36px*var(--cert-content-scale));border-radius:30px}
      .certificate-preview[data-cert-a5] .certificate-preview__copy > *{flex-shrink:0}
      .certificate-preview[data-cert-a5] .certificate-preview__label{font-size:calc(14px*var(--cert-content-scale));line-height:1.5;letter-spacing:.13em}
      .certificate-preview[data-cert-a5] [data-cert-preview-amount]{font-size:calc(94px*var(--cert-content-scale));line-height:1.1}
      .certificate-preview[data-cert-a5] .certificate-preview__personal{gap:calc(14px*var(--cert-content-scale))}
      .certificate-preview[data-cert-a5] [data-cert-preview-wish]{font-size:calc(22px*var(--cert-content-scale));line-height:1.5}
      .certificate-preview[data-cert-a5] [data-cert-preview-validity]{font-size:calc(15px*var(--cert-content-scale));line-height:1.55}
      .certificate-preview[data-cert-a5] .certificate-preview__recipient{margin-top:calc(4px*var(--cert-content-scale));padding-top:calc(12px*var(--cert-content-scale))}
      .certificate-preview[data-cert-a5] .certificate-preview__recipient small{font-size:calc(12px*var(--cert-content-scale));line-height:1.5}
      .certificate-preview[data-cert-a5] [data-cert-preview-recipient]{font-size:calc(22px*var(--cert-content-scale));line-height:1.45}
      .certificate-preview[data-cert-a5] [data-cert-preview-number]{font-size:calc(22px*var(--cert-content-scale));line-height:1.45}
      .certificate-preview[data-cert-a5][data-simple="true"] .certificate-preview__label{top:28px;left:36px;right:36px}
      `;
      document.head.appendChild(style);
    }
    let surface=stage.querySelector('[data-cert-surface]');
    if(!surface){surface=document.createElement('div');surface.className='certificate-preview__surface';surface.setAttribute('data-cert-surface','');
      [...stage.children].filter(child=>!child.hasAttribute('data-cert-canvas')).forEach(child=>surface.appendChild(child));stage.appendChild(surface);
    }
    stage.setAttribute('data-cert-a5','');
    const width=stage.getBoundingClientRect().width, ratio=width/840;
    stage.style.height=`${width*148/210}px`;stage.style.setProperty('--cert-design-scale',String(ratio));stage.dataset.certDesignScale=String(ratio);
    const rootStyle=getComputedStyle(stage);
    surface.style.left=`-${parseFloat(rootStyle.borderLeftWidth)||0}px`;surface.style.top=`-${parseFloat(rootStyle.borderTopWidth)||0}px`;
    surface.style.transform=`scale(${ratio})`;
    const copy=stage.querySelector('.certificate-preview__copy');
    let fit=1;
    for(let attempt=0;attempt<22;attempt++){
      surface.style.setProperty('--cert-content-scale',String(fit));
      const style=getComputedStyle(copy);
      const children=[...copy.children].filter(child=>visible(child)&&getComputedStyle(child).position!=='absolute');
      const total=children.reduce((height,child)=>{const computed=getComputedStyle(child);return height+child.getBoundingClientRect().height/ratio+(parseFloat(computed.marginTop)||0)+(parseFloat(computed.marginBottom)||0);},0)+
        Math.max(0,children.length-1)*(parseFloat(style.rowGap)||0)+(parseFloat(style.paddingTop)||0)+(parseFloat(style.paddingBottom)||0);
      if(total<=copy.clientHeight+1||fit<=.45)break;
      fit=Math.max(.45,fit*.96);
    }
  };
  const image = source => {
    if (!source) return Promise.reject(new Error('Выберите фон сертификата.'));
    if (pictures.has(source)) return pictures.get(source);
    const promise = new Promise((resolve, reject) => {
      const picture = new Image();
      const timer = setTimeout(() => reject(new Error('Изображение не загрузилось. Выберите другой фон.')), 15000);
      const finish = (error) => {
        clearTimeout(timer);
        picture.onload = picture.onerror = null;
        if (error) reject(new Error('Не удалось загрузить фон или логотип сертификата.'));
        else resolve(picture);
      };
      picture.crossOrigin = 'anonymous';
      picture.onload = () => finish();
      picture.onerror = () => finish(true);
      picture.src = source;
      if (typeof picture.decode === 'function') picture.decode().then(() => finish(), () => finish(true));
    }).catch(error => { pictures.delete(source); throw error; });
    pictures.set(source, promise);
    if (pictures.size > 6) pictures.delete(pictures.keys().next().value);
    return promise;
  };
  const rounded = (ctx, x, y, width, height, radius) => {
    const r = Math.min(radius, width / 2, height / 2);
    ctx.beginPath();ctx.moveTo(x+r,y);ctx.lineTo(x+width-r,y);ctx.quadraticCurveTo(x+width,y,x+width,y+r);
    ctx.lineTo(x+width,y+height-r);ctx.quadraticCurveTo(x+width,y+height,x+width-r,y+height);
    ctx.lineTo(x+r,y+height);ctx.quadraticCurveTo(x,y+height,x,y+height-r);
    ctx.lineTo(x,y+r);ctx.quadraticCurveTo(x,y,x+r,y);ctx.closePath();
  };
  const visible = element => element && !element.closest('[hidden]') && getComputedStyle(element).display !== 'none';
  const drawImage = (ctx, picture, box, fit, position = '50% 50%') => {
    const factor = (fit === 'contain' ? Math.min : Math.max)(box.width / picture.naturalWidth, box.height / picture.naturalHeight);
    const width = picture.naturalWidth * factor, height = picture.naturalHeight * factor;
    const parts = position.split(/\s+/);
    const offset = (part, rest) => part === 'left' || part === 'top' ? 0 : part === 'right' || part === 'bottom' ? rest : part?.endsWith('%') ? rest * parseFloat(part) / 100 : rest / 2;
    ctx.save();ctx.beginPath();ctx.rect(box.x,box.y,box.width,box.height);ctx.clip();
    ctx.drawImage(picture,box.x+offset(parts[0],box.width-width),box.y+offset(parts[1],box.height-height),width,height);ctx.restore();
  };
  const drawText = (ctx, element, bounds, designScale = 1) => {
    if (!visible(element)) return;
    const style = getComputedStyle(element);
    const size = (parseFloat(style.fontSize) || 16)*designScale;
    ctx.font = `${style.fontStyle || 'normal'} ${style.fontWeight || '400'} ${size}px ${style.fontFamily || 'Arial'}`;
    ctx.fillStyle = style.color;ctx.textAlign = 'left';ctx.textBaseline = 'alphabetic';
    if ('fontKerning' in ctx) ctx.fontKerning = style.fontKerning || 'auto';
    const metrics = ctx.measureText('Hg');
    const ascent = metrics.fontBoundingBoxAscent || size * .8;
    const descent = metrics.fontBoundingBoxDescent || size * .2;
    // Range берёт переносы, выравнивание и интервалы из живой страницы.
    for (const node of element.childNodes) {
      if (node.nodeType !== 3) continue;
      const range = document.createRange();let offset = 0;
      const characters = typeof Intl.Segmenter === 'function' ? Array.from(new Intl.Segmenter('ru',{granularity:'grapheme'}).segment(node.textContent), part=>part.segment) : Array.from(node.textContent);
      for (const character of characters) {
        range.setStart(node,offset);offset += character.length;range.setEnd(node,offset);
        if (/\s/u.test(character)) continue;
        const rect = range.getBoundingClientRect();
        if (!rect.width || !rect.height) continue;
        const text = style.textTransform === 'uppercase' ? character.toLocaleUpperCase('ru') : style.textTransform === 'lowercase' ? character.toLocaleLowerCase('ru') : character;
        ctx.fillText(text,rect.left-bounds.left,rect.top-bounds.top+(rect.height-ascent-descent)/2+ascent);
      }
      range.detach?.();
    }
  };
  const paint = (stage, background, logo) => {
    const bounds = stage.getBoundingClientRect();
    if (!bounds.width || !bounds.height) throw new Error('Не удалось определить размер сертификата.');
    const scale = print.width/bounds.width;
    const designScale=Number(stage.dataset.certDesignScale)||1;
    const canvas = document.createElement('canvas');
    canvas.width = print.width;canvas.height = print.height;
    const ctx = canvas.getContext('2d');
    if (!ctx) throw new Error('Браузер не смог подготовить изображение сертификата.');
    ctx.scale(scale,print.height/bounds.height);
    const box = element => { const rect=element.getBoundingClientRect();return {x:rect.left-bounds.left,y:rect.top-bounds.top,width:rect.width,height:rect.height}; };
    const rootStyle = getComputedStyle(stage);
    rounded(ctx,0,0,bounds.width,bounds.height,parseFloat(rootStyle.borderTopLeftRadius)||0);ctx.save();ctx.clip();
    ctx.fillStyle=rootStyle.backgroundColor;ctx.fillRect(0,0,bounds.width,bounds.height);
    const backgroundElement=stage.querySelector('[data-cert-preview-image]');
    const backgroundStyle=getComputedStyle(backgroundElement);
    drawImage(ctx,background,box(backgroundElement),backgroundStyle.objectFit,backgroundStyle.objectPosition);
    const gradient=ctx.createLinearGradient(0,0,bounds.width*.45,0);gradient.addColorStop(0,'rgba(6,24,20,.25)');gradient.addColorStop(1,'rgba(6,24,20,0)');
    ctx.fillStyle=gradient;ctx.fillRect(0,0,bounds.width,bounds.height);
    const copy=stage.querySelector('.certificate-preview__copy');
    const copyStyle=getComputedStyle(copy), card=box(copy);
    const backdrop=copyStyle.backdropFilter||copyStyle.webkitBackdropFilter;
    if('filter' in ctx && backdrop && backdrop!=='none'){
      ctx.save();rounded(ctx,card.x,card.y,card.width,card.height,(parseFloat(copyStyle.borderTopLeftRadius)||0)*designScale);ctx.clip();
      ctx.filter=backdrop.replace(/([\d.]+)px/g,(_,value)=>`${Number(value)*scale*designScale}px`);
      ctx.drawImage(canvas,0,0,canvas.width,canvas.height,0,0,bounds.width,bounds.height);ctx.restore();
    }
    rounded(ctx,card.x,card.y,card.width,card.height,(parseFloat(copyStyle.borderTopLeftRadius)||0)*designScale);
    ctx.fillStyle=copyStyle.backgroundColor;ctx.fill();
    const logoElement=stage.querySelector('.certificate-preview__logo'), logoStyle=getComputedStyle(logoElement);
    ctx.save();
    if('filter' in ctx && logoStyle.filter && logoStyle.filter!=='none')ctx.filter=logoStyle.filter.replace(/([\d.]+)px/g,(_,value)=>`${Number(value)*scale*designScale}px`);
    drawImage(ctx,logo,box(logoElement),'contain',logoStyle.objectPosition);
    ctx.restore();
    const recipient=stage.querySelector('[data-cert-footer]');
    if (visible(recipient)) {
      const style=getComputedStyle(recipient), rect=box(recipient), width=(parseFloat(style.borderTopWidth)||0)*designScale;
      if(width){ctx.beginPath();ctx.strokeStyle=style.borderTopColor;ctx.lineWidth=width;ctx.moveTo(rect.x,rect.y+width/2);ctx.lineTo(rect.x+rect.width,rect.y+width/2);ctx.stroke();}
    }
    stage.querySelectorAll('.certificate-preview__label, [data-cert-preview-amount], [data-cert-preview-wish], [data-cert-preview-validity], .certificate-preview__recipient small, [data-cert-preview-recipient], [data-cert-preview-number]').forEach(element=>drawText(ctx,element,bounds,designScale));
    ctx.restore();
    const border=parseFloat(rootStyle.borderTopWidth)||0;
    if(border){rounded(ctx,border/2,border/2,bounds.width-border,bounds.height-border,Math.max(0,(parseFloat(rootStyle.borderTopLeftRadius)||0)-border/2));ctx.strokeStyle=rootStyle.borderTopColor;ctx.lineWidth=border;ctx.stroke();}
    return canvas;
  };
  window.karpovkaRenderCertificate = stage => {
    if (!window.CanvasRenderingContext2D) return Promise.resolve(null);
    let state=states.get(stage);
    if(!state){
      state={version:0};states.set(stage,state);
      if(window.ResizeObserver){state.observer=new window.ResizeObserver(()=>window.karpovkaRenderCertificate(stage).catch(()=>{}));state.observer.observe(stage);}
    }
    const version=++state.version;
    state.promise=(async()=>{
      await (document.fonts?.ready || Promise.resolve());
      prepareA5(stage);
      const background=stage.querySelector('[data-cert-preview-image]');
      const logo=stage.querySelector('.certificate-preview__logo');
      const sources=[background?.src,logo?.src];
      let images;
      try { images=await Promise.all(sources.map(image)); }
      catch(error){if(version!==state.version)return state.promise;throw error;}
      if(version!==state.version)return state.promise;
      const bitmap=paint(stage,...images);
      let preview=stage.querySelector('[data-cert-canvas]');
      if(!preview){
        preview=document.createElement('canvas');preview.setAttribute('data-cert-canvas','');preview.setAttribute('aria-hidden','true');
        preview.style.cssText='position:absolute;z-index:2;pointer-events:none;max-width:none;';stage.appendChild(preview);
        if(!document.getElementById('karpovka-certificate-canvas-style')){
          const style=document.createElement('style');style.id='karpovka-certificate-canvas-style';
          style.textContent='.certificate-preview[data-cert-canvas-ready="true"] > :not([data-cert-canvas]){opacity:0!important}';document.head.appendChild(style);
        }
      }
      preview.hidden=false;preview.width=bitmap.width;preview.height=bitmap.height;
      const bounds=stage.getBoundingClientRect(), rootStyle=getComputedStyle(stage);
      preview.style.left=`-${parseFloat(rootStyle.borderLeftWidth)||0}px`;preview.style.top=`-${parseFloat(rootStyle.borderTopWidth)||0}px`;
      preview.style.width=`${bounds.width}px`;preview.style.height=`${bounds.height}px`;
      preview.getContext('2d').drawImage(bitmap,0,0);
      stage.dataset.certCanvasReady='true';
      return preview;
    })().catch(error=>{
      if(version!==state.version)return state.promise;
      stage.dataset.certCanvasReady='false';
      const preview=stage.querySelector('[data-cert-canvas]');if(preview)preview.hidden=true;
      throw error;
    });
    return state.promise;
  };
  window.karpovkaCaptureCertificate = async stage => {
    const canvas=await window.karpovkaRenderCertificate(stage);
    if(!canvas)throw new Error('Браузер не поддерживает сохранение сертификата.');
    const encoded=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));
    if(!encoded||!encoded.size||encoded.size>8388608)throw new Error('Не удалось сохранить PNG сертификата. Выберите другой фон.');
    const blob=await pngDpi(encoded);
    if(blob.size>8388608)throw new Error('Не удалось сохранить PNG сертификата. Выберите другой фон.');
    return blob;
  };
})();
;
(() => {
  'use strict';
  const validityDates = (start, months) => {
    const last = months % 10, lastTwo = months % 100;
    const word = lastTwo >= 11 && lastTwo <= 14 ? 'месяцев' : last === 1 ? 'месяц' : last >= 2 && last <= 4 ? 'месяца' : 'месяцев';
    return {createdDate: start, months, text: 'Дата создания: ' + start.split('-').reverse().join('.') + '. Срок действия — ' + months + ' ' + word + ' с момента оформления.'};
  };
  window.karpovkaCertificateValidityDates = validityDates;
  const validityToday = (root) => {
    try {
      const parts = new Intl.DateTimeFormat('en-CA', {timeZone: root.dataset.certTimezone || 'Asia/Yekaterinburg', year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
      const get = (type) => parts.find((part) => part.type === type).value;
      return get('year') + '-' + get('month') + '-' + get('day');
    } catch {
      const offset = /^([+-])(\d{2}):(\d{2})$/.exec(root.dataset.certTimezone || '');
      if (offset) return new Date(Date.now() + (offset[1] === '-' ? -1 : 1) * (Number(offset[2]) * 60 + Number(offset[3])) * 60000).toISOString().slice(0,10);
      return new Date().toISOString().slice(0,10);
    }
  };
  let selectCounter = 0;
  const enhanceSelect = (select) => {
    const wrap = document.createElement('span');
    wrap.className = 'certificate-select';
    const trigger = document.createElement('button');
    trigger.type = 'button'; trigger.className = 'certificate-select__trigger';
    trigger.setAttribute('aria-haspopup', 'listbox'); trigger.setAttribute('aria-expanded', 'false');
    const list = document.createElement('span');
    list.className = 'certificate-select__options'; list.id = `certificate-options-${++selectCounter}`;
    list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', select.dataset.selectLabel); list.hidden = true;
    trigger.setAttribute('aria-controls', list.id);
    const choices = [...select.options].map((option, index) => {
      const choice = document.createElement('button');
      choice.type = 'button'; choice.tabIndex = -1; choice.setAttribute('role', 'option');
      choice.textContent = option.textContent;
      choice.addEventListener('click', () => { select.selectedIndex = index; select.dispatchEvent(new Event('change', { bubbles: true })); close(); trigger.focus(); });
      list.append(choice); return choice;
    });
    const sync = () => {
      trigger.textContent = select.options[select.selectedIndex]?.textContent || '';
      trigger.setAttribute('aria-label', `${select.dataset.selectLabel}: ${trigger.textContent}`);
      choices.forEach((choice, index) => choice.setAttribute('aria-selected', String(index === select.selectedIndex)));
    };
    const close = () => { list.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
    const open = () => { list.hidden = false; trigger.setAttribute('aria-expanded', 'true'); choices[select.selectedIndex]?.focus(); };
    trigger.addEventListener('click', () => { if (list.hidden) open(); else close(); });
    trigger.addEventListener('keydown', (event) => {
      if (['ArrowDown', 'ArrowUp'].includes(event.key)) { event.preventDefault(); open(); }
    });
    list.addEventListener('keydown', (event) => {
      const index = choices.indexOf(document.activeElement);
      if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        event.preventDefault();
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? choices.length - 1 : (index + (event.key === 'ArrowDown' ? 1 : -1) + choices.length) % choices.length;
        choices[next].focus();
      } else if (event.key === 'Escape') { event.preventDefault(); close(); trigger.focus(); }
    });
    document.addEventListener('click', (event) => { if (!wrap.contains(event.target)) close(); });
    wrap.addEventListener('focusout', (event) => { if (!wrap.contains(event.relatedTarget)) close(); });
    select.addEventListener('change', sync);
    select.after(wrap); wrap.append(trigger, list); select.hidden = true;
    sync();
  };
  document.querySelectorAll('[data-certificate-builder]').forEach((root) => {
    const form = root.querySelector('[data-certificate-form]');
    const field = (name) => form.elements.namedItem(name);
    const status = root.querySelector('[data-cert-status]');
    const money = new Intl.NumberFormat('ru-RU');
    const track = root.querySelector('[data-cert-designs]');
    const upload = root.querySelector('[data-cert-upload]');
    const uploadStatus = root.querySelector('[data-cert-upload-status]');
    const customTile = root.querySelector('[data-cert-custom-tile]');
    const customRadio = customTile.querySelector('input');
    const removeUpload = root.querySelector('[data-cert-remove-upload]');
    let customFile = null;
    let customUrl = '';
    let readingImage = false;
    let uploadVersion = 0;
    let submittedSignature = '';
    let submitLabel = '';
    const radios = () => [...track.querySelectorAll('input[name="design"]')].filter((input) => !input.disabled);
    const stage = root.querySelector('[data-cert-preview]');
    let reservation = null;
    const mediaStatus = root.querySelector('[data-cert-background-status]');
    const write = (selector, value) => { root.querySelector(selector).textContent = value; };
    const signature = () => JSON.stringify([
      form.querySelector('input[name="design"]:checked')?.value, customRadio.checked ? customUrl : '',
      ...['amount','text_layout','recipient','wish','name','phone','email','contact'].map(name => field(name)?.value || ''),
      ...['recipient','wish'].map(name => Boolean(field(`show_${name}`)?.checked))
    ]);
    const update = () => {
      if (reservation && reservation.signature !== signature()) reservation = null;
      const selected = form.querySelector('input[name="design"]:checked');
      if (selected) {
        const preview = root.querySelector('[data-cert-preview-image]');
        if (preview.getAttribute('src') !== selected.dataset.image) { preview.src = selected.dataset.image; mediaStatus.textContent = ''; }
        preview.hidden = false;
      }
      const available = radios();
      const index = available.indexOf(selected);
      write('[data-cert-position]', index >= 0 ? `${index + 1} / ${available.length}` : 'Выберите свою фотографию');
      root.querySelector('[data-cert-prev]').disabled = index < 0 || available.length < 2;
      root.querySelector('[data-cert-next]').disabled = index < 0 || available.length < 2;
      const amount = Number(field('amount').value);
      write('[data-cert-preview-amount]', Number.isFinite(amount) && amount > 0 ? `${money.format(amount)} ₽` : 'Ваша сумма');
      stage.dataset.layout = field('text_layout').value;
      stage.dataset.longWish = String(field('wish').value.length > 180);
      ['recipient', 'wish'].forEach((name) => {
        const enabled = field(`show_${name}`).checked;
        root.querySelector(`[data-cert-option-panel="${name}"]`).hidden = !enabled;
        field(name).disabled = !enabled;
        const value = field(name).value.trim();
        write(`[data-cert-preview-${name}]`, value);
        root.querySelector(`[data-cert-preview-${name}]`).hidden = !enabled || !value;
      });
      const recipientBlock = root.querySelector('[data-cert-recipient-block]');
      recipientBlock.hidden = !field('show_recipient').checked || !field('recipient').value.trim();
      const validity = validityDates(validityToday(root), Math.max(1, Math.min(120, Number(root.dataset.certValidityMonths) || 12)));
      write('[data-cert-preview-validity]', validity.text);
      root.querySelector('[data-cert-preview-validity]').hidden = false;
      root.querySelector('[data-cert-validity-note]').hidden = false;
      const number = root.querySelector('[data-cert-preview-number]');
      if (number) number.textContent = reservation ? `№ ${reservation.number}` : '№ —';
      const message = root.querySelector('[data-cert-personal]');
      const hasWish = field('show_wish').checked && Boolean(field('wish').value.trim());
      if (message) message.hidden = false;
      stage.dataset.simple = 'false';
      write('[data-cert-count]', [...field('wish').value].length);
      root.querySelectorAll('[data-cert-amount]').forEach((button) => button.setAttribute('aria-pressed', String(Number(button.dataset.certAmount) === amount)));
      field('email').required = field('contact').value === 'email';
      if (submittedSignature && form.dataset.submitting !== 'true') {
        const submit = form.querySelector('[type="submit"]');
        if (submit) {
          submit.disabled = submittedSignature === signature();
          submit.textContent = submit.disabled ? 'Заявка принята' : submitLabel;
        }
      }
      window.karpovkaRenderCertificate?.(stage).catch(error => { mediaStatus.textContent = error.message; });
    };
    const changeBackground = (step) => {
        const available = radios();
        const index = available.findIndex((input) => input.checked);
        if (index < 0 || available.length < 2) return;
        if (readingImage) {
          uploadVersion++;readingImage=false;upload.disabled=false;upload.value='';
          uploadStatus.textContent='Выбран другой фон.';
        }
        available[(index + step + available.length) % available.length].checked = true; update();
    };
    [['[data-cert-prev]', -1], ['[data-cert-next]', 1]].forEach(([selector, step]) => {
      root.querySelector(selector).addEventListener('click', () => changeBackground(step));
    });
    track.addEventListener('change', update);
    let pointerStart = null;
    stage.addEventListener('pointerdown', (event) => {
      if (!event.isPrimary || event.button !== 0 || form.dataset.submitting === 'true') return;
      pointerStart = { x: event.clientX, y: event.clientY };
      stage.setPointerCapture(event.pointerId);
    });
    stage.addEventListener('pointerup', (event) => {
      if (!pointerStart) return;
      const dx = event.clientX - pointerStart.x, dy = event.clientY - pointerStart.y;
      pointerStart = null;
      if (Math.abs(dx) >= 45 && Math.abs(dx) > Math.abs(dy)) changeBackground(dx < 0 ? 1 : -1);
    });
    stage.addEventListener('pointercancel', () => { pointerStart = null; });
    stage.addEventListener('keydown', (event) => {
      if (['ArrowLeft','ArrowRight'].includes(event.key) && form.dataset.submitting !== 'true') { event.preventDefault(); changeBackground(event.key === 'ArrowRight' ? 1 : -1); }
    });
    root.querySelector('[data-cert-preview-image]').addEventListener('error', () => { mediaStatus.textContent = 'Фон не загрузился. Перелистните сертификат или загрузите свою фотографию.'; });
    form.querySelectorAll('[name="text_layout"]').forEach((radio) => radio.addEventListener('change', () => {
      if (!radio.checked) return;
      field('show_recipient').checked = radio.value === 'personal';
      field('show_wish').checked = radio.value !== 'center';
      if (radio.value === 'greeting') {
        const choice = root.querySelector('[data-cert-wish]');
        if (choice.options[1]) { choice.selectedIndex = 1; choice.dispatchEvent(new Event('change', {bubbles:true})); }
      }
      update();
    }));
    upload.addEventListener('change', async () => {
      const file = upload.files[0];
      if (!file) return;
      if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > Number(upload.dataset.maxSize)) {
        uploadStatus.textContent = 'Выберите JPG, PNG или WebP допустимого размера.'; upload.value = ''; return;
      }
      readingImage = true;
      const version = ++uploadVersion;
      upload.disabled = true;
      uploadStatus.textContent = 'Проверяем фотографию…';
      const objectUrl = URL.createObjectURL(file);
      try {
        const image = new Image(); image.src = objectUrl; await image.decode();
        if (version !== uploadVersion) { URL.revokeObjectURL(objectUrl); return; }
        if (image.naturalWidth > 10000 || image.naturalHeight > 10000 || image.naturalWidth * image.naturalHeight > 40000000) throw new Error('Слишком большое разрешение изображения. Выберите фотографию меньшего размера.');
        if (customUrl) URL.revokeObjectURL(customUrl);
        customUrl = objectUrl; customFile = file;
        customRadio.dataset.image = objectUrl; customRadio.disabled = false; customRadio.checked = true;
        customTile.hidden = false; removeUpload.hidden = false;
        uploadStatus.textContent = 'Ваша фотография выбрана. Текст и сумма уже отображаются на ней.';
        update();
      } catch (error) {
        URL.revokeObjectURL(objectUrl);
        if (version === uploadVersion) uploadStatus.textContent = error.message?.includes('разрешение') ? error.message : 'Не удалось открыть фотографию. Выберите другое изображение.';
      } finally {
        if (version === uploadVersion) { readingImage = false; upload.disabled = false; upload.value = ''; }
      }
    });
    removeUpload.addEventListener('click', () => {
      uploadVersion++;readingImage=false;upload.disabled=false;
      if (customRadio.checked) {
        customRadio.checked = false;
        const preset = radios().find((input) => input !== customRadio);
        if (preset) preset.checked = true;
        else { const preview = root.querySelector('[data-cert-preview-image]'); preview.removeAttribute('src'); preview.hidden = true; }
      }
      customRadio.disabled = true; customTile.hidden = true; removeUpload.hidden = true;
      if (customUrl) URL.revokeObjectURL(customUrl);
      customUrl = ''; customFile = null; customRadio.dataset.image = ''; upload.value = '';
      uploadStatus.textContent = 'Ваша фотография удалена.'; update();
    });
    window.addEventListener('pagehide', (event) => { if (!event.persisted && customUrl) URL.revokeObjectURL(customUrl); });
    root.querySelectorAll('[data-cert-amount]').forEach((button) => {
      button.addEventListener('click', () => { field('amount').value = button.dataset.certAmount; update(); });
    });
    root.querySelector('[data-cert-wish]').addEventListener('change', (event) => {
      field('wish').value = event.target.value;
      update();
      if (!event.target.value) field('wish').focus();
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      status.classList.remove('is-error');
      if (form.dataset.submitting === 'true' || (submittedSignature && submittedSignature === signature())) return;
      update();
      if (window.karpovkaForms && !window.karpovkaForms.validate(form)) return;
      if (readingImage) { status.textContent = 'Дождитесь проверки фотографии.'; return; }
      const selected = form.querySelector('input[name="design"]:checked');
      if (!selected || (selected === customRadio && !customFile)) { status.textContent = 'Выберите оформление или загрузите свою фотографию.'; return; }
      const phone = field('phone').value.replace(/\D/g, '');
      if (!/^7\d{10}$/.test(phone)) {
        status.textContent = 'Введите телефон полностью: +7 (000) 000 00 00.';
        field('phone').focus();
        return;
      }
      const button = form.querySelector('[type="submit"]');
      const original = button.textContent;
      submitLabel = original;
      button.disabled = true;
      form.dataset.submitting = 'true';
      button.textContent = 'Отправляем заявку…';
      status.textContent = '';
      let disabledState = null;
      try {
        if (!window.karpovkaCertificates) throw new Error('Обновите страницу и попробуйте ещё раз.');
        const body = new FormData(form);
        body.delete('custom_background');
        if (selected === customRadio) body.set('custom_background', customFile, customFile.name);
        body.set('action', 'karpovka_certificate_order');
        body.set('nonce', window.karpovkaCertificates.nonce);
        disabledState = new Map([...form.querySelectorAll('input, select, textarea, button')].map((input) => [input, input.disabled]));
        disabledState.forEach((wasDisabled, input) => { input.disabled = true; });
        body.set('show_validity', '1');
        // Настоящий номер записи получаем до снимка, чтобы PNG и заявка совпадали.
        if (!reservation || reservation.expires <= Date.now() / 1000) {
          
          const prepare = new FormData(form);
          for (const name of ['amount','design','text_layout','recipient','wish','name','phone','email','contact','consent','consent_purpose','page_id','website','show_recipient','show_wish']) {
            const value = body.get(name); if (value !== null) prepare.set(name, value);
          }
          prepare.delete('custom_background');
          prepare.set('action', 'karpovka_certificate_order');
          prepare.set('nonce', window.karpovkaCertificates.nonce);
          prepare.set('show_validity', '1'); prepare.set('reserve_number', '1');
          const preparedResponse = await fetch(window.karpovkaCertificates.url, {method:'POST',body:prepare,credentials:'same-origin'});
          const prepared = await preparedResponse.json();
          if (!prepared.success || !prepared.data?.reservation) {
            window.karpovkaForms?.showErrors(form,prepared.data?.fields||{});
            throw new Error(prepared.data?.message || 'Не удалось присвоить номер сертификата. Попробуйте ещё раз.');
          }
          reservation = prepared.data.reservation;
          reservation.signature = signature();
          update();
          disabledState.forEach((wasDisabled, input) => { input.disabled = true; });
        }
        body.set('reserved_id', String(reservation.id));
        body.set('reserved_token', reservation.token);
        body.set('render_certificate_number', reservation.number);
        
        body.set('render_created_date', validityToday(root));
        body.set('render_validity_months', root.dataset.certValidityMonths || '12');
        const postLimit = Number(window.karpovkaCertificates.maxPostBytes) || 0;
        const customSize = selected === customRadio ? customFile.size : 0;
        if (postLimit > 0 && customSize + 131072 > postLimit) throw new Error('Фотография превышает лимит загрузки. Загрузите фотографию меньшего размера.');
        try {
          if (typeof window.karpovkaCaptureCertificate !== 'function') throw new Error('Модуль подготовки изображения недоступен.');
          const artwork = await window.karpovkaCaptureCertificate(stage);
          if (postLimit > 0 && artwork.size + customSize + 131072 > postLimit) throw new Error('Изображение вместе с фотографией превышает лимит загрузки.');
          body.set('certificate_artwork', artwork, 'certificate.png');
          body.set('artwork_version', '2');
        } catch (captureError) {
          // Отсутствие картинки не должно лишать администратора самой заявки.
          body.delete('certificate_artwork');
          body.set('artwork_version', 'fallback');
          body.set('artwork_error', String(captureError.message || 'Не удалось подготовить изображение.').slice(0, 500));
        }
        
        const response = await fetch(window.karpovkaCertificates.url, { method: 'POST', body, credentials: 'same-origin' });
        let result;
        try { result = await response.json(); }
        catch (_) { throw new Error('Сервер не смог обработать заявку. Повторите отправку или свяжитесь с администратором.'); }
        if (!result.success) {
          window.karpovkaForms?.showErrors(form,result.data?.fields||{});
          throw new Error(result.data?.message || 'Не удалось отправить заявку. Попробуйте ещё раз.');
        }
        status.textContent = '';
        disabledState.forEach((wasDisabled, input) => { input.disabled = wasDisabled; });
        form.dataset.submitting = 'false';
        submittedSignature = signature();
        update();
        window.karpovkaShowSubmissionSuccess?.(form);
      } catch (error) {
        status.classList.add('is-error');
        disabledState?.forEach((wasDisabled, input) => { input.disabled = wasDisabled; });
        status.textContent = error instanceof TypeError ? 'Нет связи с сервером. Проверьте подключение и попробуйте ещё раз.' : error.message;
        button.disabled = false;
        button.textContent = original;
        form.dataset.submitting = 'false';
        window.karpovkaForms?.sync(form);
        status.focus();
      }
    });
    root.querySelectorAll('[data-cert-select]').forEach(enhanceSelect);
    update();
    const follow = root.querySelector('[data-cert-follow]');
    const inner = follow?.querySelector('.certificate-builder__preview-inner');
    if (follow && inner) {
      let scheduled = false;
      let top = 102;
      const measureHeader = () => {
        const header = document.querySelector('#nav');
        const rect = header?.getBoundingClientRect();
        top = Math.max(0, header?.offsetHeight || rect?.height || rect?.bottom || 0) + 12;
        follow.style.setProperty('--cert-follow-top', `${top}px`);
      };
      const placePreview = () => {
        scheduled = false;
        if (window.innerWidth <= 900) {
          inner.style.setProperty('--cert-preview-offset', '0px');
          return;
        }
        const bounds = follow.getBoundingClientRect();
        const height = inner.getBoundingClientRect().height;
        // Элемент остаётся в потоке: его высота и ширина не меняются при закреплении.
        const offset = Math.min(Math.max(0, top - bounds.top), Math.max(0, bounds.height - height));
        inner.style.setProperty('--cert-preview-offset', `${offset}px`);
      };
      const schedule = () => { if (!scheduled) { scheduled = true; requestAnimationFrame(placePreview); } };
      window.addEventListener('scroll', schedule, {passive:true});
      window.addEventListener('resize', () => { measureHeader(); schedule(); });
      form.addEventListener('input', schedule);
      form.addEventListener('change', schedule);
      if ('ResizeObserver' in window) new ResizeObserver(schedule).observe(inner);
      measureHeader();
      schedule();
    }
  });
})();
