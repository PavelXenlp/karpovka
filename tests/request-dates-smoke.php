<?php
require __DIR__.'/site-submissions-smoke.php';
$GLOBALS['test_today']='2026-12-11';$transients=[];
$base=array_replace($valid,['form_type'=>'service','form_key'=>'service-request','consent_purpose'=>'service','request_token'=>'service-date-test-123456']);
foreach(['2026-12-10','2026-02-30','12.12.2026','2026-12-11 — 2026-12-20'] as $date)check(is_wp_error(karpovka_save_site_submission(array_replace($base,['date'=>$date]))),'Invalid/past service date accepted: '.$date);
check(!is_wp_error(karpovka_save_site_submission(array_replace($base,['date'=>'2026-12-11']))),'Today service date rejected');
$booking=array_replace($base,['form_type'=>'booking','form_key'=>'booking-modal','consent_purpose'=>'stay','date'=>'','checkin'=>'2026-12-11','checkout'=>'2026-12-12']);
foreach([['checkin'=>'2026-12-10'],['checkout'=>'2026-12-11'],['checkout'=>'2026-12-09']] as $bad)check(is_wp_error(karpovka_save_site_submission(array_replace($booking,$bad))),'Invalid booking dates accepted');
check(!is_wp_error(karpovka_save_site_submission($booking)),'Valid future booking rejected');
echo "Request dates: OK (server timezone, past rejected, today allowed, ISO calendar value, checkout strictly later)\n";
