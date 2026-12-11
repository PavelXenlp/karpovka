<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/styled_calendar.php';
function karpovka_form_today() { return function_exists('current_time') ? current_time('Y-m-d') : date('Y-m-d'); }
function karpovka_form_tomorrow(){return (new DateTimeImmutable(karpovka_form_today()))->modify('+1 day')->format('Y-m-d');}
function karpovka_validate_request_dates($fields) {
    $today=karpovka_form_today();
    foreach (['checkin','checkout','date'] as $key) {
        $value=$fields[$key] ?? '';
        if ($value==='' || ($key==='date' && !empty($fields['checkin']))) continue;
        $parsed=DateTime::createFromFormat('!Y-m-d',$value);
        if (!$parsed || $parsed->format('Y-m-d')!==$value) return karpovka_form_field_error($key,'Выберите корректную дату в календаре.');
        if ($value<$today) return karpovka_form_field_error($key,'Дата не может быть раньше сегодняшней.');
    }
    if (!empty($fields['checkin']) && !empty($fields['checkout']) && $fields['checkout']<=$fields['checkin']) return karpovka_form_field_error('checkout','Дата выезда должна быть позже даты заезда.');
    return true;
}
add_action('wp_footer',function(){ ?>
<style>
form input[type="date"]::-webkit-calendar-picker-indicator{
 background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23c8a46c' stroke-width='1.7' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='5' width='18' height='16' rx='1'/%3E%3Cpath d='M16 3v4M8 3v4M3 11h18M8 15h.01M12 15h.01M16 15h.01M8 18h.01M12 18h.01'/%3E%3C/svg%3E")!important;
 background-position:center!important;background-repeat:no-repeat!important;background-size:19px 19px!important;
 width:19px;height:19px;opacity:1!important;filter:none!important;cursor:pointer;
}
</style>
<script>
(()=>{
 if(window.karpovkaDateFields)return;window.karpovkaDateFields=true;
 const today=<?php echo json_encode(karpovka_form_today()); ?>;
 window.karpovkaFormToday=today;
 const next=value=>{const d=new Date(value+'T12:00:00');d.setDate(d.getDate()+1);return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');};
 const sync=form=>{
   form.querySelectorAll('input[type="date"]').forEach(input=>{input.min=today;});
   const from=form.querySelector('[name="checkin"]'),to=form.querySelector('[name="checkout"]');
   if(from&&to){to.min=from.value&&from.value>=today?next(from.value):next(today);}
 };
 document.querySelectorAll('form').forEach(sync);
 document.addEventListener('focusin',event=>{if(event.target.matches('input[type="date"]')&&event.target.form)sync(event.target.form);});
 document.addEventListener('change',event=>{const input=event.target;if(!input.matches('input[type="date"]')||!input.form)return;sync(input.form);const to=input.form.querySelector('[name="checkout"]');if(input.name==='checkin'&&to?.value&&to.value<to.min)to.value='';});
 document.addEventListener('reset',event=>setTimeout(()=>sync(event.target),0));
 new MutationObserver(changes=>{for(const change of changes)for(const node of change.addedNodes)if(node.nodeType===1){if(node.matches('form'))sync(node);node.querySelectorAll('form').forEach(sync);}}).observe(document.body,{childList:true,subtree:true});
})();
</script>
<?php },4);
