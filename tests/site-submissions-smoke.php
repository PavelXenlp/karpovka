<?php
define('ABSPATH',__DIR__); define('DAY_IN_SECONDS',86400); define('MINUTE_IN_SECONDS',60);
$hooks=[];$transients=[];$options=[];$saved=[];$registered=[];
function add_action($name,$fn,...$args){$GLOBALS['hooks'][$name][]=$fn;}
function add_filter($key,$callback,...$args){$GLOBALS['filters'][$key][]=$callback;}
function remove_filter($key,$callback,...$args){foreach($GLOBALS['filters'][$key]??[] as $i=>$fn)if($fn===$callback)unset($GLOBALS['filters'][$key][$i]);}
function register_post_type($name,$args){$GLOBALS['registered'][$name]=$args;}
class WP_Error {function __construct(public $code,public $message,public $data=[]){} function get_error_message(){return $this->message;} function get_error_code(){return $this->code;} function get_error_data(){return $this->data;}}
function is_wp_error($v){return $v instanceof WP_Error;}
function sanitize_text_field($v){return trim(strip_tags($v));}
function sanitize_textarea_field($v){return trim(strip_tags($v));}
function absint($v){return abs((int)$v);}
function is_email($v){return filter_var($v,FILTER_VALIDATE_EMAIL);}
if (!function_exists('update_post_meta')) {function update_post_meta($id,$key,$value){$GLOBALS['notification_meta'][$id][$key]=$value;}}
function wp_mail(...$args){$GLOBALS['mail_calls'][]=$args;$name='WordPress';foreach($GLOBALS['filters']['wp_mail_from_name']??[] as $fn)$name=$fn($name);$GLOBALS['mail_sender_names'][]=$name;if(!empty($GLOBALS['mail_throws']))throw new RuntimeException('Mail unavailable');return $GLOBALS['mail_result']??true;}
function get_post_status($id){return is_object($id)?$id->post_status:($id===22?'publish':'private');}
function get_permalink($id){return 'https://example.test/spa/';}
function home_url($path){return 'https://example.test'.$path;}
function wp_salt(){return 'test-salt';}
function wp_json_encode($v){return json_encode($v);}
function wp_slash($v){return $v;}
function wp_unslash($v){return $v;}
function get_transient($key){return $GLOBALS['transients'][$key]??false;}
function set_transient($key,$value,$ttl){$GLOBALS['transients'][$key]=$value;}
function get_option($key){return $GLOBALS['options'][$key]??false;}
function add_option($key,$value,...$args){if(isset($GLOBALS['options'][$key]))return false;$GLOBALS['options'][$key]=$value;return true;}
function delete_option($key){unset($GLOBALS['options'][$key]);}
function wp_insert_post($post,$error){if(!empty($GLOBALS['fail']))return new WP_Error('db','DB error');$GLOBALS['saved'][]=$post;return count($GLOBALS['saved']);}
function check_ajax_referer(...$args){return $GLOBALS['valid_nonce']??true;}
class Response extends Exception {function __construct(public $ok,public $data,public $status=200){}}
function wp_send_json_error($data,$status=200){throw new Response(false,$data,$status);}
function wp_send_json_success($data){throw new Response(true,$data);}
function check($value,$message){if(!$value)throw new RuntimeException($message);}
require __DIR__.'/consent-test-stubs.php';
require __DIR__.'/../inc/site_submissions.php';
foreach($hooks['init'] as $fn)$fn();
foreach($registered as $name=>$args)check(strlen($name)<=20&&!$args['public']&&!$args['show_in_rest']&&$args['show_in_menu']===true&&$args['capabilities']['read_private_posts']==='read'&&$args['capabilities']['delete_posts']==='manage_options','Submission permissions incorrect');
$valid=['form_type'=>'review','name'=>'Анна','phone'=>'+7 (999) 123 45 67','text'=>'Спасибо за прекрасный отдых!','rating'=>'3','page_id'=>22,'request_token'=>'test-token-123456789','consent'=>'1'];
foreach(['','0',null,[]] as $unchecked)check(is_wp_error(karpovka_save_site_submission(array_replace($valid,['consent'=>$unchecked]))),'Missing consent accepted');
check(!$saved,'Request saved without consent');
foreach([['rating'=>'0'],['rating'=>'6'],['rating'=>'1.5'],['rating'=>[]],['rating'=>''],['phone'=>'123'],['text'=>'мало'],['email'=>'broken'],['checkin'=>'2026-02-30'],['checkin'=>'2026-11-20','checkout'=>'2026-11-19'],['request_token'=>'bad'],['text'=>str_repeat('я',5001)],['form_type'=>'unknown']] as $bad){
    check(is_wp_error(karpovka_save_site_submission(array_replace($valid,$bad))),'Invalid payload accepted');
}
check(!$saved,'Invalid data persisted');
for($rating=1;$rating<=5;$rating++){
    $result=karpovka_save_site_submission(array_replace($valid,['rating'=>(string)$rating]));
    check(!is_wp_error($result),'Valid star rating rejected');
    $post=end($saved);
    check($post['post_type']==='karpovka_site_review'&&$post['post_status']==='pending'&&$post['meta_input']['_site_fields']['rating']===(string)$rating,'Wrong review/rating/status');
    check($post['meta_input']['_site_source']==='https://example.test/spa/','Page not recorded');
    check($post['meta_input']['_site_consent']['purpose']==='review'&&$post['meta_input']['_site_consent']['publication_consent']==='0','Consent snapshot or separate publication choice lost');
}
check(count($saved)===5,'Ratings not saved independently');
$repeat=karpovka_save_site_submission(array_replace($valid,['rating'=>'5']));
check(count($saved)===5&&$repeat['id']===5,'Retry duplicated a review');
foreach(['callback','booking','contact','question'] as $type){
    $result=karpovka_save_site_submission(array_replace($valid,['form_type'=>$type,'rating'=>'','name'=>'Анна','message'=>'<script>bad</script> Оставьте "кавычки"','guests'=>'2 взрослых','house'=>'Эко-дом','checkin'=>'2026-11-20','checkout'=>'2026-11-22']));
    check(!is_wp_error($result),'Valid request rejected');$post=end($saved);
    check($post['post_type']==='karpovka_request'&&$post['post_status']==='private','Request is public/wrong journal');
    check($post['meta_input']['_site_fields']['house']==='Эко-дом'&&!str_contains($post['post_content'],'<script>')&&str_contains($post['post_content'],'"кавычки"'),'Fields lost or HTML retained');
}
$fail=true;$failure=karpovka_save_site_submission(array_replace($valid,['request_token'=>'new-token-123456789']));
check(is_wp_error($failure)&&$failure->code==='storage'&&!$options,'Failure claimed success or left a lock');
$fail=false;$retry=karpovka_save_site_submission(array_replace($valid,['request_token'=>'new-token-123456789']));
check(!is_wp_error($retry),'Storage retry failed');
check(is_wp_error(karpovka_save_site_submission(array_replace($valid,['request_token'=>'more-token-123456789']))),'Rate limit not enforced');
$valid_nonce=false;$_POST=$valid;
try{karpovka_submit_site_form();throw new Exception('No nonce rejection');}catch(Response $r){check(!$r->ok&&$r->status===403,'Bad nonce accepted');}
$transients=[];
foreach ([['rooms'=>[['adults'=>0,'children'=>0]]],['rooms'=>[['adults'=>2,'children'=>7]]],['rooms'=>'bad'],['checkin'=>'2026-11-20','checkout'=>'']] as $bad) check(is_wp_error(karpovka_save_site_submission(array_replace($valid,['form_type'=>'booking'],$bad))),'Invalid room/date accepted');
$booking=karpovka_save_site_submission(array_replace($valid,['form_type'=>'booking','checkin'=>'2026-11-20','checkout'=>'2026-11-23','date'=>'old text','rooms'=>[['adults'=>2,'children'=>1],['adults'=>1,'children'=>0]]]));
check(!is_wp_error($booking),'Room booking not saved');$post=end($saved);$fields=$post['meta_input']['_site_fields'];
check($fields['date']==='20.11.26-23.11.26'&&$fields['rooms_count']==='2'&&str_contains($fields['room_details'],'Номер 2: взрослых — 1'),'Range/room details lost');
$transients=[];
$service=array_replace($valid,['form_type'=>'service','form_key'=>'service-request','consent_purpose'=>'service','date'=>'2026-12-20','message'=>'СПА — Соляная комната']);
check(is_wp_error(karpovka_save_site_submission(array_replace($service,['consent'=>'0']))),'Service accepted without consent');
check(!is_wp_error(karpovka_save_site_submission($service)),'Service request rejected');
$post=end($saved);check($post['post_type']==='karpovka_request'&&$post['post_status']==='private'&&$post['meta_input']['_site_form_type']==='Заявка на услуги','Wrong service storage');
check($post['meta_input']['_site_fields']['message']==='СПА — Соляная комната'&&$post['meta_input']['_site_consent']['purpose']==='service','Service context/consent lost');
echo "Site submissions: OK (ratings 1–5, private journals, validation, all form types, source, duplicate prevention, storage retry, spam limits, nonce)\n";
