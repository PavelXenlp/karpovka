<?php
require __DIR__.'/site-submissions-smoke.php';
function sanitize_email($value){return filter_var($value,FILTER_SANITIZE_EMAIL);}
function add_settings_error(...$args){$GLOBALS['settings_errors'][]=$args;}
function register_setting($group,$name,$args){$GLOBALS['notification_settings'][$name]=$args;}
foreach($hooks['admin_init'] as $callback)$callback();
check(isset($notification_settings['karpovka_requests_email'],$notification_settings['karpovka_reviews_email'],$notification_settings['karpovka_smtp']),'Email and SMTP settings required');
$options=['admin_email'=>'fallback@example.test'];$mail_calls=[];$transients=[];
check(karpovka_sanitize_notification_email('  ','karpovka_requests_email')==='','Blank cannot disable email');
check(karpovka_sanitize_notification_email(' admin@example.test ','karpovka_requests_email')==='admin@example.test','Valid email rejected');
$options['karpovka_requests_email']='requests@example.test';
check(karpovka_sanitize_notification_email("bad\r\nBcc: victim@example.test",'karpovka_requests_email')==='requests@example.test'&&!empty($settings_errors),'Invalid email replaced previous setting');
unset($options['karpovka_requests_email']);
$payload=array_replace($valid,['form_type'=>'question','request_token'=>'notification-test-empty']);
$result=karpovka_save_site_submission($payload);
check(!is_wp_error($result)&&!$mail_calls,'Blank email sent mail or prevented save');
$options['karpovka_requests_email']='requests@example.test';
$payload['request_token']='notification-test-request';
$result=karpovka_save_site_submission($payload);
check(!is_wp_error($result)&&count($mail_calls)===1&&$mail_calls[0][0]==='requests@example.test'&&str_contains($mail_calls[0][2],'Анна'),'Request email missing data or recipient');
karpovka_save_site_submission($payload);
check(count($mail_calls)===1,'Retry duplicated notification');
$review=array_replace($valid,['request_token'=>'notification-test-review-empty']);
check(!is_wp_error(karpovka_save_site_submission($review))&&count($mail_calls)===1,'Review used request address');
$options['karpovka_reviews_email']='reviews@example.test';$review['request_token']='notification-test-review-mail';
check(!is_wp_error(karpovka_save_site_submission($review))&&count($mail_calls)===2&&$mail_calls[1][0]==='reviews@example.test','Review notification wrong');
foreach([false,true] as $throw){$mail_result=false;$mail_throws=$throw;$payload['request_token']='notification-test-failure-'.(int)$throw;$result=karpovka_save_site_submission($payload);check(!is_wp_error($result)&&$notification_meta[$result['id']]['_notification_sent']==='0','Mail failure lost request');}
$options['karpovka_requests_email']='invalid';$payload['request_token']='notification-test-invalid';$count=count($mail_calls);
check(!is_wp_error(karpovka_save_site_submission($payload))&&count($mail_calls)===$count,'Invalid address fell back to admin email');
echo "Notifications: OK (settings, blank, recipients, deduplication, email failures retain records)\n";
check($mail_sender_names[0]==='Заявка с сайта'&&$mail_sender_names[1]==='Заявка_отзыв','Sender names incorrect');
check(count($filters['wp_mail_from_name'])===1,'Per-request sender filter leaked to other emails');
$options['karpovka_requests_email']='requests@example.test';$mail_throws=false;
karpovka_notify_saved_submission(999,'certificate','Заявка на сертификат K-00000999','Certificate data',['/test/exact-certificate.png']);
check(end($mail_sender_names)==='Заявка_сертификат'&&end($mail_calls)[4]===['/test/exact-certificate.png'],'Certificate sender or attachment lost');
check(!str_contains($mail_calls[0][1],'Карповка'),'Brand remains in subject');
