<?php
define('ABSPATH', __DIR__);
$meta = [
    1=>[
        'hero_subtitle'=>'Баня, сауна и хаммам',
        'bath_details'=>['items'=>[['title'=>'Русская','gold_text'=>'баня'], ['title'=>'Финская','gold_text'=>'сауна','gallery'=>[['img'=>'sauna.jpg']]], ['title'=>'Турецкий','gold_text'=>'хаммам']]],
        'bath_types'=>['cards'=>[['card_title'=>'Русская баня'],['card_title'=>'Финская сауна','link'=>'finnish']]],
        'spa_price_rows'=>[['name'=>'Баня','price'=>'5000'],['name'=>'Финская сауна','price'=>'3500'],['name'=>'Хамам','price'=>'4000']],
        'spa_faq'=>['items'=>[['question'=>'Как забронировать баню?'], ['question'=>'Что взять в сауну?'], ['question'=>'Где хаммам?']]],
    ],
    2=>['spa_price_rows'=>[['name'=>'Бассейн','price'=>'1000']], '_karpovka_section_order'=>['hero','pools','programs'], '_karpovka_hidden_sections'=>['sauna']],
];
function add_action($name,$callback,...$args) { $GLOBALS['hooks'][$name][]=$callback; }
function get_post_meta($id,$key=null,$single=true) { return $key === null ? ($GLOBALS['meta'][$id]??[]) : ($GLOBALS['meta'][$id][$key]??''); }
function metadata_exists($type,$id,$key) { return array_key_exists($key,$GLOBALS['meta'][$id]??[]); }
function update_post_meta($id,$key,$value) { $GLOBALS['meta'][$id][$key]=$value; }
function get_post($id) { return (object)['ID'=>$id]; }
function karpovka_get_builder_registry($post) { return ['sections'=>array_fill_keys($post->ID===4 ? ['hero','loyalty_one','gift_two','loyalty_two'] : ['hero','pools','sauna','programs'],[])]; }
function karpovka_get_page_layout($id,$registry) { return $GLOBALS['meta'][$id]['_karpovka_section_order']??array_keys($registry['sections']); }
function current_user_can(...$args) { return true; }
function wp_doing_ajax() { return false; }
function get_posts($args) { return ['spa-page.php'=>[2], 'bath-page.php'=>[1], 'gift-page.php'=>[3], 'loyalty-program.php'=>[4]][$args['meta_value']]; }
require __DIR__.'/../inc/client_content_updates.php';
function ensure($condition,$message) { if (!$condition) throw new RuntimeException($message); }
$before=$meta[1];
karpovka_transfer_bath_content(1,2);
ensure(count($meta[1]['bath_details']['items'])===1,'Bath contains non-bath details');
ensure(count($meta[2]['bath_details']['items'])===1,'Sauna was not transferred');
ensure($meta[2]['bath_details']['items'][0]['gallery'][0]['img']==='sauna.jpg','Sauna photo was lost');
ensure($meta[2]['bath_details']['items'][0]['section_id']==='finnish','Missing sauna anchor');
ensure(count($meta[1]['spa_price_rows'])===1 && count($meta[2]['spa_price_rows'])===2,'Prices lost or not moved');
ensure(count($meta[1]['spa_faq']['items'])===1 && count($meta[2]['spa_faq']['items'])===1,'FAQ not split');
ensure($meta[2]['stories']['slides'][0]['link']==='#finnish','SPA direction anchor broken');
ensure($meta[2]['_karpovka_section_order']===['hero','pools','sauna','programs'],'Wrong sauna order');
ensure($meta[2]['_karpovka_hidden_sections']===[],'Transferred sauna hidden');
ensure($meta[1]['_karpovka_before_content_update_20261105']===$before,'Backup differs');
ensure(!karpovka_content_kind($meta[1]['hero_subtitle']),'Hero still advertises other services');
$after=$meta;
karpovka_transfer_bath_content(1,2);
ensure($meta===$after,'Migration is not idempotent');
$meta[3]=['kp_gift_two'=>['title'=>'Бонусная карта','qr'=>'qr.png','steps'=>[['text'=>'Установите UDS']]]];
$meta[4]=['_karpovka_section_order'=>['hero','loyalty_one','loyalty_two']];
($GLOBALS['hooks']['admin_init'][0])();
ensure($meta[4]['kp_gift_two']===$meta[3]['kp_gift_two'],'UDS card not copied');
ensure($meta[4]['_karpovka_section_order']===['hero','loyalty_one','gift_two','loyalty_two'],'UDS card not after hand section');
ensure($meta[3]['hero_btn1_link']==='#gift-one','Gift hero not linked to constructor');
$meta[3]['spa_faq']['items'][0]['answer']='Ручная правка';
$after=$meta;
($GLOBALS['hooks']['admin_init'][0])();
ensure($meta===$after,'Manual changes overwritten on repeated admin request');
echo "Content transfer: OK (details, photos, prices, FAQ, anchors, backup, order, idempotence)\n";
