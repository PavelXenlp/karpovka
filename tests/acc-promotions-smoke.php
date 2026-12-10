<?php
require __DIR__.'/client-fixes-20261116-smoke.php';
function add_filter(...$args){}
function wp_is_post_revision($id){return false;}
function esc_url_raw($v){return $v;}
require __DIR__.'/../inc/acc_promotions.php';
require __DIR__.'/../inc/admin_page_builder.php';
$registry=karpovka_page_builder_registries();
check($registry['accommodation.php']['sections']['loyalty']['include']==='includes/acc-promotions.php','Accommodation still renders loyalty');
check($registry['stock.php']['sections']['loyalty']['include']==='includes/offers-loyalty.php','Offers page loyalty section changed');
$current=30;$meta[30]['offers_loyalty']=['lead'=>'Old loyalty text'];
ob_start();include __DIR__.'/../includes/acc-promotions.php';$html=ob_get_clean();
check(str_contains($html,'Смотреть акции')&&str_contains($html,'/aktsii/')&&!str_contains($html,'Old loyalty text'),'Promotions defaults/link incorrect');
$_POST=['acc_promotions_nonce'=>'valid','acc_promotions'=>['title'=>'Мой заголовок','gold'=>'','text'=>'Мой текст','button_text'=>'Все акции','button_url'=>'https://example.test/offers/']];
foreach($hooks['save_post_page'] as $save)$save(30);
ob_start();include __DIR__.'/../includes/acc-promotions.php';$html=ob_get_clean();
check(str_contains($html,'Мой текст')&&str_contains($html,'https://example.test/offers/')&&karpovka_acc_promotions_settings(30)['gold']==='','Editor changes or cleared fields not retained');
echo "Accommodation promotions: OK (replaced only accommodation section, editable fields/link, legacy data preserved)\n";
