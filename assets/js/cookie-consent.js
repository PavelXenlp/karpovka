(() => {
 'use strict';
 const banner=document.querySelector('[data-cookie-consent]');
 if(!banner)return;
 const key='karpovka_cookie_consent_v1', lifetime=180*24*60*60*1000;
 let choice=null, chatLoaded=false, returnFocus=null;
 try{
  const saved=JSON.parse(localStorage.getItem(key)||'null');
  if(saved?.version===1&&typeof saved.optional==='boolean'&&Number.isFinite(saved.time)&&saved.time<=Date.now()&&Date.now()-saved.time<lifetime)choice=saved;
 }catch{/* Запрет хранилища не означает согласие. */}
 const loadChat=()=>{
  if(chatLoaded)return;
  chatLoaded=true;
  const script=document.createElement('script');
  script.src='https://cdn.hotbot.ai/w/hb.js';script.async=true;script.id='karpovka-hotbot';
  script.addEventListener('load',()=>window.HotBot?.init({appId:'68a46df03177b0b0a071ab4c'}));
  document.head.append(script);
 };
 const choose=(optional)=>{
  choice={version:1,optional,time:Date.now()};
  try{localStorage.setItem(key,JSON.stringify(choice));}catch{/* Выбор действует в текущей вкладке. */}
  banner.hidden=true;
  if(returnFocus?.isConnected)returnFocus.focus({preventScroll:true});
  if(optional)loadChat();
  else if(chatLoaded)window.location.reload(); // Останавливаем уже подключённый виджет.
 };
 banner.querySelector('[data-cookie-accept]').addEventListener('click',()=>choose(true));
 banner.querySelector('[data-cookie-necessary]').addEventListener('click',()=>choose(false));
 document.querySelectorAll('[data-cookie-settings]').forEach((button)=>button.addEventListener('click',()=>{
  returnFocus=button;banner.hidden=false;banner.querySelector('[data-cookie-necessary]').focus();
 }));
 banner.hidden=Boolean(choice);
 if(choice?.optional)loadChat();
})();
