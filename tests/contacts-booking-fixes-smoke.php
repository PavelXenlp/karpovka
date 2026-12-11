<?php
define('ABSPATH', __DIR__);
$meta = [];
$claimed = [];
function add_action(...$args) {}
function get_the_ID()
{
    return 1;
}
function get_post_meta($id, $key, $single = true)
{
    return $GLOBALS['meta'][$id][$key] ?? '';
}
function update_post_meta($id, $key, $value)
{
    $GLOBALS['meta'][$id][$key] = $value;
}
function karpovka_visibility_raw_meta($id, $key)
{
    return get_post_meta($id, $key);
}
function esc_html($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES);
}
function esc_attr($value)
{
    return esc_html($value);
}
function esc_url($value)
{
    return esc_html($value);
}
function wp_kses_post($value)
{
    return $value;
}
function karpovka_privacy_url()
{
    return '/confidentiality/';
}
function karpovka_social_links_html(...$args)
{
    return '';
}
function karpovka_hero_social_links(...$args)
{
    return [];
}
function karpovka_claim_modal($key)
{
    if (!empty($GLOBALS['claimed'][$key])) return false;
    $GLOBALS['claimed'][$key] = true;
    return true;
}
function ensure($value, $message)
{
    if (!$value) throw new RuntimeException($message);
}
require __DIR__ . '/consent-test-stubs.php';
require __DIR__ . '/../inc/form_consent.php';
require __DIR__ . '/../inc/contacts_corrections.php';
$meta[1] = [
    'hero_main' => ['m_title' => 'Забронировать проживание', 'm_subtitle' => 'Оставьте контакты', 'm_name_l' => 'Ваше имя *', 'buttons' => [['text' => 'Забронировать проживание', 'link' => '#booking']]],
    'contacts_section' => ['email' => 'karpovka59ru@yandex.ru'],
    'requisites_section' => ['title' => 'Реквизиты', 'groups' => [
        ['group_title' => 'Организация', 'rows' => [['key' => 'Email', 'value' => '<a href="mailto:karpovka59ru@yandex.ru">karpovka59ru@yandex.ru</a>'], ['key' => 'Скрытая строка', 'value' => 'Сохранить', '_kp_hidden' => 1]]],
        ['group_title' => 'Режим работы', 'rows' => [['key' => 'Администратор', 'value' => 'Кругосуточно'], ['key' => 'Кафе', 'value' => 'ПН–ЧТ 08:00 – 20:30'], ['key' => '', 'value' => 'ПТ–СБ 08:00 – 21:30', 'is_sub' => 1]]]
    ]]
];
karpovka_contacts_corrections_20261210(1);
ensure($meta[1]['contacts_section']['email'] === 'karpovka59ru@yandex.ru', 'Contacts email not corrected');
$req = $meta[1]['requisites_section'];
ensure($req['legal_name'] === 'ООО «Пермское гостеприимство»' && $req['inn'] === '' && $req['ogrn'] === '', 'Legal defaults wrong or invented');
ensure($req['groups'][0]['rows'][1]['_kp_hidden'] === 1, 'Hidden content lost');
ensure($req['groups'][1]['rows'][0]['value'] === 'Круглосуточно', 'Administrator typo not fixed');
$meta[1]['contacts_section']['email'] = 'changed@example.test';
karpovka_contacts_corrections_20261210(1);
ensure($meta[1]['contacts_section']['email'] === 'changed@example.test', 'Later manual changes overwritten');
ob_start();
(function () {
    include __DIR__ . '/../includes/hero.php';
    include __DIR__ . '/../includes/site-modals.php';
})();
$html = ob_get_clean();
ensure(substr_count($html, 'id="site-modal-booking"') === 1 && substr_count($html, 'id="site-booking-form"') === 1, 'Duplicate or missing booking form');
foreach (['name', 'phone', 'email', 'checkin', 'checkout', 'guests', 'rooms_count', 'house', 'message'] as $name) ensure(str_contains($html, 'name="' . $name . '"'), 'Missing booking field ' . $name);
ensure(str_contains($html, 'data-form-key="booking-modal"'), 'Form not connected to submission handler');
ensure(str_contains($html, 'Ваше имя *'), 'Hero editor labels ignored');
$claimed = [];
ob_start();
(function () {
    include __DIR__ . '/../includes/site-modals.php';
})();
$fallback = ob_get_clean();
ensure(substr_count($fallback, 'id="site-booking-form"') === 1, 'Fallback form missing');
ob_start();
(function () {
    include __DIR__ . '/../includes/requisites.php';
})();
$req_html = ob_get_clean();
ensure(str_contains($req_html, 'Пермское гостеприимство') && !str_contains($req_html, 'karpovka59@yandex.ru'), 'Requisites incorrect');
ensure(!str_contains($req_html, '>ИНН<') && !str_contains($req_html, '>ОГРН<'), 'Blank registry numbers shown');
if (isset($argv[1])) file_put_contents($argv[1], json_encode(['html' => $html, 'requisites' => $req_html], JSON_UNESCAPED_UNICODE));
echo "Contacts and booking: OK (single shared form, all fields, editable labels, corrected email/legal name/hours, no invented numbers, hidden data and later edits preserved)\n";
