<?php
define('ABSPATH',__DIR__);
function add_action(...$args) {}
function get_posts($args) { return [22]; }
function get_post_meta($id,$key,$single=true) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function karpovka_visibility_raw_meta($id,$key) { return get_post_meta($id,$key,true); }
function update_post_meta($id,$key,$value) { $GLOBALS['meta'][$id][$key]=$value; }
function ensure($ok,$message) { if (!$ok) throw new RuntimeException($message); }
require __DIR__.'/../inc/offers_current.php';
require __DIR__.'/../inc/home_offers.php';
require __DIR__.'/../inc/admin_page_builder.php';
$source=['current'=>[['section_id'=>'current','eyebrow'=>'Сезонное предложение','title_before'=>'Актуальные','title_em'=>'акции',
    'cards'=>[['title'=>'Будни в тишине','image'=>'/actual.jpg','desc'=>'Актуальные условия','modal_text'=>'Подробные условия','conditions'=>[['text'=>'Пн — Чт']]],
    ['title'=>'Скрытая акция','_kp_hidden'=>1]]]]];
$meta=[22=>['offers_sections'=>$source],1=>['offers_sections'=>['existing'=>[['section_id'=>'existing','cards'=>[]]]]]];
karpovka_initialize_home_offers(1);
$home=$meta[1]['offers_sections']['home-promotions'][0];
ensure($home['section_id']==='home-promotions','Wrong home anchor');
ensure($home['cards']===$source['current'][0]['cards'],'Actual cards, image, modal fields or hidden state not copied');
ensure(isset($meta[1]['offers_sections']['existing']),'Other home data overwritten');
ensure($meta[22]['offers_sections']===$source,'Source offers modified');
$meta[1]['offers_sections']['home-promotions'][0]['cards'][0]['title']='Моя акция на главной';
karpovka_initialize_home_offers(1);
ensure($meta[1]['offers_sections']['home-promotions'][0]['cards'][0]['title']==='Моя акция на главной','Home edits overwritten');
$meta[1]['offers_sections']['home-promotions']=[];
karpovka_initialize_home_offers(1);
ensure($meta[1]['offers_sections']['home-promotions']===[],'Deleted cards recreated');
$home_registry=karpovka_page_builder_registries()['index.php'];
$old=array_values(array_diff(array_keys($home_registry['sections']),['home_offers']));
$layout=karpovka_complete_page_layout($old,$home_registry);
ensure(array_search('home_offers',$layout,true)===array_search('hero',$layout,true)+1,'New section not placed after hero on existing home');
ensure($home_registry['sections']['home_offers']['callback']==='karpovka_home_highlights_box','Editable highlight fields missing');
ensure($home_registry['sections']['home_offers']['include']==='includes/home-highlights.php','Highlight template missing');
$custom=array_merge(['home_offers'],$old);
ensure(karpovka_complete_page_layout($custom,$home_registry)===$custom,'Saved custom order not preserved');
$previous=array_values(array_diff($old,['home_offers']));
array_splice($previous,array_search('advantages',$previous,true)+1,0,['home_offers']);
$meta[1]['_karpovka_home_section_order']=$previous;
$moved=karpovka_get_page_layout(1,$home_registry);
ensure(array_search('home_offers',$moved,true)===array_search('hero',$moved,true)+1,'Existing saved home layout not migrated');
$meta[1]['_karpovka_home_section_order']=$custom;
ensure(karpovka_get_page_layout(1,$home_registry)===$custom,'Migration repeated over manual ordering');
echo "Home offers: OK (actual content, editable independent copy, hidden cards, no resurrection, existing home placement and custom order)\n";
