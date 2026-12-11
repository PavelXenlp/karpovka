<?php
require __DIR__.'/form-consent-smoke.php';
function wp_json_encode($v){return json_encode($v,JSON_UNESCAPED_UNICODE);}
$current=6;
require __DIR__.'/../inc/service_requests.php';
require __DIR__.'/../inc/mail_links.php';
ob_start();
foreach ($hooks['wp_head'] ?? [] as $head) $head();
echo '<section class="c-hero"><button class="js-open-modal-booking" id="ask">Задать вопрос</button></section><div class="spa-prog-modal" hidden><h3>Программа «Красивое тело»</h3><div class="spa-prog-modal__foot"><a href="#cta" data-spa-modal-book>Забронировать</a></div></div><div class="act-modal" hidden><h3>Сапборд</h3><div class="act-modal__foot"><a href="#cta">Забронировать</a></div></div>';
echo '<div id="site-modal-booking" class="site-modal" hidden><h3 class="site-modal__title"></h3><p class="site-modal__subtitle"></p><div id="booking-form-wrap">';
$booking_form_settings=[];include __DIR__.'/../includes/booking-form.php';
echo '</div><div id="booking-success"></div></div>';
include __DIR__.'/../includes/service-request.php';
echo '<a id="mail" href="mailto:karpovka59ru@yandex.ru?subject=Вопрос&amp;body=Здравствуйте">Почта</a><a id="tel" href="tel:+79850200203">Позвонить</a>';
foreach ($hooks['wp_footer'] as $foot) $foot();
file_put_contents(__DIR__.'/../../../../tmp/service-mail-fixture.html',ob_get_clean());
echo "Service/mail fixture: OK\n";
