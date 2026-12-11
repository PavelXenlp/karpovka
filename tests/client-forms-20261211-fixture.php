<?php
define('ABSPATH',__DIR__);define('OBJECT','OBJECT');$hooks=[];$template='spa-page.php';$claimed=[];$hero=[];
function add_action($key,$fn,...$args){$GLOBALS['hooks'][$key][]=$fn;}
function get_the_ID(){return 10;}function get_the_title(){return 'Заголовок страницы';}function get_post_type(){return 'page';}
function get_page_template_slug($id){return $GLOBALS['template'];}function current_time($format){return '2026-12-11';}
function get_post_meta($id,$key,$single=true){if($key==='acc_booking')return ['title'=>'Подобрать проживание','lead'=>'Поможем выбрать дом или номер','bg_image'=>'','format_opts'=>[['value'=>'eco','text'=>'Эко-дом'],['value'=>'room','text'=>'Номер']],'fields'=>[['key'=>'name','label'=>'Ваше имя','placeholder'=>'Как к вам обращаться'],['key'=>'phone','label'=>'Телефон','placeholder'=>'+7 (000) 000 00 00']]];if($key==='feedback_form'&&$GLOBALS['template']==='events.php')return array_replace(karpovka_dining_feedback_settings($id),['title'=>'Обсудить <strong>событие</strong>','topic_opts'=>[['value'=>'corporate','text'=>'Корпоратив'],['value'=>'wedding','text'=>'Свадьба']]]);return $GLOBALS['hero'][$key]??[];}
function metadata_exists($type,$id,$key){return isset($GLOBALS['hero'][$key]);}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES);}function esc_attr($s){return esc_html($s);}function esc_url($s){return esc_html($s);}function wp_kses_post($s){return $s;}
function wp_strip_all_tags($s){return strip_tags($s);}
function home_url($s){return 'https://example.test'.$s;}function get_page_by_path(...$args){return null;}
function karpovka_privacy_url(){return '/confidentiality/';}function wp_json_encode($v){return json_encode($v,JSON_UNESCAPED_UNICODE);}
function is_page_template($t){return in_array($GLOBALS['template'],(array)$t,true);}
function karpovka_social_links_html(...$args){return '';}function karpovka_hero_social_links(...$args){return [];}
function karpovka_claim_modal($key){if(isset($GLOBALS['claimed'][$key]))return false;$GLOBALS['claimed'][$key]=true;return true;}
function karpovka_template_url($template,$fallback){return $fallback;}
function karpovka_dining_feedback_settings($id){return ['title'=>'Оставьте заявку на <em>мероприятие</em>','desc'=>'Расскажите о вашем событии','name_label'=>'Ваше имя','phone_label'=>'Телефон','email_label'=>'Почта','topic_label'=>'Формат события','topic_opts'=>[['value'=>'banquet','text'=>'Банкет'],['value'=>'party','text'=>'Праздник']],'msg_label'=>'Пожелания','submit_text'=>'Отправить заявку','section_id'=>'cta','bg_image'=>''];}
require __DIR__.'/../inc/form_consent.php';require __DIR__.'/../inc/service_requests.php';
$result=[];
foreach(['spa-page.php','bath-page.php','recreation.php','dining.php','contacts.php','events.php','accommodation.php'] as $template){
 $claimed=[];$hero=['hero_title'=>'Заголовок','hero_subtitle'=>'Описание','hero_btn1_text'=>$template==='events.php'?'Обсудить событие':($template==='dining.php'?'Обсудить мероприятие':($template==='contacts.php'?'Как добраться':'Забронировать')),'hero_btn1_link'=>'#old','hero_btn2_text'=>'Задать вопрос'];
 ob_start();foreach($hooks['wp_head']??[] as $fn)$fn();echo '<section class="hero"><h1 class="hero__title">Главная</h1></section>';include __DIR__.'/../includes/section-hero.php';
 if($template==='accommodation.php')include __DIR__.'/../includes/acc-booking.php';elseif(in_array($template,['dining.php','events.php'],true))include __DIR__.'/../includes/feedback.php';elseif($template!=='contacts.php')include __DIR__.'/../includes/service-request.php';
 foreach($hooks['wp_footer'] as $fn)$fn();$result[$template]=ob_get_clean();
}
file_put_contents(__DIR__.'/../../../../tmp/client-forms-20261211-fixture.json',json_encode($result,JSON_UNESCAPED_UNICODE));
echo "Client forms fixture: OK\n";
