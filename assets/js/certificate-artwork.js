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
