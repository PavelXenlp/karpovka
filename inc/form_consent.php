<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/form_dates.php';
require_once __DIR__.'/form_feedback.php';
require_once __DIR__.'/form_presentation.php';

function karpovka_consent_definitions() {
    return [
        'callback'=>['title'=>'Обратный звонок','end'=>'для обратного звонка.'],
        'inquiry'=>['title'=>'Обращения и вопросы','end'=>'для рассмотрения обращения и ответа на него.'],
        'event'=>['title'=>'Заявка на мероприятие','end'=>'для рассмотрения заявки на мероприятие и связи со мной по ней.'],
        'gazebo'=>['title'=>'Доступность беседки','end'=>'для уточнения доступности беседки и связи со мной по заявке.'],
        'stay'=>['title'=>'Заявка на проживание','end'=>'для рассмотрения заявки на проживание и связи со мной по ней.'],
        'service'=>['title'=>'Заявка на услугу','end'=>'для рассмотрения заявки на выбранную услугу и связи со мной по ней.'],
        'certificate'=>['title'=>'Заявка на подарочный сертификат','end'=>'для рассмотрения заявки на подарочный сертификат и связи со мной по ней.'],
        'review'=>['title'=>'Рассмотрение отзыва','end'=>'для рассмотрения отзыва и связи со мной по нему.'],
    ];
}
function karpovka_form_consent_purpose($key,$page_id=0,$type='') {
    if ($key==='service-request' || $type==='service') return 'service';
    if ($key==='certificate-builder') return 'certificate';
    if ($key==='site-review' || $type==='review') return 'review';
    if ($key==='callback-modal') return 'callback';
    if ($key==='contacts-callback') return $page_id && get_page_template_slug($page_id)==='gazebos.php' ? 'gazebo' : 'callback';
    if ($key==='faq-question') return 'inquiry';
    if (in_array($key,['accommodation-selection','house-booking','hero-booking'],true)) return 'stay';
    $template=$page_id ? get_page_template_slug($page_id) : '';
    if (in_array($template,['events.php','dining.php'],true)) return 'event';
    if ($template==='gazebos.php') return 'gazebo';
    if ($key==='booking-modal') return in_array($template,['index.php','accommodation.php','house.php'],true) || ($page_id && get_post_type($page_id)==='karpovka_house') ? 'stay' : 'service';
    return $key==='feedback' || $type==='question' || $type==='contact' ? 'inquiry' : 'callback';
}
function karpovka_consent_url($purpose='') {
    $page=get_page_by_path('soglasie-na-obrabotku-personalnyh-dannyh',OBJECT,'page');
    $url=$page && $page->post_status==='publish' ? get_permalink($page->ID) : home_url('/soglasie-na-obrabotku-personalnyh-dannyh/');
    return $url.($purpose!=='' ? '#'.$purpose : '');
}
function karpovka_form_consent($key) {
    $purpose=karpovka_form_consent_purpose($key,get_the_ID());
    $definition=karpovka_consent_definitions()[$purpose];
    ?>
    <div class="kp-form-consent" data-form-consent>
    <input type="hidden" name="consent_purpose" value="<?php echo esc_attr($purpose); ?>">
    <label class="kp-form-consent__label"><input type="checkbox" name="consent" value="1" required data-personal-consent><span>Даю <a href="<?php echo esc_url(karpovka_consent_url($purpose)); ?>">согласие на обработку моих персональных данных</a> <?php echo esc_html($definition['end']); ?></span></label>
    <?php if ($purpose==='review') : ?><label class="kp-form-consent__label kp-form-consent__label--optional"><input type="checkbox" name="publication_consent" value="1"><span>Даю <a href="<?php echo esc_url(karpovka_consent_url('publication')); ?>">отдельное согласие на публикацию отзыва и моего имени</a> на сайте. Необязательно — отзыв можно отправить без публикации.</span></label><?php endif; ?>
    </div>
    <?php
}
function karpovka_form_policy_link() {
    echo '<p class="kp-form-policy"><a href="'.esc_url(karpovka_privacy_url()).'">Политика обработки персональных данных</a></p>';
}
function karpovka_form_field_error($field,$message) {
    return new WP_Error('validation',$message,['fields'=>[$field=>$message]]);
}
function karpovka_validate_form_consent($raw,$purpose) {
    if (($raw['consent'] ?? '')!=='1') return karpovka_form_field_error('consent','Подтвердите согласие на обработку персональных данных.');
    if (isset($raw['consent_purpose']) && $raw['consent_purpose']!==$purpose) return karpovka_form_field_error('consent','Обновите страницу и подтвердите согласие для этой формы.');
    return true;
}
function karpovka_consent_snapshot($purpose,$publication=false) {
    $definition=karpovka_consent_definitions()[$purpose];
    return ['version'=>'2026-12-10','purpose'=>$purpose,'purpose_title'=>$definition['title'],
        'text'=>'Даю согласие на обработку моих персональных данных '.$definition['end'],
        'document_url'=>karpovka_consent_url($purpose),'policy_url'=>karpovka_privacy_url(),
        'accepted_at_utc'=>gmdate('Y-m-d H:i:s'),'publication_consent'=>$publication ? '1' : '0',
        'publication_text'=>$publication ? 'Даю отдельное согласие на публикацию отзыва и моего имени на сайте.' : '',
        'publication_document_url'=>$publication ? karpovka_consent_url('publication') : ''];
}

