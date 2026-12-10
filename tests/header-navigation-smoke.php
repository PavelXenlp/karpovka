<?php
define('ABSPATH',__DIR__);
$options=[];
function add_action(...$args){}
function add_filter(...$args){}
function get_option($key,$default=[]){return $GLOBALS['options'][$key]??$default;}
function wp_head(){}
function esc_url($value){return htmlspecialchars($value,ENT_QUOTES);}
function esc_html($value){return htmlspecialchars($value,ENT_QUOTES);}
function esc_attr($value){return htmlspecialchars($value,ENT_QUOTES);}
function current_user_can(...$args){return true;}
function check_admin_referer($action){if(($_POST['_wpnonce']??'')!=='valid')throw new RuntimeException('Invalid nonce');}
function wp_unslash($value){return $value;}
function update_option($key,$value){$GLOBALS['options'][$key]=$value;}
function admin_url($path){return '/wp-admin/'.$path;}
function wp_safe_redirect($url){throw new RuntimeException('redirect');}
function wp_nonce_field($action){echo '<input type="hidden" name="_wpnonce" value="valid">';}
function submit_button($text){echo '<button type="submit">'.$text.'</button>';}
function wp_json_encode($value,$flags=0){return json_encode($value,$flags);}
function home_url($path){return 'https://example.test/karpovka'.$path;}
function get_template_directory_uri(){return '/theme';}
function wp_parse_url(...$args){return parse_url(...$args);}
function karpovka_social_links_html(...$args){return '';}
function ensure($value,$message){if(!$value)throw new RuntimeException($message);}
require __DIR__.'/../inc/header_navigation.php';
ensure(count(karpovka_header_navigation_visible())===10,'Default menu changed');
$options['karpovka_header_hidden_links']=karpovka_header_navigation_sanitize(['cafe'=>'1','spa'=>'1','unknown'=>'1','offers'=>'0']);
ensure(!isset($options['karpovka_header_hidden_links']['unknown']),'Unknown key accepted');
$visible=karpovka_header_navigation_visible();
ensure(count($visible)===8&&!isset($visible['cafe'])&&!isset($visible['spa']),'Hide failed');
ob_start();(function(){include __DIR__.'/../header.php';})();$html=ob_get_clean();
ensure(!str_contains($html,'href="https://example.test/karpovka/kafe/"'),'Cafe still rendered');
ensure(substr_count($html,'href="https://example.test/karpovka/contacts/"')===2,'Desktop/mobile visible links differ');
ensure(!preg_match('/<li>\s*<\/li>/',$html),'Empty menu gap rendered');
$options['karpovka_header_hidden_links']['cafe']=0;
ensure(isset(karpovka_header_navigation_visible()['cafe']),'Show failed');
ensure(count(karpovka_header_navigation_items())===10,'Hidden source links deleted');
$_POST=['_wpnonce'=>'valid','karpovka_header_hidden_links'=>$options['karpovka_header_hidden_links'],'kp_header_toggle'=>'cafe'];
try{karpovka_header_navigation_save();}catch(RuntimeException $error){ensure($error->getMessage()==='redirect','Save failed');}
ensure(!isset(karpovka_header_navigation_visible()['cafe']),'Single click did not persist hidden link');
$_POST['karpovka_header_hidden_links']=$options['karpovka_header_hidden_links'];
try{karpovka_header_navigation_save();}catch(RuntimeException $error){ensure($error->getMessage()==='redirect','Restore failed');}
ensure(isset(karpovka_header_navigation_visible()['cafe']),'Single click did not restore link');
ob_start();karpovka_header_navigation_page();$admin=ob_get_clean();
ensure(str_contains($admin,'name="kp_header_key" value="cafe"')&&str_contains($admin,'name="kp_header_hidden"'),'No explicit native command');
$_POST=['_wpnonce'=>'valid','kp_header_key'=>'cafe','kp_header_hidden'=>'1'];
try{karpovka_header_navigation_save();}catch(RuntimeException $error){ensure($error->getMessage()==='redirect','Explicit hide failed');}
ensure(!isset(karpovka_header_navigation_visible()['cafe']),'Explicit hide not persisted');
ensure(!isset(karpovka_header_navigation_visible()['spa']),'Changing cafe reset another link');
$_POST['kp_header_hidden']='0';
try{karpovka_header_navigation_save();}catch(RuntimeException $error){ensure($error->getMessage()==='redirect','Explicit restore failed');}
ensure(isset(karpovka_header_navigation_visible()['cafe']),'Explicit restore not persisted');
ob_start();karpovka_header_navigation_footer();$footer=ob_get_clean();
ensure(str_contains($footer,'fetch(url')&&!str_contains($footer,'src='),'Menu still depends on external script');
$_POST['_wpnonce']='invalid';$before=$options;
try{karpovka_header_navigation_save();}catch(RuntimeException $error){ensure($error->getMessage()==='Invalid nonce','Nonce not checked');}
ensure($options===$before,'Invalid nonce modified settings');
echo "Header navigation: OK (defaults, hide, restore, desktop/mobile, no placeholders, whitelist)\n";
