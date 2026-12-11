<?php
define('ABSPATH',__DIR__);$template='accommodation.php';
function get_the_ID(){return 10;}function get_the_title(){return 'Проживание';}function get_post_type(){return 'page';}
function get_page_template_slug($id){return $GLOBALS['template'];}
function get_post_meta($id,$key,$single){return ['hero_btn1_text'=>'Смотреть варианты','hero_btn1_link'=>'#formats'][$key]??'';}
function metadata_exists($type,$id,$key){return in_array($key,['hero_btn1_text','hero_btn1_link'],true);}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES);}function esc_attr($s){return esc_html($s);}function esc_url($s){return esc_html($s);}
function is_page_template($t){return $GLOBALS['template']===$t;}
function karpovka_social_links_html(...$args){return '';}function karpovka_hero_social_links(...$args){return [];}
function karpovka_claim_modal($key){return false;}function karpovka_template_url($t,$fallback){return $fallback;}
ob_start();include __DIR__.'/../includes/section-hero.php';$accommodation=ob_get_clean();
if(substr_count($accommodation,'id="tl-search-form"')!==1||!str_contains($accommodation,'data-open-travelline'))throw new Exception('Missing/duplicate TravelLine container');
$template='spa-page.php';ob_start();include __DIR__.'/../includes/section-hero.php';$spa=ob_get_clean();if(str_contains($spa,'data-open-travelline')||!str_contains($spa,'js-open-modal-booking'))throw new Exception('Other heroes changed');
file_put_contents(__DIR__.'/../../../../tmp/hero-travelline-fixture.html',$accommodation);
echo "TravelLine hero: OK (one search container, supplied embed, booking trigger, other heroes preserved)\n";
