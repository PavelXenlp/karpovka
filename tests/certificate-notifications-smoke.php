<?php
require __DIR__.'/certificate-order-smoke.php';
$GLOBALS['notification_options']=['admin_email'=>'fallback@example.test'];
$GLOBALS['rate']=false;unset($GLOBALS['mail']);
$result=submit($valid);
if(!$result->success||isset($GLOBALS['mail'])||$GLOBALS['request_meta']['_notification_sent']!=='disabled')throw new Exception('Blank global setting must save certificate without email or legacy fallback');
echo "Certificate notifications: OK (blank setting saves order without email)\n";
