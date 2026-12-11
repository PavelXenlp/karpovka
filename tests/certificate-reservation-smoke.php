<?php
define('ABSPATH',__DIR__);define('MINUTE_IN_SECONDS',60);
$db=[];$options=['karpovka_requests_email'=>'owner@example.test'];$transients=[];$mails=[];
function add_action(...$args){}
function add_filter(...$args){}
function remove_filter(...$args){}
function current_datetime(){return new DateTimeImmutable('2026-11-19 12:00:00',new DateTimeZone('Asia/Yekaterinburg'));}
function get_template_directory_uri(){return '/theme';}
function get_post_meta($id,$key,$single=true){return $key==='karpovka_certificate_builder'?['designs'=>'pine | Еловые ветки | | https://example.test/pine.png','validity_months'=>18]:($GLOBALS['db'][$id]['meta_input'][$key]??'');}
function update_post_meta($id,$key,$value){$GLOBALS['db'][$id]['meta_input'][$key]=$value;}
function add_post_meta($id,$key,$value,$unique=false){if($unique&&get_post_meta($id,$key)!=='')return false;update_post_meta($id,$key,$value);return true;}
function get_post_type($id){return $GLOBALS['db'][$id]['post_type']??'page';}
function get_post_status($id){return $id===1?'publish':($GLOBALS['db'][$id]['post_status']??false);}
function get_page_template_slug($id){return 'gift-page.php';}
function wp_insert_post($post,$error){if(!empty($GLOBALS['fail_save']))return new WP_Error('db','failed');$id=$post['ID']??0;if(!$id)$id=100+count($GLOBALS['db']);$old=$GLOBALS['db'][$id]??[];$meta=array_merge($old['meta_input']??[],$post['meta_input']??[]);$GLOBALS['db'][$id]=array_merge($old,$post,['meta_input'=>$meta]);return $id;}
function wp_update_post($post){return wp_insert_post($post,true);}
function wp_unslash($value){return $value;}
function wp_slash($value){return $value;}
function absint($value){return abs((int)$value);}
function sanitize_text_field($value){return trim(strip_tags($value));}
function sanitize_key($value){return preg_replace('/[^a-z0-9_-]/','',strtolower($value));}
function esc_url_raw($value,...$args){return $value;}
function sanitize_textarea_field($value){return trim(strip_tags($value));}
function sanitize_email($value){return filter_var($value,FILTER_SANITIZE_EMAIL);}
function is_email($value){return filter_var($value,FILTER_VALIDATE_EMAIL);}
function wp_salt(){return 'test';}
function check_ajax_referer(...$args){return true;}
function get_transient($key){return $GLOBALS['transients'][$key]??false;}
function set_transient($key,$value,$ttl){$GLOBALS['transients'][$key]=$value;}
function get_option($key,$default=false){return $GLOBALS['options'][$key]??$default;}
function add_option($key,$value,...$args){if(isset($GLOBALS['options'][$key]))return false;$GLOBALS['options'][$key]=$value;return true;}
function delete_option($key){unset($GLOBALS['options'][$key]);}
function wp_generate_password(...$args){return bin2hex(random_bytes(24));}
function get_permalink($id){return 'https://example.test/certificates/';}
class WP_Error{function __construct(public $code,public $message,public $data=[]){}function get_error_message(){return $this->message;} function get_error_data(){return $this->data;}}
function is_wp_error($value){return $value instanceof WP_Error;}
class Reply extends Exception{function __construct(public $ok,public $data){}}
function wp_send_json_error($data,$status=200){throw new Reply(false,$data);}
function wp_send_json_success($data){throw new Reply(true,$data);}
function wp_getimagesize($file){return getimagesize($file);}
function wp_get_image_mime($file){return getimagesize($file)['mime'];}
function wp_handle_upload($file,$overrides){return ['file'=>$file['tmp_name'],'url'=>'https://example.test/certificate.png'];}
function wp_delete_file($file){$GLOBALS['deleted'][]=$file;}
function wp_upload_dir(){return ['basedir'=>sys_get_temp_dir()];}
function wp_normalize_path($value){return str_replace('\\','/',$value);}
function trailingslashit($value){return rtrim($value,'/').'/';}
function wp_mail(...$args){$GLOBALS['mails'][]=$args;return true;}
function check($condition,$message){if(!$condition)throw new RuntimeException($message);}
require __DIR__.'/consent-test-stubs.php';
require __DIR__.'/../inc/certificate_builder.php';
function send_order($data,$file=null){$_POST=$data;$_FILES=$file?['certificate_artwork'=>$file]:[];try{karpovka_certificate_order();}catch(Reply $reply){return $reply;}throw new Exception('No response');}
$valid=['page_id'=>'1','design'=>'pine','amount'=>'5000','phone'=>'+79991234567','name'=>'Анна','consent'=>'1','contact'=>'phone','text_layout'=>'center','show_validity'=>'0'];
$prepared=send_order(array_merge($valid,['reserve_number'=>'1']));
check($prepared->ok&&isset($prepared->data['reservation']),'Number reservation failed');$r=$prepared->data['reservation'];
check(count($db)===1&&$db[$r['id']]['post_status']==='auto-draft'&&!$mails,'Reservation became a visible request or sent email');
check(!str_contains(json_encode($db),'Анна')&&!str_contains(json_encode($db),'+79991234567'),'Reservation stored personal data before submission');
$next=send_order(array_merge($valid,['reserve_number'=>'1']));check($next->ok&&$next->data['reservation']['number']!==$r['number'],'Reserved numbers collide');
$final=array_merge($valid,['reserved_id'=>$r['id'],'reserved_token'=>$r['token'],'render_certificate_number'=>$r['number'],'artwork_version'=>'2','render_created_date'=>'2026-11-19','render_validity_months'=>'18']);
check(!send_order(array_merge($final,['reserved_token'=>'wrong']))->ok,'Forged token accepted');
check(!send_order(array_merge($final,['render_certificate_number'=>'K-FAKE']))->ok,'Mismatched number accepted');
check(!send_order($final)->ok,'New flow accepted missing PNG');
$png=tempnam(sys_get_temp_dir(),'certificate-number-').'.png';
function chunk($type,$data){return pack('N',strlen($data)).$type.$data.pack('N',crc32($type.$data));}
file_put_contents($png,"\x89PNG\r\n\x1a\n".chunk('IHDR',pack('NNCCCCC',400,300,8,6,0,0,0)).chunk('IDAT',gzcompress(str_repeat("\0".str_repeat("\xff\xff\xff\xff",400),300))).chunk('IEND',''));
try{
    $file=['error'=>UPLOAD_ERR_OK,'tmp_name'=>$png,'name'=>'certificate.png'];
    $fail_save=true;check(!send_order($final,$file)->ok&&$db[$r['id']]['post_status']==='auto-draft','Failed storage lost reservation');
    check(!isset($options['kr_cert_finalize_'.$r['id']]),'Failed storage left lock');$fail_save=false;
    $reply=send_order($final,$file);check($reply->ok&&$reply->data['certificate_number']===$r['number'],'Final request number differs from PNG preview');
    $post=$db[$r['id']];check(count($db)===2&&$post['post_status']==='private'&&str_contains($post['post_title'],$r['number']),'Reserved draft was not finalized in place');
    check($post['meta_input']['_certificate_presentation']['options']['validity']===true,'Mandatory date can be disabled');
    check($post['meta_input']['_certificate_validity_snapshot']['months']===18&&str_contains($post['post_content'],'19.11.2026'),'Date snapshot missing');
    check(count($mails)===1&&$mails[0][4]===[realpath($png)],'Saved PNG not attached to email');
    check(send_order($final,$file)->ok&&count($mails)===1&&count($db)===2,'Retry duplicated request or email');
    $db[$r['id']]['meta_input']['_certificate_reservation']['expires']=time()-1;check(!send_order($final,$file)->ok,'Expired reservation accepted');
    echo "Certificate reservation: OK (unique numbers, proof, expiry, hidden drafts, mandatory date, matching PNG attachment, storage retry, deduplication)\n";
}finally{unlink($png);}
