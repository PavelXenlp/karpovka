<?php
define('ABSPATH',__DIR__);
function add_action(...$args){}
function get_template_directory_uri(){return '/theme';}
function trailingslashit($value){return rtrim($value,'/').'/';}
require __DIR__.'/../inc/social_links.php';
require __DIR__.'/../inc/dining_page_migration.php';
require __DIR__.'/../inc/events_page_migration.php';
function karpovka_claim_modal($name){return false;}
$meta=[];
function get_the_ID(){return 1;}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$key]??'';}
function get_page_template_slug($id){return 'dining.php';}
function get_the_title(){return 'Кафе и банкетный зал';}
function get_post_type(...$args){return 'page';}
function metadata_exists(...$args){return true;}
function is_page_template(...$args){return false;}
function esc_html($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function esc_attr($value){return esc_html($value);}
function esc_url($value){return esc_html($value);}
function ensure($condition,$message){if(!$condition)throw new RuntimeException($message);}
$meta=['hero_title'=>'Кафе и банкетный зал','hero_btn1_text'=>'Обсудить мероприятие','hero_btn1_link'=>'#banquet'];
ob_start();include __DIR__.'/../includes/section-hero.php';$html=ob_get_clean();
ensure(str_contains($html,'href="#cta" class="btn btn--gold">Обсудить мероприятие</a>'),'Cafe event button must link to the lower form');
$meta['feedback_form']=['title'=>'Мой заголовок','section_id'=>'cafe-request'];
ensure(karpovka_dining_feedback_settings(1)['title']==='Мой заголовок','Saved cafe form overwritten');
ob_start();include __DIR__.'/../includes/section-hero.php';$html=ob_get_clean();
ensure(str_contains($html,'href="#cafe-request"'),'Cafe button ignores edited form anchor');
$meta=['hero_title'=>'СПА-центр','hero_btn1_text'=>'Записаться на СПА','hero_btn1_link'=>'#booking'];
ob_start();include __DIR__.'/../includes/section-hero.php';$html=ob_get_clean();
ensure(str_contains($html,'href="#booking" class="btn btn--gold">Записаться на СПА</a>'),'SPA button link changed');
$meta=['rec_seasons_title_before'=>'Выберите','rec_seasons_title_em'=>'сезон'];
ob_start();include __DIR__.'/../includes/recreation-seasons.php';$html=ob_get_clean();
ensure(str_contains($html,'Выберите <span'),'Season heading words merged');
echo "Client actions: OK (cafe form anchor and editable fields, unchanged SPA link, separated season title)\n";
