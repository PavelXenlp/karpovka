<?php
/** Cookie-баннер самодостаточен: нет зависимости от загрузки отдельных CSS/JS. */
if (!defined('ABSPATH')) exit;

function karpovka_cookie_consent_js() {
    return <<<'KARPOVKA_COOKIE_JS'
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
KARPOVKA_COOKIE_JS;
}

function karpovka_cookie_consent_css() {
    return <<<'KARPOVKA_COOKIE_CSS'
.cookie-consent { position: fixed; z-index: 1200; inset: auto 20px 20px; width: calc(100% - 40px); max-width: 1560px; margin-inline: auto; box-sizing: border-box; display: grid; grid-template-columns: minmax(0, 1fr) 240px; align-items: center; gap: 28px; padding: 18px 24px; border: 1px solid #c8a46c; border-radius: 0; background: #123d34; color: #f8f5ee; box-shadow: 0 12px 45px rgb(0 0 0 / 30%); }
.cookie-consent[hidden] { display: none; }
.cookie-consent h2 { margin: 0 0 10px; font: 24px var(--serif, Georgia, serif); }
.cookie-consent p { margin: 0 0 12px; font: 14px/1.6 var(--sans, sans-serif); }
.cookie-consent__copy { min-width: 0; }
.cookie-consent__copy > a { color: #e4c68e; text-decoration: underline; font-size: 13px; }
.cookie-consent__actions { display: grid; grid-template-columns: minmax(0, 1fr); gap: 10px; margin: 0; }
.cookie-consent__actions .btn { width: 100%; min-width: 0; white-space: normal; text-align: center; padding: 12px 16px; }
.cookie-settings { padding: 0; border: 0; background: transparent; color: inherit; font: inherit; cursor: pointer; text-align: left; }
.cookie-settings:hover { text-decoration: underline; }
.footer__col .cookie-settings { display: block; width: fit-content; max-width: 100%; margin: 0 0 10px; padding: 0; border: 0; border-radius: 0; background: transparent; color: rgba(248,245,238,.45); font-family: inherit; font-size: 13px; font-weight: 300; line-height: inherit; text-align: left; text-decoration: none; transition: color .2s; cursor: pointer; }
.footer__col .cookie-settings:hover { color: rgba(248,245,238,.8); text-decoration: none; }
.cookie-consent :focus-visible, .cookie-settings:focus-visible { outline: 2px solid #c8a46c; outline-offset: 4px; }
.cookie-polit {color: #c8a46c; text-decoration: underline;}
@media(max-width: 640px) {
 .cookie-consent { inset: auto 12px 12px; width: calc(100% - 24px); padding: 16px; grid-template-columns: minmax(0, 1fr); gap: 16px; }
 .cookie-consent__actions { gap: 10px; }
 .cookie-consent__actions .btn { width: 100%; padding: 12px; }
}
KARPOVKA_COOKIE_CSS;
}

function karpovka_render_cookie_consent() {
    static $rendered=false;
    if ($rendered) return;
    $rendered=true;
    $privacy_url = function_exists('karpovka_privacy_url') ? karpovka_privacy_url() : home_url('/confidentiality/');
    ?>
    <style id="karpovka-cookie-consent-css"><?php echo karpovka_cookie_consent_css(); ?></style>
    <aside class="cookie-consent" data-cookie-consent aria-label="Использование cookie" hidden>
      <div class="cookie-consent__copy">
      <h2>Cookie на сайте</h2>
      <p>Необходимые cookie обеспечивают корректную работу сайта. Дополнительные cookie и онлайн-чат HotBot подключаются только с вашего согласия. Cookie можно настроить в подвале сайта <a class="cookie-polit" href="<?php echo esc_url($privacy_url); ?>">Политика обработки персональных данных</a></p>
    
      </div>
      <div class="cookie-consent__actions">
        <button type="button" class="btn btn--gold" data-cookie-accept>Принять все</button>
        <button type="button" class="btn btn--ghost" data-cookie-necessary>Отказаться</button>
      </div>
    </aside>
    <script id="karpovka-cookie-consent-js"><?php echo karpovka_cookie_consent_js(); ?></script>
    <?php
}
add_action('wp_footer','karpovka_render_cookie_consent',5);
