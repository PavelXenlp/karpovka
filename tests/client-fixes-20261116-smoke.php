<?php
define('ABSPATH',__DIR__);
define('OBJECT','OBJECT');
$meta=[]; $templates=[]; $current=1; $hooks=[];
function add_action($name,$fn,...$rest){$GLOBALS['hooks'][$name][]=$fn;}
function get_the_ID(){return $GLOBALS['current'];}
function get_the_title(){return 'Контакты';}
function get_post_type(){return 'page';}
function get_the_excerpt(){return '';}
function get_page_template_slug($id){return $GLOBALS['templates'][$id]??'contacts.php';}
function is_page_template($v){return in_array(get_page_template_slug(get_the_ID()),(array)$v,true);}
function is_front_page(){return false;}
function get_posts($args){return [];}
function get_page_by_path(...$args){return null;}
function home_url($path=''){return 'https://example.test/site'.$path;}
function get_permalink($id){return 'https://example.test/site/page-'.$id.'/';}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function metadata_exists($type,$id,$key){return array_key_exists($key,$GLOBALS['meta'][$id]??[]);}
function update_post_meta($id,$key,$value){$GLOBALS['meta'][$id][$key]=$value;}
function delete_post_meta($id,$key){unset($GLOBALS['meta'][$id][$key]);}
function esc_attr($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function esc_html($v){return esc_attr($v);}
function esc_url($v){return esc_attr($v);}
function wp_kses_post($v){return $v;}
function wpautop($v){return '<p>'.str_replace("\n",'<br>',$v).'</p>';}
function sanitize_text_field($v){return strip_tags((string)$v);}
function sanitize_textarea_field($v){return strip_tags((string)$v);}
function wp_unslash($v){return $v;}
function wp_verify_nonce(...$args){return true;}
function current_user_can(...$args){return true;}
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
require __DIR__.'/../inc/site_content_fixes.php';
require __DIR__.'/../inc/client_fixes_20261116.php';
require __DIR__.'/../inc/section_price.php';
check(karpovka_meta_default(1,'missing','','default')==='default','Missing field default');
$meta[1]['field']=''; check(karpovka_meta_default(1,'field','','default')==='','Cleared field returned a default');
$meta[1]['field']='0'; check(karpovka_meta_default(1,'field','0','default')==='0','Zero value lost');
$meta[1]=['hero_title'=>'Как нас найти','hero_gold'=>'','hero_subtitle'=>'','hero_btn1_text'=>'','hero_btn2_text'=>''];
ob_start(); include __DIR__.'/../includes/section-hero.php'; $hero=ob_get_clean();
check(!str_contains($hero,'комплекс')&&!str_contains($hero,'Виды бань'),'Bath defaults leaked to contact page');
$templates[2]='bath-page.php'; $current=2;$meta[2]=['hero_title'=>'Баня','hero_btn1_text'=>'Виды бань','hero_btn1_link'=>'#types'];
$GLOBALS['karpovka_rendered_modals']=[];ob_start();include __DIR__.'/../includes/section-hero.php';$bath=ob_get_clean();
check(!str_contains($bath,'Виды бань'),'Single bath still has a types button');
$meta[2]['cta_review']=['title'=>'Свяжитесь с нами'];ob_start();include __DIR__.'/../includes/cta.php';$cta=ob_get_clean();
check(substr_count($bath.$cta,'id="site-modal-booking"')===1&&substr_count($bath.$cta,'id="site-modal-callback"')===1,'Duplicate shared modals');
$templates[3]='accommodation.php';
$map='<section id="map"><a href="#types">Карта</a></section>';
$parts=['hero'=>'<a class="btn" href="#types">Выбрать проживание</a><a href="#custom">Правильный</a><a href="#">политикой конфиденциальности</a>',
 'objects'=>'<section id="actual-objects"></section><div id="custom"></div>','map'=>$map];
$html=karpovka_repair_section_links($parts,3);
check(str_contains($html,'href="#actual-objects"')&&str_contains($html,'href="#custom"'),'Existing section aliases not resolved');
check(str_contains($html,$map),'Map markup was changed');
check(str_contains($html,'https://example.test/site/confidentiality/'),'Policy link remains a placeholder');
$templates[4]='reviews.php';$html=karpovka_repair_section_links(['hero'=>'<a href="#reviews-list">Читать отзывы</a>','list'=>'<section id="reviews"></section>'],4);
check(str_contains($html,'href="#reviews"'),'Reviews alias not resolved');
$html=karpovka_repair_section_links(['help'=>'<a href="#feedback">Вопрос</a>','hero'=>'<div id="site-modal-callback"></div>'],5);
check(str_contains($html,'data-open-site-modal="callback"'),'Missing feedback form must open available callback');
$html=karpovka_repair_section_links(['activities'=>'<a href="" class="btn btn--gold js-open-modal-callback">Узнать подробности</a>'],5);
check(str_contains($html,'href="#site-modal-callback"')&&!str_contains($html,'data-open-site-modal="booking"'),'Existing callback button acquired a second booking handler');
check(karpovka_story_url('Активный отдых','#recreation')==='https://example.test/site/aktivnyy-otdyh/','Home scenario does not lead to page');
check(karpovka_story_url('Семейный отдых','/custom/')==='/custom/','Custom scenario URL replaced');
$templates[6]='spa-page.php';$current=6;
$meta[6]=['spa_price_eyebrow'=>'','spa_price_title'=>'Услуги','spa_price_gold'=>'','spa_price_subtitle'=>'',
 'spa_price_rows'=>[['name'=>'Бассейн','price'=>'1 000 ₽'],['name'=>'Массаж','price'=>'2 300 ₽']],
 'spa_price_cards'=>[['name'=>'Бассейн','rows'=>[['text'=>'старый тариф','price'=>'1 000 ₽']]],['name'=>'Массаж','rows'=>[['text'=>'1 час','price'=>'2 300 ₽']]]],
 'spa_detail_img'=>'untouched.jpg','karpovka_home_map'=>['markers'=>['untouched']],
 'platforms_section'=>['cards'=>[['name'=>'Яндекс','rating'=>'4.9'],['name'=>'2ГИС','rating'=>'4.9'],['name'=>'ВКонтакте','rating'=>'3.0']]]];
$before=$meta[6]; karpovka_apply_client_fixes_20261116(6);
check($meta[6]['spa_price_rows']===$before['spa_price_rows'] && $meta[6]['spa_price_cards']===$before['spa_price_cards'],'Manual pool prices changed');
check($meta[6]['spa_detail_img']===$before['spa_detail_img']&&$meta[6]['karpovka_home_map']===$before['karpovka_home_map'],'Image/map changed');
check(array_column($meta[6]['platforms_section']['cards'],'rating')===['4.9','4.9','3.0'],'Platform ratings incorrect');
ob_start();include __DIR__.'/../includes/section-price.php';$price=ob_get_clean();
check(!str_contains($price,'Бронирование минимум')&&!str_contains($price,'<p class="eyebrow">Стоимость</p>'),'Cleared price headings return');
check(substr_count($price,'1 000 ₽')===2&&substr_count($price,'2 300 ₽')===2,'Manual desktop/mobile prices changed');

$meta[6]['spa_price_rows'][0]['price']='777 ₽';karpovka_apply_client_fixes_20261116(6);
check($meta[6]['spa_price_rows'][0]['price']==='777 ₽','Migration overwrote a subsequent manual edit');
$_POST=['spa_price_nonce_field'=>'valid','spa_price_eyebrow'=>'','spa_price_subtitle'=>'','spa_price_rows'=>[['name'=>'Тариф','price'=>'450 ₽/чел.'],['name'=>'Дети','price'=>'Бесплатно']]];
foreach($hooks['save_post'] as $save)$save(6);
check($meta[6]['spa_price_rows'][0]['price']==='450 ₽/чел.'&&$meta[6]['spa_price_rows'][1]['price']==='Бесплатно','Currency suffix corrupted edited price');
check($meta[6]['spa_price_subtitle']==='','Cleared subtitle was not saved');
echo "Client fixes 16.11: OK (empty fields, hero, aliases, map/photo preservation, duplicate forms, rates, mobile cards, one-time migration)\n";
