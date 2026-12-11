<?php
define('ABSPATH', __DIR__);
define('OBJECT', 'OBJECT');
$meta = [];
$posts = [];
$options = ['smtp' => ['from' => 'karpovka59@yandex.ru']];
$canonical = null;
function add_action(...$args) {}
function add_filter(...$args) {}
function maybe_unserialize($value)
{
    if (!is_string($value)) return $value;
    $decoded = @unserialize($value);
    return $decoded !== false || $value === 'b:0;' ? $decoded : $value;
}
function get_post_type($id)
{
    return $GLOBALS['posts'][$id]['post_type'] ?? '';
}
function get_post_meta($id, $key = '', $single = false)
{
    $data = $GLOBALS['meta'][$id] ?? [];
    if ($key === '') return $data;
    $values = $data[$key] ?? [];
    return $single ? maybe_unserialize($values[0] ?? '') : array_map('maybe_unserialize', $values);
}
function update_post_meta($id, $key, $value, $previous = null)
{
    if ($previous === null) {
        $GLOBALS['meta'][$id][$key] = [serialize($value)];
        return;
    }
    foreach ($GLOBALS['meta'][$id][$key] ?? [] as $index => $stored) if (maybe_unserialize($stored) === $previous) $GLOBALS['meta'][$id][$key][$index] = serialize($value);
}
function get_post_field($key, $id, $context = '')
{
    return $GLOBALS['posts'][$id][$key] ?? '';
}
function wp_update_post($data)
{
    foreach ($data as $key => $value) if ($key !== 'ID') $GLOBALS['posts'][$data['ID']][$key] = $value;
    return $data['ID'];
}
function wp_slash($value)
{
    return $value;
}
function get_page_by_path($path, ...$args)
{
    return $path === 'confidentiality' ? $GLOBALS['canonical'] : null;
}
function get_posts($args)
{
    return [30, 20];
}
function get_permalink($id)
{
    return $GLOBALS['posts'][$id]['url'];
}
function home_url($path)
{
    return 'https://example.test' . $path;
}
function check($value, $message)
{
    if (!$value) throw new RuntimeException($message);
}
require __DIR__ . '/../inc/contacts_corrections.php';
require __DIR__ . '/../inc/site_content_fixes.php';
$posts = [
    1 => ['post_type' => 'page', 'post_content' => '<a href="mailto:karpovka59@yandex.ru">karpovka59@yandex.ru</a>', 'post_excerpt' => 'Почта karpovka59@yandex.ru'],
    2 => ['post_type' => 'karpovka_house'],
    3 => ['post_type' => 'karpovka_request'],
    20 => ['post_type' => 'page', 'post_name' => 'privacy-custom', 'url' => 'https://example.test/privacy-custom/'],
    30 => ['post_type' => 'page', 'post_name' => 'soglasie-na-obrabotku-personalnyh-dannyh', 'url' => 'https://example.test/consent/']
];
$meta = [
    1 => [
        'kp_faq_help' => [serialize(['email_value' => 'karpovka59@yandex.ru', 'email_url' => 'mailto:karpovka59@yandex.ru', 'rows' => [['text' => 'Скрытая', '_kp_hidden' => 1]]])],
        'public_emails' => [serialize('karpovka59@yandex.ru'), serialize('other@example.test')],
        '_snapshot' => [serialize('karpovka59@yandex.ru')],
        'spa_reviews_items' => [serialize([['text' => 'karpovka59@yandex.ru']])]
    ],
    2 => ['house_info' => [serialize(['email' => 'karpovka59@yandex.ru'])]],
    3 => ['_site_fields' => [serialize(['email' => 'karpovka59@yandex.ru'])]]
];
karpovka_correct_public_email(1);
karpovka_correct_public_email(2);
karpovka_correct_public_email(3);
$faq = get_post_meta(1, 'kp_faq_help', true);
check($faq['email_value'] === 'karpovka59ru@yandex.ru' && $faq['email_url'] === 'mailto:karpovka59ru@yandex.ru', 'FAQ saved email/link not corrected');
check($faq['rows'][0]['_kp_hidden'] === 1, 'Hidden data lost');
check(get_post_meta(1, 'public_emails') === ['karpovka59ru@yandex.ru', 'other@example.test'], 'Repeated meta values lost');
check(!str_contains($posts[1]['post_content'], 'karpovka59@yandex.ru') && !str_contains($posts[1]['post_excerpt'], 'karpovka59@yandex.ru'), 'Content/excerpt not corrected');
check(get_post_meta(2, 'house_info', true)['email'] === 'karpovka59ru@yandex.ru', 'House/case-insensitive correction failed');
check(get_post_meta(3, '_site_fields', true)['email'] === 'karpovka59@yandex.ru' && get_post_meta(1, '_snapshot', true) === 'karpovka59@yandex.ru', 'Private history changed');
check(get_post_meta(1, 'spa_reviews_items', true)[0]['text'] === 'karpovka59@yandex.ru', 'Guest text rewritten');
check($options['smtp']['from'] === 'karpovka59@yandex.ru', 'SMTP settings changed');
update_post_meta(1, 'kp_faq_help', ['email_value' => 'custom@example.test']);
karpovka_correct_public_email(1);
check(get_post_meta(1, 'kp_faq_help', true)['email_value'] === 'custom@example.test', 'Later manual changes overwritten');
check(karpovka_privacy_url() === 'https://example.test/privacy-custom/', 'Consent page selected instead of policy');
$canonical = (object)['ID' => 20, 'post_status' => 'publish'];
check(karpovka_privacy_url() === 'https://example.test/privacy-custom/', 'Canonical policy ignored');
echo "Public email: OK (all saved public blocks/content, houses, repeated values, hidden data, editor preservation, private/SMTP exclusion, correct policy target)\n";
