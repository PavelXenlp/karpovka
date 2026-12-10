<?php
define('ABSPATH', __DIR__);
$filters=[]; $admin=true; $allowed=true;
function add_filter($name,$callback,$priority=10,$count=1) { $GLOBALS['filters'][$name]=$callback; }
function add_action(...$args) {}
function is_admin() { return $GLOBALS['admin']; }
function current_user_can(...$args) { return $GLOBALS['allowed']; }
function wp_verify_nonce($value,$action) { return $value==='valid' && $action==='karpovka_item_visibility_12'; }
function wp_unslash($value) { return $value; }
function get_post_meta($id,$key,$single=true) {
    $callback=$GLOBALS['filters']['get_post_metadata'];
    $check=$callback(null,$id,$key,$single);
    if ($check!==null) return $single ? $check[0] : $check;
    $raw=$GLOBALS['meta'][$key]??'';
    return $single ? $raw : [$raw];
}
function verify($ok,$message) { if (!$ok) throw new RuntimeException($message); }
function get_the_ID() { return 12; }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_-]/','',strtolower($value)); }
function esc_html($value) { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
function esc_attr($value) { return esc_html($value); }
function esc_url($value) { return esc_html($value); }
function update_post_meta($id,$key,$value) { $GLOBALS['meta'][$key]=$value; return true; }
function current_time($format) { return '2026-11-26 12:00:00'; }
function trailingslashit($value) { return rtrim($value,'/').'/'; }
function get_template_directory_uri() { return '/theme'; }
require __DIR__.'/../inc/item_visibility.php';
$cards=[['title'=>'Для двоих','desc'=>'Описание','image'=>'/first.jpg','conditions'=>[['text'=>'Круглый год']]],['title'=>'День восстановления','image'=>'/second.jpg']];
$source=['spa'=>[['section_id'=>'spa','cards'=>$cards]]];
$_POST=['post_ID'=>12,'karpovka_item_visibility_nonce'=>'valid','karpovka_item_visibility'=>json_encode([
    ['root'=>'offers_sections','path'=>['spa','0','cards','0'],'signatures'=>[1=>['section_id'=>'spa'],3=>['title'=>'Для двоих']],'hidden'=>true],
],JSON_UNESCAPED_UNICODE)];
$saved=karpovka_visibility_save_meta($source,'offers_sections');
verify(!empty($saved['spa'][0]['cards'][0]['_kp_hidden']),'Hidden flag not saved');
verify($saved['spa'][0]['cards'][0]['image']==='/first.jpg','Hidden image lost');
verify($saved['spa'][0]['cards'][0]['conditions']===$cards[0]['conditions'],'Hidden nested fields lost');
$meta=['offers_sections'=>$saved,'private_data'=>$saved];
verify(count(get_post_meta(12,'offers_sections',true)['spa'][0]['cards'])===2,'Admin must retain hidden cards');
$admin=false;
verify(count(get_post_meta(12,'offers_sections',true)['spa'][0]['cards'])===1,'Hidden card still public');
verify(get_post_meta(12,'offers_sections',true)['spa'][0]['cards'][0]['title']==='День восстановления','Wrong card hidden');
verify(count(get_post_meta(12,'offers_sections',false)[0]['spa'][0]['cards'])===1,'Multi-value metadata not filtered');
$GLOBALS['offers_block_id']='spa';
ob_start(); (static function () { include __DIR__.'/../includes/offers-current.php'; })(); $html=ob_get_clean();
verify(!str_contains($html,'Для двоих') && !str_contains($html,'/first.jpg'),'Hidden card or its modal remains in public HTML');
verify(str_contains($html,'День восстановления') && str_contains($html,'/second.jpg'),'Visible card disappeared');
verify(get_post_meta(12,'private_data',true)===$saved,'Unrelated metadata changed');
$admin=true;
$payload=json_decode($_POST['karpovka_item_visibility'],true); $payload[0]['hidden']=false;
$_POST['karpovka_item_visibility']=json_encode($payload);
$restored=karpovka_visibility_save_meta($saved,'offers_sections');
verify($restored===$source,'Showing a card must restore the original data exactly');
// A removed/empty row changes numeric indexes; match by sanitized content.
$payload[0]['path']=['spa','0','cards','8']; $payload[0]['signatures'][3]=['title'=>'День восстановления']; $payload[0]['hidden']=true;
$_POST['karpovka_item_visibility']=json_encode($payload);
$reindexed=karpovka_visibility_save_meta($source,'offers_sections');
verify(!empty($reindexed['spa'][0]['cards'][1]['_kp_hidden']) && empty($reindexed['spa'][0]['cards'][0]['_kp_hidden']),'Deleted/reindexed neighbor hides wrong card');
$jsonPayload=[['root'=>'kp_loyalty_three','path'=>['cards','0'],'signatures'=>[1=>['title'=>'Правило']],'hidden'=>true]];
$_POST['karpovka_item_visibility']=json_encode($jsonPayload);
$json=karpovka_visibility_save_meta(['cards'=>[['title'=>'Правило','text'=>'<p>Текст</p>']]],'kp_loyalty_three');
verify(!empty($json['cards'][0]['_kp_hidden']),'Legacy JSON card not supported');
verify(karpovka_visibility_strip($json)['cards']===[],'All hidden cards must produce an empty list');
$allowed=false;
verify(karpovka_visibility_save_meta($source,'offers_sections')===$source,'Permissions bypassed');
$allowed=true; $_POST['karpovka_item_visibility_nonce']='bad';
verify(karpovka_visibility_save_meta($source,'offers_sections')===$source,'Nonce bypassed');
$paths=[]; karpovka_visibility_hidden_paths($saved,[],$paths);
verify($paths===[['spa','0','cards','0']],'Saved admin visibility not restored');
$allowed=true;
// Server fallback protects old editors that submit no disabled field values.
$custom=['title'=>'Мой пакет','image'=>'/custom.jpg','desc'=>'Сохранённый текст','modal_text'=>'Подробности','conditions'=>[['text'=>'3 ночи']]];
$other=['title'=>'Другой пакет','desc'=>'Не менять'];
$meta['acc_offers']=['title_before'=>'Наши пакеты','cards'=>[$custom,$other]];
$_POST=['post_ID'=>12,'karpovka_item_visibility_nonce'=>'valid','karpovka_item_visibility'=>json_encode([
    ['root'=>'acc_offers','path'=>['cards','0'],'signatures'=>[1=>['title'=>'Мой пакет','_kp_position'=>0]],'hidden'=>true],
])];
$protected=karpovka_visibility_save_meta(['title_before'=>'Наши пакеты','cards'=>[$other]],'acc_offers');
verify(count($protected['cards'])===2 && !empty($protected['cards'][0]['_kp_hidden']),'Server did not restore a missing disabled card');
$preserved=$protected['cards'][0]; unset($preserved['_kp_hidden']);
verify($preserved===$custom && $protected['cards'][1]===$other,'Server fallback modified hidden data or its neighbor');
$meta['acc_offers']=$protected;
$admin=false;
verify(count(karpovka_visibility_raw_meta(12,'acc_offers')['cards'])===2,'Raw reads must include hidden rows even outside admin');
verify(count(get_post_meta(12,'acc_offers',true)['cards'])===1,'Protected hidden card became public');
$admin=true; $_POST=[];
require __DIR__.'/../inc/stock_page_migration.php';
require __DIR__.'/../inc/item_visibility_recovery.php';
$defaults=karpovka_stock_page_migration_data()['acc_offers'];
$remaining=array_slice($defaults['cards'],1); $remaining[0]['desc']='Свой текст соседней карточки';
$meta['acc_offers']=['title_before'=>'Мой заголовок','cards'=>$remaining];
$recovery=karpovka_restore_first_accommodation_package(12);
verify($recovery['title']==='Длинные выходные','Requested first card was not recovered');
verify($meta['acc_offers']['cards'][0]===$defaults['cards'][0],'Recovery lost source fields');
verify(array_slice($meta['acc_offers']['cards'],1)===$remaining && $meta['acc_offers']['title_before']==='Мой заголовок','Recovery overwrote current neighbors or headings');
verify(count($meta['_karpovka_visibility_backups_v2'])===1,'Pre-recovery data not archived');
verify(karpovka_restore_first_accommodation_package(12)===false && count($meta['acc_offers']['cards'])===3,'Recovery duplicated a card');
$meta['acc_offers']['cards'][0]['_kp_hidden']=1;
verify(karpovka_restore_first_accommodation_package(12)===false && !empty($meta['acc_offers']['cards'][0]['_kp_hidden']),'One-time recovery overrides later intentional hiding');
echo "Item visibility: OK (hide/show, preserved fields, public/admin isolation, reindexing, legacy JSON, empty lists, nonce and permissions)\n";
echo "Recovery: OK (missing disabled rows, raw access, first package, unchanged neighbors, archive, no repeated recovery)\n";
