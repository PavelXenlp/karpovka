<?php
require __DIR__.'/client-fixes-20261116-smoke.php';
function esc_url_raw($v){return filter_var($v,FILTER_SANITIZE_URL);}
require __DIR__.'/../inc/loyalty_content_updates.php';
require __DIR__.'/../inc/gift_two.php';
require __DIR__.'/../inc/offers_loyalty.php';
set_error_handler(static function($level,$message,$file,$line){throw new ErrorException($message,0,$level,$file,$line);});
$url='https://karpovka59.uds.app/c/join?ref=zngv7960';
$templates[10]='accommodation.php'; $templates[11]='stock.php'; $templates[12]='spa-page.php';
$original=['title'=>'Старый текст','section_id'=>'my-loyalty','image'=>'manual.jpg'];
foreach([10,11,12] as $id){$meta[$id]['offers_loyalty']=$original;karpovka_apply_loyalty_update($id);}
check($meta[12]['offers_loyalty']===$original,'Unrelated page changed');
check($meta[10]['offers_loyalty']['section_id']==='my-loyalty' && $meta[10]['offers_loyalty']['image']==='manual.jpg','Manual image/anchor lost');
check($meta[10]['_karpovka_loyalty_content_20261116_v1_backup']['value']===$original,'No original text backup');
foreach([10,11] as $id){
    $current=$id;ob_start();include __DIR__.'/../includes/offers-loyalty.php';$html=ob_get_clean();
    check(str_contains($html,esc_url($url))&&str_contains($html,'1000')&&str_contains($html,'3–10%'),'Loyalty section missing current copy/activation');
}
$meta[10]['offers_loyalty']['lead']='Мой новый текст';karpovka_apply_loyalty_update(10);
check($meta[10]['offers_loyalty']['lead']==='Мой новый текст','Repeated migration overwrites editor');
$current=13;$meta[13]['kp_gift_two']=['qr'=>'qr.png'];
ob_start();include __DIR__.'/../includes/gift-two.php';$qr=ob_get_clean();
check(strpos($qr,'class="uds-qr-code"')<strpos($qr,'class="btn btn--gold uds-activate"')&&str_contains($qr,esc_url($url)),'QR activation missing/before QR');
foreach(['kp_gift_two','offers_loyalty'] as $key){
    $_POST=[$key.'_nonce_field'=>'valid',$key=>['button_text'=>'Моя подпись','button_url'=>'https://example.test/activate']];
    foreach($hooks['save_post'] as $save)$save(13);
    check($meta[13][$key]['button_text']==='Моя подпись'&&$meta[13][$key]['button_url']==='https://example.test/activate','Button editor changes lost: '.$key);
}
$meta[13]['platforms_section']=['cards'=>[['name'=>'2ГИС','rating'=>'4.2','icon'=>'invalid-fa','link'=>'https://2gis.ru/perm']]];
ob_start();include __DIR__.'/../includes/platforms.php';$platform=ob_get_clean();
check(str_contains($platform,'data:image/png;base64,')&&str_contains($platform,'4.2')&&!str_contains($platform,'invalid-fa'),'2GIS icon/rating incorrect');
$meta[13]['platforms_section']['cards'][0]['icon_image']='custom.png';
ob_start();include __DIR__.'/../includes/platforms.php';$platform=ob_get_clean();
check(str_contains($platform,'custom.png')&&!str_contains($platform,'data:image/png;base64,'),'Custom icon lost priority');
ob_start();include __DIR__.'/../includes/rating.php';$rating=ob_get_clean();
check(substr_count($rating,'class="c-rating__star"')===5&&substr_count($rating,'class="c-rating__val">5')===5&&!str_contains($rating,'star--partial'),'Rating not restored with five stars/categories');
restore_error_handler();
echo "Loyalty/platforms: OK (scoped one-time editable copy, backup, three activation buttons, saved URLs, official 2GIS icon, manual scores, restored rating)\n";
