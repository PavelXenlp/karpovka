<?php
define('ABSPATH',__DIR__);define('OBJECT','OBJECT');
$hooks=[];$current=1;$pages=[];
function current_time($format){return '2026-12-11';}
function add_action($key,$fn,...$args){$GLOBALS['hooks'][$key][]=$fn;}
function get_the_ID(){return $GLOBALS['current'];}
function get_page_template_slug($id){return [1=>'index.php',2=>'contacts.php',3=>'events.php',4=>'dining.php',5=>'gazebos.php',6=>'spa-page.php',7=>'accommodation.php'][$id]??'';}
function get_post_type($id){return $id===8?'karpovka_house':'page';}
function get_page_by_path(...$args){return null;}
function home_url($path){return 'https://example.test'.$path;}
function get_permalink($id){return 'https://example.test/consent/';}
function karpovka_privacy_url(){return '/confidentiality/';}
function esc_html($value){return htmlspecialchars($value,ENT_QUOTES);}
function esc_attr($value){return esc_html($value);}
function esc_url($value){return esc_html($value);}
function current_user_can(...$args){return true;}
function wp_slash($value){return $value;}
function wp_insert_post($post){$GLOBALS['pages'][]=$post;return 90;}
function get_post_meta(...$args){return [];}
function wp_kses_post($value){return $value;}
class WP_Error{function __construct(public $code,public $message,public $data=[]){} }
function check($value,$message){if(!$value)throw new RuntimeException($message);}
require __DIR__.'/../inc/form_consent.php';
foreach ([['contacts-callback',1,'callback'],['callback-modal',6,'callback'],['feedback',2,'inquiry'],['faq-question',6,'inquiry'],['feedback',3,'event'],['feedback',4,'event'],['feedback',5,'gazebo'],['booking-modal',1,'stay'],['booking-modal',6,'service'],['house-booking',8,'stay'],['accommodation-selection',7,'stay'],['certificate-builder',1,'certificate'],['site-review',1,'review']] as [$key,$page,$purpose])check(karpovka_form_consent_purpose($key,$page)===$purpose,'Wrong purpose '.$key.' page '.$page);
check(karpovka_validate_form_consent(['consent'=>'1','consent_purpose'=>'stay'],'stay')===true,'Valid consent rejected');
check(karpovka_form_consent_purpose('contacts-callback',5)==='gazebo','Gazebo availability form received generic callback consent');
check(karpovka_validate_form_consent(['consent'=>'0'],'stay') instanceof WP_Error,'Unchecked consent accepted');
check(karpovka_validate_form_consent(['consent'=>'1','consent_purpose'=>'callback'],'stay') instanceof WP_Error,'Wrong purpose accepted');
($hooks['admin_init'][0])();
check(count($pages)===1&&$pages[0]['meta_input']['_wp_page_template']==='confidentiality.php','Editable consent page not created');
foreach(array_keys(karpovka_consent_definitions()) as $purpose)check(str_contains($pages[0]['post_content'],'id="'.$purpose.'"'),'Missing purpose section');
check(str_contains($pages[0]['post_content'],'id="publication"'),'Missing separate publication section');
ob_start();
foreach(['contacts-callback','site-review','certificate-builder'] as $key){
 echo '<form data-test-form="'.$key.'"><div class="site-modal__field"><input name="name" required></div><div class="site-modal__field"><input name="phone" type="tel" required></div><div class="site-modal__field"><input name="email" type="email"></div><div class="site-modal__field"><input name="checkin" type="date"></div><div class="site-modal__field"><input name="checkout" type="date"></div>';
 karpovka_form_consent($key);echo '<button type="submit" disabled data-consent-submit>Отправить</button>';karpovka_form_policy_link();echo '</form>';
}
$html=ob_get_clean();
check(substr_count($html,'data-personal-consent')===3&&!str_contains($html,'checked'),'Consent must be empty by default');
check(substr_count($html,'name="publication_consent"')===1,'Optional review publication missing/duplicated');
check(!str_contains($html,'Нажимая кнопку'),'Old privacy agreement remains');
ob_start();include __DIR__.'/../includes/feedback-faq.php';$faq=ob_get_clean();
check(!str_contains($faq,'Нажимая кнопку'),'FAQ old external note remains');
check(str_contains($faq,'f-form__consent')&&str_contains($faq,'#inquiry'),'FAQ consent missing/incorrect target');
if(isset($argv[1]))file_put_contents($argv[1],$html.$faq);
echo "Consent: OK (all purpose mappings, explicit choice, editable page/anchors, empty checkboxes, optional publication, separate policy)\n";
