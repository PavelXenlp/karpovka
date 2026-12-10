<?php
define('ABSPATH', __DIR__);
function add_action(...$args) {}
function get_the_ID() { return 7; }
function get_post_meta($id, $key, $single = true) {
    return $key === 'acc_booking' ? [
        'title'=>'Сохранённый заголовок', 'lead'=>'Сохранённое описание',
        'phones'=>[['number'=>'+79850200203','display'=>'+7 (985) 020-02-03']],
        'email'=>'custom@example.com', 'bg_image'=>'/uploads/custom.jpg',
        'fields'=>[['key'=>'name','label'=>'Моя подпись','placeholder'=>'Моя подсказка']],
        'format_opts'=>[['value'=>'eco','text'=>'Эко-дом']],
    ] : '';
}
function esc_html($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function esc_attr($v) { return esc_html($v); }
function esc_url($v) { return esc_html($v); }
function wp_kses_post($v) { return $v; }
function check($ok, $message) { if (!$ok) throw new RuntimeException($message); }
ob_start(); include __DIR__.'/../includes/acc-booking.php'; $html=ob_get_clean();
preg_match_all('/\bname="([^"]+)"/', $html, $matches);
check($matches[1] === ['name','phone','checkin','checkout','guests','format','comment'], 'Original form fields changed');
foreach (['Сохранённый заголовок','Сохранённое описание','Моя подпись','Моя подсказка','/uploads/custom.jpg','mailto:custom@example.com','c-form-layout__contacts','data-form-key="accommodation-selection"'] as $text) {
    check(str_contains($html, $text), 'Missing saved content or form contract: '.$text);
}
require __DIR__.'/../inc/admin_page_builder.php';
$registry=karpovka_page_builder_registries()['accommodation.php'];
$old=['hero','objects','compare','loyalty','extras','reviews','articles','faq','acc_booking'];
$layout=karpovka_complete_page_layout($old,$registry);
check($layout === ['hero','objects','compare','extras','reviews','articles','faq','loyalty','acc_booking'], 'Existing page must move promotions directly before its form');
check(karpovka_complete_page_layout([], $registry) === $layout, 'Default page order differs');
echo "Accommodation: OK (saved content, original fields, background, contacts, submission key, old and new section order)\n";