add_action('admin_init',function () {
    if (!current_user_can('publish_pages') || get_page_by_path('soglasie-na-obrabotku-personalnyh-dannyh',OBJECT,'page')) return;
    $content='<p>На этой странице приведены согласия для форм сайта парк-отеля «Карповка». Оператор — ООО «Пермское гостеприимство». В каждой форме согласие запрашивается отдельно для указанной цели.</p>';
    foreach (karpovka_consent_definitions() as $purpose=>$definition) {
        $content.='<h2 id="'.$purpose.'">'.esc_html($definition['title']).'</h2><p>Даю согласие на обработку моих персональных данных '.esc_html($definition['end']).'</p>';
        $content.='<p>Данные: имя, телефон, электронная почта при её указании и сведения, которые я самостоятельно указываю в соответствующей форме. Использование этих сведений ограничено указанной целью.</p>';
    }
    $content.='<h2 id="publication">Отдельное согласие на публикацию отзыва</h2><p>Даю согласие на публикацию моего имени, текста отзыва и оценки на сайте парк-отеля «Карповка». Телефон и электронная почта не публикуются. Это согласие добровольное: отправка отзыва на рассмотрение возможна без согласия на публикацию.</p>';
    $content.='<h2>Порядок обработки и отзыв согласия</h2><p>С порядком обработки данных можно ознакомиться в <a href="'.esc_url(karpovka_privacy_url()).'">политике обработки персональных данных</a>. По вопросам обработки и отзыва согласия можно обратиться по адресу <a href="mailto:karpovka59ru@yandex.ru">karpovka59ru@yandex.ru</a>.</p>';
    wp_insert_post(wp_slash(['post_type'=>'page','post_status'=>'publish','post_name'=>'soglasie-na-obrabotku-personalnyh-dannyh',
        'post_title'=>'Согласие на обработку персональных данных','post_content'=>$content,
        'meta_input'=>['_wp_page_template'=>'confidentiality.php','hero_eyebrow'=>'Информация для гостей',
            'hero_title'=>'Согласие на обработку','hero_gold'=>'персональных данных',
            'hero_subtitle'=>'Цели обработки данных, передаваемых через формы сайта.',
            'legal_information'=>['title'=>'','text'=>$content,'document_url'=>'','document_label'=>'']]]));
},40);

