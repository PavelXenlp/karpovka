<?php
require __DIR__.'/site-submissions-smoke.php';
$transients=[];$mail_calls=[];$notification_meta=[];
$options['karpovka_requests_email']='manager@example.test';
$request=array_replace($valid,['form_type'=>'service','form_key'=>'service-request','consent_purpose'=>'service','date'=>'2026-12-20','message'=>'СПА — Соляная комната','email'=>'guest@example.test','request_token'=>'service-modal-test-123456']);
$result=karpovka_save_site_submission($request);
check(!is_wp_error($result),'Service request failed');
check(count($mail_calls)===1&&$mail_calls[0][0]==='manager@example.test','Service notification did not use configured recipient');
check(str_contains($mail_calls[0][2],'СПА — Соляная комната')&&str_contains($mail_calls[0][2],'2026-12-20')&&str_contains($mail_calls[0][2],'guest@example.test'),'Service email lost fields');
check($notification_meta[$result['id']]['_notification_sent']==='1','Mail status not recorded');
$bottom=karpovka_save_site_submission(array_replace($request,['message'=>'','request_token'=>'service-bottom-test-123456']));
check(!is_wp_error($bottom)&&count($mail_calls)===2,'Bottom service form not saved/notified');
$options['karpovka_requests_email']='';$before=count($mail_calls);
$disabled=karpovka_save_site_submission(array_replace($request,['request_token'=>'service-no-mail-test-123456']));
check(!is_wp_error($disabled)&&count($mail_calls)===$before&&$notification_meta[$disabled['id']]['_notification_sent']==='disabled','Empty recipient should keep admin record without email');
$options['karpovka_requests_email']='manager@example.test';$mail_result=false;
$failed=karpovka_save_site_submission(array_replace($request,['request_token'=>'service-mail-fail-test-123456']));
check(!is_wp_error($failed)&&$notification_meta[$failed['id']]['_notification_sent']==='0','Mail failure discarded saved service request');
echo "Service notifications: OK (modal and bottom, configured recipient, complete fields, saved admin record, empty recipient and mail failure)\n";
