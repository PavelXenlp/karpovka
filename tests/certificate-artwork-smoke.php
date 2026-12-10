<?php
require __DIR__.'/certificate-order-smoke.php';
function esc_html($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function esc_url($v){return esc_html($v);}
function admin_url($path){return 'https://example.test/wp-admin/'.$path;}
function add_query_arg($args,$url){return $url.'?'.http_build_query($args);}
function wp_nonce_url($url,$action){return $url.'&_wpnonce=test';}
function wp_upload_dir(){return ['basedir'=>sys_get_temp_dir()];}
function wp_normalize_path($v){return str_replace('\\','/',$v);}
function trailingslashit($v){return rtrim($v,'/').'/';}
function check_artwork($condition,$message){if(!$condition)throw new Exception($message);}
function png_chunk($type,$data){return pack('N',strlen($data)).$type.$data.pack('N',crc32($type.$data));}
$temporary=tempnam(sys_get_temp_dir(),'certificate-artwork-');
$png=$temporary.'.png';
try {
    $data="\x89PNG\r\n\x1a\n".png_chunk('IHDR',pack('NNCCCCC',600,400,8,6,0,0,0));
    $data.=png_chunk('IDAT',gzcompress(str_repeat("\0".str_repeat("\xff\xff\xff\xff",600),400))).png_chunk('IEND','');
    file_put_contents($png,$data);
    $file=['error'=>UPLOAD_ERR_OK,'tmp_name'=>$png,'name'=>'untrusted.php'];
    check_artwork(!is_wp_error(karpovka_validate_certificate_artwork($file)),'Valid PNG rejected');
    $GLOBALS['cert_settings']=['validity_months'=>18];$GLOBALS['rate']=false;
    $order=array_merge($valid,['artwork_version'=>'1','render_created_date'=>'2026-11-17','render_validity_months'=>'18','show_validity'=>'1','wish'=>"Поздравляю!\nЖелаю: тёплого отдыха."]);
    $count=count($GLOBALS['saved']);
    check_artwork(!submit($order)->success && count($GLOBALS['saved'])===$count,'New constructor accepted missing PNG');
    check_artwork(!submit(array_merge($order,['render_validity_months'=>'12']),['certificate_artwork'=>$file])->success,'PNG with stale validity accepted');
    $result=submit($order,['certificate_artwork'=>$file]);
    check_artwork($result->success,'PNG order rejected');
    $last=end($GLOBALS['saved']);$rows=$last['meta_input']['_certificate_order_rows'];
    $number=$GLOBALS['request_meta']['_certificate_number'];
    check_artwork(is_string($number)&&$number!==''&&str_contains($last['post_title'],$number)&&str_contains($last['post_content'],$number),'Unique number missing from stored request/search text');
    $values=array_column($rows,'value','label');
    check_artwork($values['Срок действия после оформления']==='18 месяцев'&&$values['Пожелание']===$order['wish'],'Structured rows lost multiline wish or frozen validity');
    check_artwork($GLOBALS['request_meta']['_certificate_artwork']['file']==='/test/uploaded-preview.png','PNG not attached to order');
    ob_start();karpovka_certificate_details_box((object)['ID'=>12,'post_content'=>$last['post_content']]);$admin=ob_get_clean();
    check_artwork(str_contains($admin,'<table')&&str_contains($admin,'Скачать сертификат PNG')&&str_contains($admin,'<img')&&str_contains($admin,$number),'Admin table, number, image or download missing');
    check_artwork(str_contains($admin,'max-width:560px')&&str_contains($admin,'Открыть в полном размере'),'Compact certificate preview missing');
    $old=$last['meta_input']['_certificate_validity_snapshot'];
    $GLOBALS['cert_settings']=['validity_months'=>3];
    check_artwork($old['months']===18,'Existing validity changed');
    check_artwork(karpovka_certificate_artwork_path(['file'=>$png])===realpath($png),'Valid stored image path rejected');
    check_artwork(karpovka_certificate_artwork_path(['file'=>__FILE__])===false,'Path outside uploads allowed');
    $GLOBALS['cert_settings']=['validity_months'=>18];$GLOBALS['rate']=false;
    $result=submit(array_merge($order,['artwork_version'=>'fallback','artwork_error'=>'Не удалось подготовить изображение.']));
    check_artwork($result->success&&$GLOBALS['request_meta']['_certificate_artwork_status']==='failed','Capture error blocked request instead of saving data');
    check_artwork(str_contains($result->payload['message'],'все данные заявки сохранены'),'Fallback response hides missing image');
    unset($GLOBALS['request_meta']['_certificate_artwork']);
    ob_start();karpovka_certificate_details_box((object)['ID'=>12,'post_content'=>end($GLOBALS['saved'])['post_content']]);$fallback_admin=ob_get_clean();
    check_artwork(str_contains($fallback_admin,'Заявка сохранена полностью')&&str_contains($fallback_admin,'<table'),'Fallback admin notice or data table missing');
    $GLOBALS['cert_settings']=['validity_months'=>18];$GLOBALS['rate']=false;$GLOBALS['fail_save']=true;
    check_artwork(!submit($order,['certificate_artwork'=>$file])->success,'Database failure reported as success');
    check_artwork(in_array('/test/uploaded-preview.png',$GLOBALS['deleted_files']??[],true),'Failed order left orphaned PNG');
    $GLOBALS['fail_save']=false;
    $GLOBALS['request_meta']['_certificate_order_rows']='';$GLOBALS['request_meta']['_certificate_artwork']='';$GLOBALS['request_meta']['_certificate_artwork_error']='';
    ob_start();karpovka_certificate_details_box((object)['ID'=>12,'post_content'=>"Сумма: 5 000 ₽\nПожелание: <script>alert(1)</script>\nЕщё пожелание: с праздником!\nТелефон: +79991234567"]);$legacy=ob_get_clean();
    check_artwork(!str_contains($legacy,'<script>')&&str_contains($legacy,'5 000 ₽')&&str_contains($legacy,'изображение не сохранено'),'Legacy rendering unsafe or lost data');
    echo "Certificate artwork PHP: OK (PNG validation, required capture, immutable table, multiline text, admin image/download, path boundary, failed-order cleanup, legacy rows)\n";
} finally { unlink($temporary);unlink($png); }
