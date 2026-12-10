(() => {
 'use strict';
 const config=window.karpovkaHeaderNavigation;
 if(!config)return;
 const normalize=value=>{try{return new URL(value,location.href).pathname.replace(/\/+$/,'')||'/';}catch{return '';}};
 const apply=state=>{
  if(!Array.isArray(state.hiddenPaths))return;
  const paths=new Set(state.hiddenPaths.map(normalize));
  if(Array.isArray(state.items)){
   for(const [selector,mobile] of [['.nav__links',false],['.nav__mobile',true]]){
    const root=document.querySelector(selector);if(!root)continue;
    let before=mobile?root.querySelector('.nav__mobile-cta, .nav__mobile-socials'):null;
    for(const entry of [...state.items].reverse()){
     const pathname=normalize(entry.url);if(paths.has(pathname))continue;
     let link=Array.from(root.querySelectorAll(mobile?'.nav__mobile-link':'li > a')).find(anchor=>normalize(anchor.href)===pathname);
     if(!link){
      link=document.createElement('a');link.href=entry.url;link.textContent=entry.label;
      if(mobile){
       link.className='nav__mobile-link';
       link.addEventListener('click',()=>{const burger=document.getElementById('burger');if(burger?.getAttribute('aria-expanded')==='true')burger.click();});
      }
      if(pathname===normalize(location.href)){link.classList.add('is-current');link.setAttribute('aria-current','page');}
      if(!mobile){const li=document.createElement('li');li.append(link);}
     }
     const item=mobile?link:link.parentElement;
     root.insertBefore(item,before);before=item;
    }
   }
  }
  document.querySelectorAll('.nav__links > li, .nav__mobile-link').forEach(item=>{
   const link=item.matches('a')?item:item.querySelector('a[href]');
   if(!link)return;
   if(paths.has(normalize(link.href))){
    if(!item.hasAttribute('data-kp-nav-hidden'))item.dataset.kpNavDisplay=item.style.display;
    item.dataset.kpNavHidden='1';item.hidden=true;item.style.setProperty('display','none','important');
   }else if(item.hasAttribute('data-kp-nav-hidden')){
    item.hidden=false;item.style.display=item.dataset.kpNavDisplay||'';
    delete item.dataset.kpNavHidden;delete item.dataset.kpNavDisplay;
   }
  });
 };
 apply(config);
 const refresh=async()=>{
  try{
   const url=new URL(config.endpoint,location.href);
   url.searchParams.set('action','karpovka_header_navigation_state');url.searchParams.set('_',Date.now());
   const response=await fetch(url,{cache:'no-store',credentials:'same-origin'});
   if(!response.ok)return;
   const result=await response.json();if(result.success)apply(result.data);
  }catch{/* Server-rendered navigation stays available when the request fails. */}
 };
 refresh();
 window.addEventListener('pageshow',event=>{if(event.persisted)refresh();});
})();
