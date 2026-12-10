<?php
require __DIR__.'/submission-notifications-smoke.php';
require dirname(__DIR__,4).'/wp-includes/PHPMailer/Exception.php';
require dirname(__DIR__,4).'/wp-includes/PHPMailer/PHPMailer.php';
function esc_attr($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function esc_html($value){return esc_attr($value);}
function checked($value,$match,$echo=false){return $value==$match?'checked="checked"':'';}
function selected($value,$match,$echo=false){return $value===$match?'selected="selected"':'';}
function current_user_can($cap){return $GLOBALS['smtp_test_access']??true;}
function get_current_user_id(){return 7;}
function check_admin_referer($action){if(!($GLOBALS['smtp_test_nonce']??true))throw new RuntimeException('nonce');}
function wp_die($message){throw new RuntimeException($message);}
function delete_transient($key){unset($GLOBALS['transients'][$key]);}
function admin_url($path){return 'https://example.test/wp-admin/'.$path;}
class SmtpTestRedirect extends Exception{}
function wp_safe_redirect($url){throw new SmtpTestRedirect($url);}
$plain='app-password-for-test';
$raw=['enabled'=>'1','host'=>'smtp.yandex.ru','port'=>'465','encryption'=>'ssl','auth'=>'1',
    'username'=>'sender@yandex.ru','password'=>$plain,'from_email'=>'sender@yandex.ru','from_name'=>'Сайт'];
$config=karpovka_sanitize_smtp_settings($raw);
check($config['enabled']===1&&$config['password']!==$plain&&karpovka_smtp_password_decrypt($config['password'])===$plain,'SMTP password not safely saved');
check(karpovka_smtp_password_decrypt('v1:broken')==='','Malformed password accepted');
$options['karpovka_smtp']=$config;
check(karpovka_sanitize_smtp_settings(array_replace($raw,['password'=>'']))===$config,'Blank password erased saved secret');
check(karpovka_sanitize_smtp_settings($config)===$config,'Repeated sanitize re-encrypted password');
foreach([['host'=>'smtp.yandex.ru;other'],['host'=>'https://smtp.yandex.ru'],['port'=>'0'],['port'=>'65536'],['port'=>'abc'],['encryption'=>'fake'],['username'=>"user\r\nBcc: injected"],['from_email'=>'bad'],['password'=>[]],['auth'=>[]]] as $bad){
    check(karpovka_sanitize_smtp_settings(array_replace($raw,$bad))===$config,'Invalid SMTP configuration accepted');
}
$cleared=karpovka_sanitize_smtp_settings(array_replace($raw,['enabled'=>'','password'=>'','clear_password'=>'1']));
check($cleared['enabled']===0&&$cleared['password']==='','Explicit password clearing failed');
$mailer=new \PHPMailer\PHPMailer\PHPMailer(true);$mailer->FromName='Заявка_сертификат';
foreach($hooks['phpmailer_init'] as $callback)$callback($mailer);
check($mailer->Mailer==='smtp'&&$mailer->Host==='smtp.yandex.ru'&&$mailer->Port===465&&$mailer->SMTPSecure==='ssl'&&$mailer->SMTPAuth&&$mailer->Password===$plain,'PHPMailer SMTP settings incorrect');
check($mailer->From==='sender@yandex.ru'&&$mailer->FromName==='Заявка_сертификат'&&$mailer->Sender==='sender@yandex.ru','SMTP replaced request sender name or address');
check($mailer->SMTPDebug===0,'SMTP debug might expose credentials');
ob_start();karpovka_smtp_settings_fields();$html=ob_get_clean();
check(!str_contains($html,$plain)&&!str_contains($html,$config['password'])&&str_contains($html,'type="password"'),'Password leaked into admin HTML');
foreach(['tls',''] as $encryption){$options['karpovka_smtp']=array_replace($config,['encryption'=>$encryption,'port'=>587]);foreach($hooks['phpmailer_init'] as $callback)$callback($mailer);check($mailer->SMTPSecure===$encryption&&$mailer->SMTPAutoTLS===($encryption==='tls'),'Encryption selection ignored');}
$options['karpovka_smtp']=array_replace($config,['enabled'=>0]);$mailer->isMail();foreach($hooks['phpmailer_init'] as $callback)$callback($mailer);check($mailer->Mailer==='mail','Disabled SMTP changed mail transport');
$options['karpovka_smtp']=array_replace($config,['password'=>'broken']);
try{foreach($hooks['phpmailer_init'] as $callback)$callback($mailer);throw new RuntimeException('Broken credentials used');}catch(\PHPMailer\PHPMailer\Exception $error){}
$test=$hooks['admin_post_karpovka_smtp_test'][0];
$smtp_test_access=false;
try{$test();throw new Exception('Unauthorized SMTP test allowed');}catch(RuntimeException $error){check($error->getMessage()==='Недостаточно прав.','Permission guard failed');}
$smtp_test_access=true;$smtp_test_nonce=false;
try{$test();throw new Exception('SMTP test without nonce allowed');}catch(RuntimeException $error){check($error->getMessage()==='nonce','Nonce guard failed');}
$smtp_test_nonce=true;$mail_result=true;$mail_throws=false;
$options['karpovka_smtp']=$config;$_POST=['test_email'=>'owner@example.test'];$count=count($mail_calls);
try{$test();}catch(SmtpTestRedirect $redirect){}
check(count($mail_calls)===$count+1&&$transients['karpovka_smtp_test_7']['ok']===true,'Test email handler did not send or show result');
try{$test();}catch(SmtpTestRedirect $redirect){}
check(count($mail_calls)===$count+1&&$transients['karpovka_smtp_test_7']['ok']===false,'SMTP test rate limit failed');
unset($transients['karpovka_smtp_test_limit_7']);$mail_throws=true;
try{$test();}catch(SmtpTestRedirect $redirect){}
check($transients['karpovka_smtp_test_7']['ok']===false&&!str_contains($transients['karpovka_smtp_test_7']['message'],$plain),'Test error exposed password or claimed success');
echo "SMTP settings: OK (encryption, validation, password retention, no HTML disclosure, real PHPMailer configuration, sender names, disabled transport)\n";
