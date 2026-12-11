<?php
require __DIR__.'/site-submissions-smoke.php';
$options['karpovka_requests_email']='manager@example.test';$options['karpovka_reviews_email']='reviews@example.test';$mail_result=true;$mail_throws=false;$mail_calls=[];
$cases=[
 ['callback-modal','callback','index.php','callback'],
 ['contacts-callback','callback','contacts.php','callback'],
 ['booking-modal','booking','accommodation.php','stay'],
 ['accommodation-selection','booking','accommodation.php','stay'],
 ['house-booking','booking','house.php','stay'],
 ['service-request','service','spa-page.php','service'],
 ['service-request','service','bath-page.php','service'],
 ['service-request','service','recreation.php','service'],
 ['service-request','service','dining.php','service'],
 ['feedback','contact','dining.php','event'],
 ['feedback','contact','events.php','event'],
 ['feedback','contact','contacts.php','inquiry'],
 ['faq-question','question','faq-page.php','inquiry'],
 ['site-review','review','reviews.php','review'],
];
foreach($cases as $i=>[$form,$type,$template,$purpose]){
 $test_template=$template;$transients=[];
 $raw=['form_key'=>$form,'form_type'=>$type,'name'=>'Проверка формы','phone'=>'+7 (999) 123 45 67','email'=>'guest@example.test','message'=>'Контрольная заявка '.$i,'comment'=>'Пожелание гостя','consent'=>'1','consent_purpose'=>$purpose,'page_id'=>22,'request_token'=>'notification-audit-token-'.$i];
 if($type==='booking'){$raw['checkin']='2026-12-20';$raw['checkout']='2026-12-23';$raw['guests']='2';$raw['format']='eco';}
 if($type==='service')$raw['date']='2026-12-20';
 if($type==='review'){$raw['text']='Спасибо за прекрасный отдых в Карповке!';$raw['rating']='5';}
 $before=count($saved);$mail_before=count($mail_calls);$result=karpovka_save_site_submission($raw);
 check(!is_wp_error($result),'Rejected '.$form.' / '.$template);check(count($saved)===$before+1,'Not saved '.$form);
 $post=end($saved);check($post['post_type']===($type==='review'?'karpovka_site_review':'karpovka_request'),'Wrong admin journal '.$form);check($post['meta_input']['_site_fields']['form_key']===$form,'Source lost '.$form);check($post['meta_input']['_site_consent']['purpose']===$purpose,'Consent lost '.$form);
 check(count($mail_calls)===$mail_before+1,'No notification '.$form.' / '.$template);$mail=end($mail_calls);check($mail[0]===($type==='review'?'reviews@example.test':'manager@example.test'),'Wrong configured recipient '.$form);check(str_contains($mail[2],'Проверка формы')&&str_contains($mail[2],'+79991234567'),'Incomplete email '.$form);check($notification_meta[$result['id']]['_notification_sent']==='1','Email status not saved '.$form);
}
echo 'All request notifications: OK ('.count($cases).' form/page combinations, private requests, separate review journal/recipient, configured email routing, fields and consent)' . "\n";
