<?php
define('ABSPATH',__DIR__);
$hooks=[];$meta=[];$posts=[];
function add_action($key,$fn,...$args){$GLOBALS['hooks'][$key][]=$fn;}
function get_posts($args){return array_values(array_filter($GLOBALS['posts'],static fn($p)=>$p->post_type===$args['post_type']&&$p->post_status===$args['post_status']));}
function get_post_meta($id,$key,$single=true){return $GLOBALS['meta'][$id][$key]??'';}
function update_post_meta($id,$key,$value){$GLOBALS['meta'][$id][$key]=$value;}
function get_page_template_slug($id){return [10=>'reviews.php',20=>'spa-page.php',30=>'accommodation.php',40=>'contacts.php'][$id]??'';}
function get_the_date($format,$post){return '17.11.2026';}
function karpovka_normalize_review($row){return $row;}
function karpovka_get_builder_registry($post){return ['sections'=>['reviews'=>['include'=>'includes/reviews.php']]];}
function karpovka_get_hidden_page_sections($id,$registry){return $id===40?['reviews']:[];}
function wp_verify_nonce($value,$action){return $value==='valid';}
function wp_unslash($value){return $value;}
function wp_is_post_revision($id){return false;}
function current_user_can($cap){return $GLOBALS['admin']??true;}
function absint($value){return abs((int)$value);}
function check($value,$message){if(!$value)throw new RuntimeException($message);}
require __DIR__.'/consent-test-stubs.php';
require __DIR__.'/../inc/site_review_publication.php';
foreach([10,20,30,40] as $id)$posts[]=(object)['ID'=>$id,'post_type'=>'page','post_status'=>'publish','post_title'=>'Page '.$id];
foreach([100=>'publish',101=>'pending',102=>'publish'] as $id=>$status){
    $posts[]=(object)['ID'=>$id,'post_type'=>'karpovka_site_review','post_status'=>$status,'post_content'=>'Отзыв '.$id];
    $meta[$id]['_site_fields']=['name'=>'Гость','rating'=>2,'phone'=>'PRIVATE PHONE','email'=>'PRIVATE EMAIL','text'=>'OLD TEXT'];
}
$meta[100]['_site_review_pages']=[];$meta[101]['_site_review_pages']=[20];$meta[102]['_site_review_pages']=[20,30];
check(count(karpovka_published_site_reviews(10))===2,'Directory does not show all approved reviews / shows pending');
check(count(karpovka_published_site_reviews(20))===1 && count(karpovka_published_site_reviews(30))===1,'Selected pages routing wrong');
check(karpovka_published_site_reviews(40)===[],'Unselected page shows a review');
$public=json_encode(karpovka_published_site_reviews(10));
check(!str_contains($public,'PRIVATE')&&!str_contains($public,'OLD TEXT'),'Contacts leaked or editor text ignored');
$_POST=['site_review_publication_nonce'=>'valid','site_review_pages'=>['20','40','999']];
foreach($hooks['save_post_karpovka_site_review'] as $save)$save(100);
check($meta[100]['_site_review_pages']===[20],'Hidden or invalid page accepted');
$_POST=['site_review_publication_nonce'=>'valid'];foreach($hooks['save_post_karpovka_site_review'] as $save)$save(100);
check($meta[100]['_site_review_pages']===[],'Clearing selection failed');
$posts[array_key_last($posts)]->post_status='draft';check(count(karpovka_published_site_reviews(10))===1,'Unpublishing does not hide review');
$meta[100]['_site_consent']=['publication_consent'=>'0'];
check(karpovka_published_site_reviews(10)===[],'Review without optional publication consent exposed');
$filter=$GLOBALS['filters']['wp_insert_post_data'][0];
check($filter(['post_type'=>'karpovka_site_review','post_status'=>'publish'],['ID'=>100])['post_status']==='pending','Admin publish bypassed consent');
$meta[100]['_site_consent']['publication_consent']='1';
check(count(karpovka_published_site_reviews(10))===1,'Consented review not public');
echo "Review publication: OK (all reviews default, selected pages, pending/draft exclusion, editor text, hidden sections, no contact exposure)\n";