add_action('wp_head',function () { ?>
<style id="karpovka-form-consent-css">
.kp-form-consent{display:block;width:100%;flex-basis:100%;margin:16px 0;color:inherit;font:13px/1.6 var(--sans,sans-serif)}
.kp-form-consent__label{display:flex!important;align-items:flex-start;gap:10px;font:inherit!important;cursor:pointer;margin:8px 0;text-transform:none!important;letter-spacing:normal!important}
.kp-form-consent__label input[type=checkbox]{appearance:auto!important;-webkit-appearance:checkbox!important;accent-color:#c8a46c!important;width:18px!important;min-width:18px!important;height:18px!important;min-height:18px!important;flex:0 0 18px;padding:0!important;margin:3px 0 0!important;box-shadow:none!important;border-radius:0!important}
.kp-form-consent a,.kp-form-policy a{color:var(--gold,#c8a46c);text-decoration:underline;text-underline-offset:3px}
.kp-form-policy{font:12px/1.6 var(--sans,sans-serif);margin:12px 0 0;grid-column:1/-1}
.kp-field-error{display:block;color:#8c0505!important;font-size:12px;line-height:1.5;margin:6px 0 0;text-transform:none;letter-spacing:normal}
.kp-field-error-slot{display:block;position:absolute;box-sizing:border-box;height:0;min-height:0;pointer-events:none;z-index:2}
.kp-field-error-slot>.kp-field-error{position:absolute;inset:2px 0 auto;margin:0;line-height:12px;font-size:10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;pointer-events:auto}
form :is(.c-form__row,.site-modal__row,.acc-form__row,.f-form__row,.r-form__row,.house-booking__dates){align-items:start!important}
form :is(input,textarea,select)[aria-invalid=true][aria-invalid=true][aria-invalid=true]{outline:none!important;border-color:#8c0505!important}
button[data-consent-submit]:disabled{opacity:.5;cursor:not-allowed}
.site-modal__submit:has(.kp-form-consent){display:block}
.legal-content h2[id]{scroll-margin-top:110px}
</style>
<?php });

function karpovka_form_consent_script() {
    echo <<<'KPCONSENTJS'
<script>
(() => {
 'use strict';
 if(window.karpovkaForms)return;
 let serial=0;
 const errorSlots=new WeakMap(),groupSlots=new WeakMap(),slotAnchors=new Map();
 const placeErrorSlot=slot=>{
  const anchor=slotAnchors.get(slot);if(!anchor?.isConnected||!slot.isConnected)return;
  const rect=anchor.getBoundingClientRect(),parent=slot.offsetParent;
  if(parent){const bounds=parent.getBoundingClientRect();slot.style.left=(rect.left-bounds.left+parent.scrollLeft-parent.clientLeft)+'px';slot.style.top=(rect.bottom-bounds.top+parent.scrollTop-parent.clientTop)+'px';}
  else{slot.style.left=(rect.left+scrollX)+'px';slot.style.top=(rect.bottom+scrollY)+'px';}
  slot.style.width=rect.width+'px';
 };
 window.addEventListener('resize',()=>slotAnchors.forEach((anchor,slot)=>placeErrorSlot(slot)));
 const ensureErrorSlot=input=>{
  if(!input?.name||['hidden','submit','button','reset','file'].includes(input.type))return null;
  if(input.type==='radio'&&input.name!=='rating')return null;
  if(input.type==='checkbox'&&!['consent','publication_consent'].includes(input.name))return null;
  if(errorSlots.get(input)?.isConnected)return errorSlots.get(input);
  const grouped=['checkbox','radio'].includes(input.type)?input.closest('[data-form-consent],[data-site-rating]'):null;
  if(grouped&&groupSlots.get(grouped)?.isConnected){errorSlots.set(input,groupSlots.get(grouped));return groupSlots.get(grouped);}
  const slot=document.createElement('span');slot.className='kp-field-error-slot';
  const anchor=grouped||input,host=anchor.parentElement;if(host&&getComputedStyle(host).position==='static')host.style.position='relative';anchor.insertAdjacentElement('afterend',slot);slotAnchors.set(slot,anchor);placeErrorSlot(slot);errorSlots.set(input,slot);if(grouped)groupSlots.set(grouped,slot);return slot;
 };
 const field=(form,name)=>Array.from(form.elements).find(node=>node.name===name);
 const pending=form=>['1','true'].includes(form.dataset.submitting);
 const sync=form=>{
  const consent=form.querySelector('[data-personal-consent]');if(!consent||pending(form))return;
  form.querySelectorAll('[type="submit"]').forEach(button=>{button.disabled=!consent.checked;});
 };
 const clearErrors=form=>{
  form.querySelectorAll('.kp-field-error').forEach(node=>node.remove());
  form.querySelectorAll('[data-kp-invalid]').forEach(node=>{
   node.removeAttribute('aria-invalid');
   const ids=(node.getAttribute('aria-describedby')||'').split(' ').filter(id=>id&&!id.startsWith('kp-field-error-'));
   if(ids.length)node.setAttribute('aria-describedby',ids.join(' '));else node.removeAttribute('aria-describedby');
   delete node.dataset.kpInvalid;
  });
 };
 const clearFieldError=input=>{
  if(!input?.dataset?.kpInvalid)return;
  const removed=[];
  const ids=(input.getAttribute('aria-describedby')||'').split(' ').filter(id=>{
   if(!id.startsWith('kp-field-error-'))return Boolean(id);
   const error=document.getElementById(id);if(error){removed.push(error.textContent);error.remove();}return false;
  });
  if(ids.length)input.setAttribute('aria-describedby',ids.join(' '));else input.removeAttribute('aria-describedby');
  input.removeAttribute('aria-invalid');delete input.dataset.kpInvalid;
  const notice=input.form?.querySelector('[data-submission-message].is-error,[data-cert-status].is-error');
  if(notice&&removed.includes(notice.textContent)){notice.textContent='';notice.classList.remove('is-error');}
 };
 document.addEventListener('input',event=>clearFieldError(event.target));
 document.addEventListener('change',event=>{if(event.target.matches('select,input[type="checkbox"],input[type="radio"],input[type="date"]'))clearFieldError(event.target);});
 const showErrors=(form,errors)=>{
  let first;
  for(const [name,text] of Object.entries(errors||{})){
   let input=field(form,name);
   if(input?.type==='hidden'&&['checkin','checkout'].includes(name))input=form.querySelector('[data-range-display]')||input;
   if(!input)continue;
   const group=input.closest('[data-form-consent], [data-site-rating], .site-modal__field, .r-form__field, .c-form__field, .f-form__field, .acc-form__field, .house-booking__field, .certificate-builder__field')||input.parentElement;
   const error=document.createElement('span');error.className='kp-field-error';error.id='kp-field-error-'+(++serial);error.textContent=text;error.setAttribute('role','alert');
   const slot=ensureErrorSlot(input);(slot||group).append(error);error.title=text;if(slot)placeErrorSlot(slot);input.dataset.kpInvalid='1';input.setAttribute('aria-invalid','true');
   input.setAttribute('aria-describedby',((input.getAttribute('aria-describedby')||'')+' '+error.id).trim());
   first ||= input;
  }
  if(first&&!first.hidden&&first.type!=='hidden')first.focus({preventScroll:true});
  if(first)first.closest('[data-form-consent],.site-modal__field')?.scrollIntoView({block:'nearest'});
 };
 const validISO=value=>{
  if(!/^\d{4}-\d{2}-\d{2}$/.test(value))return false;
  const date=new Date(value+'T12:00:00Z');return !Number.isNaN(date.getTime())&&date.toISOString().slice(0,10)===value;
 };
 const validate=form=>{
  clearErrors(form);const errors={},seen=new Set();
  for(const input of Array.from(form.elements)){
   if(!input.name||input.disabled||['submit','button','reset','hidden'].includes(input.type)||seen.has(input.name))continue;
   seen.add(input.name);const value=String(input.value||'').trim();
   if(input.required&&((input.type==='checkbox'&&!input.checked)||(input.type==='radio'&&!form.querySelector('input[type="radio"][name="'+input.name+'"]:checked'))||(!['checkbox','radio'].includes(input.type)&&!value))){errors[input.name]=input.name==='consent'?'Подтвердите согласие на обработку персональных данных.':'Заполните это поле.';continue;}
   if(!value)continue;
   if(input.name==='name'&&(value.length<2||value.length>100))errors.name='Укажите имя от 2 до 100 символов.';
   if(input.type==='tel'&&!/^[78]\d{10}$/.test(value.replace(/\D/g,'')))errors[input.name]='Введите телефон полностью: +7 (000) 000 00 00.';
   if(input.type==='email'&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value))errors[input.name]='Укажите корректный адрес электронной почты.';
   const min=Number(input.getAttribute('minlength')),max=Number(input.getAttribute('maxlength'));
   if(min&&value.length<min)errors[input.name]='Минимум '+min+' символов.';
   if(max&&value.length>max)errors[input.name]='Максимум '+max+' символов.';
   if(input.type==='number'&&(!Number.isFinite(Number(value))||input.validity.rangeUnderflow||input.validity.rangeOverflow||input.validity.stepMismatch))errors[input.name]='Укажите значение в допустимом диапазоне.';
   if(input.type==='date'&&!validISO(value))errors[input.name]='Проверьте дату.';
   if(input.type==='date'&&validISO(value)&&value<(window.karpovkaFormToday||input.min))errors[input.name]='Дата не может быть раньше сегодняшней.';
  }
  const start=field(form,'checkin')?.value||'',end=field(form,'checkout')?.value||'';
  if(start||end){
   if(!validISO(start))errors.checkin='Выберите дату заезда.';
   if(!validISO(end))errors.checkout='Выберите дату выезда.';
   if(validISO(start)&&validISO(end)&&end<=start)errors.checkout='Дата выезда должна быть позже даты заезда.';
  }
  if(form.matches('[data-certificate-form]')&&field(form,'contact')?.value==='email'&&!field(form,'email')?.value.trim())errors.email='Укажите почту для выбранного способа связи.';
  if(Object.keys(errors).length){showErrors(form,errors);return false;}return true;
 };
 const prepare=form=>{
  if(form.dataset.kpConsentReady||!form.querySelector('[data-personal-consent]'))return;
  form.dataset.kpConsentReady='1';form.noValidate=true;sync(form);
  Array.from(form.elements).forEach(ensureErrorSlot);
  form.addEventListener('change',()=>sync(form));
  form.addEventListener('reset',()=>setTimeout(()=>{clearErrors(form);sync(form);},0));
 };
 document.querySelectorAll('form').forEach(prepare);
 new MutationObserver(changes=>{for(const change of changes)for(const node of change.addedNodes)if(node.nodeType===1){if(node.matches('form'))prepare(node);node.querySelectorAll('form').forEach(prepare);}}).observe(document.body,{childList:true,subtree:true});
 document.addEventListener('submit',event=>{
  const form=event.target;
  if(!form.querySelector('[data-personal-consent]'))return;
  if(!validate(form)){event.preventDefault();event.stopImmediatePropagation();}
 },true);
 window.karpovkaForms={validate,clearErrors,showErrors,sync};
})();

</script>
KPCONSENTJS;
}
add_action('wp_footer','karpovka_form_consent_script',5);
