<?php
define('ABSPATH', __DIR__);
define('MINUTE_IN_SECONDS', 60);
function add_action($hook,$callback,...$args) { $GLOBALS['certificate_hooks'][$hook][]=$callback; }
function add_filter($key,$callback,...$args){$GLOBALS['mail_filters'][$key][]=$callback;}
function remove_filter($key,$callback,...$args){foreach($GLOBALS['mail_filters'][$key]??[] as $i=>$fn)if($fn===$callback)unset($GLOBALS['mail_filters'][$key][$i]);}
function current_datetime() { return new DateTimeImmutable('2026-11-17 14:30:00',new DateTimeZone('Asia/Yekaterinburg')); }
function wp_is_post_revision($id) { return false; }
function current_user_can(...$args) { return true; }
function wp_verify_nonce(...$args) { return true; }
function wp_kses_post($v) { return $v; }
function get_template_directory_uri() { return '/theme'; }
function get_permalink($id) { return 'https://example.test/certificates/'; }
function get_post_meta($id,$key,$single=true) { return $key==='karpovka_certificate_builder' ? array_merge(['designs'=>'pine-dawn | Рассвет | | https://example.test/pine.png'],$GLOBALS['cert_settings']??[]) : ($GLOBALS['request_meta'][$key]??''); }
function sanitize_key($v) { return preg_replace('/[^a-z0-9_-]/','',strtolower($v)); }
function esc_url_raw($v, $p=[]) { return $v; }
function check_ajax_referer(...$args) { return true; }
function wp_unslash($v) { return $v; }
function wp_slash($v) { return $v; }
function absint($v) { return abs((int)$v); }
function get_page_template_slug($id) { return 'gift-page.php'; }
function get_post_status($id) { return 'publish'; }
function sanitize_text_field($v) { return trim(strip_tags($v)); }
function sanitize_textarea_field($v) { return trim(strip_tags($v)); }
function sanitize_email($v) { return filter_var($v,FILTER_SANITIZE_EMAIL); }
function is_email($v) { return filter_var($v,FILTER_VALIDATE_EMAIL); }
function wp_salt() { return 'test'; }
function get_transient($key) { return $GLOBALS['rate']??false; }
function set_transient(...$args) { $GLOBALS['rate']=true; }
$GLOBALS['notification_options']=['karpovka_requests_email'=>'admin@example.test','admin_email'=>'fallback@example.test'];
function get_option($key,$default=false) { return $GLOBALS['notification_options'][$key]??$default; }
function wp_insert_post($post,$error) { if(!empty($GLOBALS['fail_save']))return new WP_Error('save','Failed'); $GLOBALS['saved'][]=$post; foreach($post['meta_input']??[] as $key=>$value)$GLOBALS['request_meta'][$key]=$value; return 12; }
class WP_Error { function __construct(public $code, public $message,public $data=[]) {} function get_error_message() { return $this->message; } function get_error_data(){return $this->data;} }
function is_wp_error($v) { return $v instanceof WP_Error; }
function wp_get_image_mime($path) { $info=@getimagesize($path); return $info['mime']??false; }
function wp_getimagesize($path) { return @getimagesize($path); }
function wp_generate_password(...$args) { return 'unique-test-name'; }
function wp_handle_upload($file,$overrides) {
    if (!str_ends_with($file['name'],'.png') || ($overrides['test_form']??true)) throw new Exception('Unsafe upload filename or options');
    if(str_starts_with($file['name'],'certificate-preview-'))return ['url'=>'https://example.test/uploads/preview.png','file'=>'/test/uploaded-preview.png'];
    return ['url'=>'https://example.test/uploads/custom.png', 'file'=>'/test/uploaded.png'];
}
function wp_delete_file($file){$GLOBALS['deleted_files'][]=$file;}
function wp_mail(...$args) { $GLOBALS['mail']=$args; return false; }
function update_post_meta($id,$key,$value) { $GLOBALS['request_meta'][$key]=$value; }
function add_post_meta($id,$key,$value,$unique=false) { if($unique&&isset($GLOBALS['request_meta'][$key]))return false;update_post_meta($id,$key,$value);return true; }
function wp_update_post($post) { $last=count($GLOBALS['saved'])-1; foreach($post as $key=>$value)if($key!=='ID')$GLOBALS['saved'][$last][$key]=$value;return $post['ID']; }
class AjaxResult extends Exception { public $success; public $payload; function __construct($ok,$data) { $this->success=$ok; $this->payload=$data; } }
function wp_send_json_error($data,$status=200) { throw new AjaxResult(false,$data); }
function wp_send_json_success($data) { throw new AjaxResult(true,$data); }
require __DIR__.'/consent-test-stubs.php';
require __DIR__.'/../inc/certificate_builder.php';
if (karpovka_certificate_defaults()['designs'] !== '') throw new Exception('Certificate backgrounds must come from the editor');
$many=[];for($i=1;$i<=24;$i++)$many[]='design-'.$i.' | | | https://example.test/'.$i.'.jpg';
if(count(karpovka_certificate_designs(['designs'=>implode("\n",$many)]))!==24)throw new Exception('Certificate gallery has a fixed image count');
function submit($data,$files=[]) { $_POST=$data; $_FILES=$files; try { karpovka_certificate_order(); } catch (AjaxResult $r) { return $r; } throw new Exception('No response'); }
$valid=['page_id'=>'1','design'=>'pine-dawn','amount'=>'5000','name'=>'Тест','phone'=>'+7 (999) 123 45 67','recipient'=>'Анна','sender'=>'Олег','wish'=>'Тёплого отдыха!','consent'=>'1','contact'=>'phone','text_layout'=>'personal','show_recipient'=>'1','show_wish'=>'1','show_sender'=>'1'];
foreach ([['amount'=>'-1'],['amount'=>'9999999'],['amount'=>'5000.5'],['design'=>'fake'],['phone'=>'+7 (999)'],['consent'=>''],['wish'=>str_repeat('а',351)],['contact'=>'email','email'=>'invalid'],['text_layout'=>'fake'],['show_validity'=>'2']] as $bad) {
    if (submit(array_merge($valid,$bad))->success) throw new Exception('Invalid data accepted');
}
if (!empty($GLOBALS['saved'])) throw new Exception('Invalid requests saved');
$result=submit($valid);
if (!$result->success || count($GLOBALS['saved'])!==1 || !str_contains($GLOBALS['saved'][0]['post_content'],'Тёплого отдыха!') || $GLOBALS['request_meta']['_notification_sent']!=='0') throw new Exception('Valid request not retained after mail failure');
if (str_contains($GLOBALS['saved'][0]['post_content'],'От кого:') || isset($GLOBALS['request_meta']['_certificate_presentation']['options']['sender'])) throw new Exception('Sender name is still used on certificate');
if (submit($valid)->success || count($GLOBALS['saved'])!==1) throw new Exception('Rate limit failed');
$GLOBALS['rate']=false;
$custom=array_merge($valid,['design'=>'__custom']);
if (submit($custom)->success) throw new Exception('Custom design accepted without image');
$temporary=tempnam(sys_get_temp_dir(),'kr-cert-');
try {
    file_put_contents($temporary,'<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
    if (submit($custom,['custom_background'=>['error'=>UPLOAD_ERR_OK,'tmp_name'=>$temporary,'name'=>'fake.jpg']])->success) throw new Exception('Non-image upload accepted');
    $handle=fopen($temporary,'c+'); ftruncate($handle,8388609); fclose($handle);
    if (submit($custom,['custom_background'=>['error'=>UPLOAD_ERR_OK,'tmp_name'=>$temporary,'name'=>'huge.png']])->success) throw new Exception('Oversized file accepted');
    file_put_contents($temporary,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    $result=submit($custom,['custom_background'=>['error'=>UPLOAD_ERR_OK,'tmp_name'=>$temporary,'name'=>'unsafe.php']]);
    if (!$result->success || count($GLOBALS['saved'])!==2 || !str_contains($GLOBALS['saved'][1]['post_content'],'https://example.test/uploads/custom.png') || $GLOBALS['request_meta']['_certificate_background_url']!=='https://example.test/uploads/custom.png') throw new Exception('Custom background lost from saved order');
} finally { unlink($temporary); }
$GLOBALS['rate']=false;
$result=submit(array_merge($valid,['text_layout'=>'center','show_wish'=>'0','show_recipient'=>'0','show_sender'=>'0','show_validity'=>'1']));
$last=end($GLOBALS['saved']);
if (!$result->success || !str_contains($last['post_content'],'Пожелание: не показывать') || !str_contains($last['post_content'],'12 месяцев с момента оформления') || str_contains($last['post_content'],'Действителен до') || $GLOBALS['request_meta']['_certificate_presentation']['layout']!=='center') throw new Exception('Layout or optional content not retained');
if (karpovka_certificate_validity_text(['validity_months'=>12]) !== 'Дата создания: 17.11.2026. Срок действия — 12 месяцев с момента оформления.') throw new Exception('Validity text does not match new policy');
$old=$GLOBALS['saved'][0]['meta_input']['_certificate_validity_snapshot'];
$GLOBALS['cert_settings']=['validity_months'=>6];$GLOBALS['rate']=false;$result=submit($valid);$new=end($GLOBALS['saved'])['meta_input']['_certificate_validity_snapshot'];
if (!$result->success||$old['months']!==12||$new['months']!==6||$old['created_date']!=='2026-11-17'||$new['starts_at']!=='issue'||isset($new['end_date'])||$GLOBALS['saved'][0]['meta_input']['_certificate_validity_snapshot']!==$old) throw new Exception('Settings change altered an old certificate or expiry date retained');
foreach([1=>'1 месяц',2=>'2 месяца',12=>'12 месяцев',21=>'21 месяц',24=>'24 месяца'] as $months=>$text) if(karpovka_certificate_period_text($months)!==$text)throw new Exception('Period wording wrong');
foreach([[0,6,6],[1,6,18],[10,11,120],[0,0,6]] as [$years,$months,$expected]) {
    $_POST=['karpovka_certificate_nonce'=>'valid','karpovka_certificate_builder'=>['validity_years'=>$years,'validity_extra_months'=>$months]];
    foreach($GLOBALS['certificate_hooks']['save_post_page'] as $save)$save(1);
    if($GLOBALS['request_meta']['karpovka_certificate_builder']['validity_months']!==$expected)throw new Exception('Editor validity period was not saved correctly');
}
echo "Certificate order: OK (server validation, persistence, mail failure, repeat protection)\n";
