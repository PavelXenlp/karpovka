<?php
if (!defined('ABSPATH')) exit;

function karpovka_replace_public_email($value)
{
    if (is_array($value)) {
        foreach ($value as &$item) $item = karpovka_replace_public_email($item);
        unset($item);
        return $value;
    }
    return is_string($value) ? str_ireplace('karpovka59@yandex.ru', 'karpovka59ru@yandex.ru', $value) : $value;
}

/** Correct public content, never private submissions, SMTP settings or consent history. */
function karpovka_correct_public_email($id)
{
    if (
        !$id || !in_array(get_post_type($id), ['page', 'post', 'articles', 'karpovka_house'], true)
        || get_post_meta($id, '_kp_public_email_corrected_20261210b', true)
    ) return;
    foreach ((array)get_post_meta($id) as $key => $values) {
        if ($key === '' || $key[0] === '_' || in_array($key, ['karpovka_page_reviews', 'spa_reviews_items', 'reviews_list'], true)) continue;
        foreach ((array)$values as $stored) {
            $old = maybe_unserialize($stored);
            $new = karpovka_replace_public_email($old);
            if ($new !== $old) update_post_meta($id, $key, $new, $old);
        }
    }
    $changes = ['ID' => $id];
    foreach (['post_content', 'post_excerpt'] as $field) {
        $old = get_post_field($field, $id, 'raw');
        $new = karpovka_replace_public_email($old);
        if ($new !== $old) $changes[$field] = $new;
    }
    if (count($changes) > 1) wp_update_post(wp_slash($changes));
    update_post_meta($id, '_kp_public_email_corrected_20261210b', 1);
}

add_action('template_redirect', function () {
    if (is_singular(['page', 'post', 'articles', 'karpovka_house'])) karpovka_correct_public_email(get_queried_object_id());
}, 1);
add_action('admin_init', function () {
    if (!current_user_can('manage_options') || get_option('_kp_public_emails_corrected_20261210b')) return;
    foreach (get_posts(['post_type' => ['page', 'post', 'articles', 'karpovka_house'], 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids']) as $id) karpovka_correct_public_email($id);
    update_option('_kp_public_emails_corrected_20261210b', 1, false);
}, 35);

/** Apply only the supplied contact corrections once, preserving editor content. */
function karpovka_contacts_corrections_20261210($id)
{
    if (!$id || get_post_meta($id, '_kp_contacts_corrections_20261210', true)) return;
    $replace = static function ($value) use (&$replace) {
        if (is_array($value)) {
            foreach ($value as &$item) $item = $replace($item);
            unset($item);
            return $value;
        }
        return is_string($value) ? str_replace('karpovka59@yandex.ru', 'karpovka59ru@yandex.ru', $value) : $value;
    };
    foreach (['contacts_section', 'requisites_section', 'feedback_form'] as $key) {
        $raw = function_exists('karpovka_visibility_raw_meta') ? karpovka_visibility_raw_meta($id, $key) : get_post_meta($id, $key, true);
        if (!is_array($raw)) continue;
        $clean = $replace($raw);
        if ($key === 'requisites_section') {
            if (!array_key_exists('legal_name', $clean)) $clean['legal_name'] = 'ООО «Пермское гостеприимство»';
            if (!array_key_exists('inn', $clean)) $clean['inn'] = '';
            if (!array_key_exists('ogrn', $clean)) $clean['ogrn'] = '';
            foreach (($clean['groups'] ?? []) as $gi => $group) foreach (($group['rows'] ?? []) as $ri => $row) {
                if (preg_match('/^круг(?:л)?осуточно$/ui', trim(strip_tags($row['value'] ?? '')))) $clean['groups'][$gi]['rows'][$ri]['value'] = 'Круглосуточно';
            }
        }
        if ($clean !== $raw) update_post_meta($id, $key, $clean);
    }
    update_post_meta($id, '_kp_contacts_corrections_20261210', 1);
}

add_action('admin_init', function () {
    $id = isset($_GET['post']) ? absint($_GET['post']) : 0;
    if ($id && current_user_can('edit_post', $id)) karpovka_contacts_corrections_20261210($id);
}, 30);
