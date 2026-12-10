<?php
/** Shared visibility for repeatable theme content, independent of section visibility. */
if (!defined('ABSPATH')) exit;

function karpovka_visibility_roots() {
    $keys = explode(' ', 'acc_booking acc_compare acc_extras acc_objects acc_offers advantages awards bath_details bath_types combined_section contacts_section cta_review cta_review_section dining_booking dining_formats dining_menu directions_section events_includes events_weekend feedback_form gazebo_details hero_main house_info karpovka_certificate_builder karpovka_home_map karpovka_home_services kp_faq_data kp_faq_form kp_gift_one kp_gift_two kp_loyalty_one kp_loyalty_two kp_loyalty_three loyalty_data offers_loyalty offers_sections platforms_section promo_advantages promo_features promo_panels rec_groups rec_seasons_chips requisites_section reviews_list spa_articles_rows spa_detail_features spa_faq spa_gallery_items spa_interactive spa_massage_items spa_price_cards spa_price_rows spa_programs spa_reviews_items spa_salt_features stories wg_advantages wg_features wg_images aa_cards ab_blocks');
    $map = array_combine($keys, $keys);
    $map['spa_features'] = 'spa_detail_features';
    $map['karpovka_page_reviews'] = 'karpovka_page_reviews';
    return $map;
}

function karpovka_visibility_strip($value) {
    if (!is_array($value)) return $value;
    $numeric = $value && count(array_filter(array_keys($value), 'is_int')) === count($value);
    $out = [];
    foreach ($value as $key => $row) {
        if ($key === '_kp_hidden') continue;
        if (is_array($row) && !empty($row['_kp_hidden'])) continue;
        $out[$key] = karpovka_visibility_strip($row);
    }
    return $numeric ? array_values($out) : $out;
}

// Admin always receives the complete data; public templates receive visible rows only.
function karpovka_visibility_raw_meta($id, $key) {
    $GLOBALS['karpovka_visibility_raw_read'] = ($GLOBALS['karpovka_visibility_raw_read'] ?? 0) + 1;
    try { return get_post_meta($id, $key, true); }
    finally { --$GLOBALS['karpovka_visibility_raw_read']; }
}

add_filter('get_post_metadata', function ($check, $id, $key, $single) {
    static $reading = false;
    if ($check !== null || $reading || !empty($GLOBALS['karpovka_visibility_raw_read']) || is_admin() || !in_array($key, karpovka_visibility_roots(), true)) return $check;
    $reading = true;
    try { $raw = get_post_meta($id, $key, $single); }
    finally { $reading = false; }
    return is_array($raw) ? ($single ? [karpovka_visibility_strip($raw)] : karpovka_visibility_strip($raw)) : $check;
}, 20, 4);

function karpovka_visibility_normalize($value) {
    if (!is_scalar($value)) return '';
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)$value), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}

/** Find a saved row after sanitizers remove empty rows or reindex a list. */
function karpovka_visibility_find_row($rows, $requested, $signature) {
    if (!is_array($signature)) $signature = [];
    $best = null; $best_score = -1;
    $position = -1;
    foreach ($rows as $key => $row) {
        ++$position;
        if (!is_array($row)) continue;
        $score = 0; $conflict = false;
        foreach ($signature as $field => $value) {
            if (!array_key_exists($field, $row) || is_array($row[$field])) continue;
            $expected = karpovka_visibility_normalize($value);
            if ($expected === '') continue;
            $anchor = in_array($field, ['title','name','card_title','question','section_id','group_key'], true);
            if (karpovka_visibility_normalize($row[$field]) === $expected) $score += $anchor ? 20 : 2;
            elseif ($anchor) $conflict = true;
        }
        if ($conflict) continue;
        // Prefer the original key for identical rows, then choose the first match.
        if (isset($signature['_kp_position']) && $position === (int)$signature['_kp_position']) $score += .25;
        if ((string)$key === (string)$requested) $score += .125;
        if ($score > $best_score) { $best = $key; $best_score = $score; }
    }
    return $best_score > 0 ? $best : null;
}

function karpovka_visibility_apply(&$value, $path, $signatures, $hidden, $depth = 0, $backup = null) {
    if (!is_array($value)) return;
    if (!$path) {
        if ($hidden) $value['_kp_hidden'] = 1;
        else unset($value['_kp_hidden']);
        return;
    }
    $key = array_shift($path);
    $old_child = null;
    if (is_array($backup)) {
        $old_key = ctype_digit((string)$key) ? karpovka_visibility_find_row($backup, $key, $signatures[$depth] ?? []) : $key;
        if ($old_key !== null && isset($backup[$old_key]) && is_array($backup[$old_key])) $old_child = $backup[$old_key];
    }
    if (ctype_digit((string)$key)) {
        $requested = $key;
        $key = karpovka_visibility_find_row($value, $key, $signatures[$depth] ?? []);
        if ($key === null && $hidden && is_array($old_child)) {
            // A missing disabled row is not a deletion. Restore its stored data.
            $position = max(0, min(count($value), (int)($signatures[$depth]['_kp_position'] ?? $requested)));
            array_splice($value, $position, 0, [$old_child]); $key = $position;
        }
        if ($key === null) return;
    }
    if (!array_key_exists($key, $value) && $hidden && is_array($old_child)) $value[$key] = $old_child;
    if (!array_key_exists($key, $value)) return;
    karpovka_visibility_apply($value[$key], $path, $signatures, $hidden, $depth + 1, $old_child);
}

function karpovka_visibility_save_meta($value, $key) {
    if (!is_array($value) || !is_string($_POST['karpovka_item_visibility_nonce'] ?? null) || !is_string($_POST['karpovka_item_visibility'] ?? null)) return $value;
    $id = (int)($_POST['post_ID'] ?? 0);
    if (!$id || !current_user_can('edit_post', $id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        !wp_verify_nonce($_POST['karpovka_item_visibility_nonce'], 'karpovka_item_visibility_'.$id)) return $value;
    $rows = json_decode(wp_unslash($_POST['karpovka_item_visibility']), true);
    if (!is_array($rows) || count($rows) > 3000) return $value;
    $roots = karpovka_visibility_roots();
    $backup = karpovka_visibility_raw_meta($id, $key);
    foreach ($rows as $row) {
        if (!is_array($row) || ($roots[$row['root'] ?? ''] ?? '') !== $key || !is_array($row['path'] ?? null) || count($row['path']) > 16) continue;
        if (array_filter($row['path'], 'is_array') || array_filter($row['path'], 'is_object')) continue;
        $path = array_map('strval', $row['path']);
        if (!$path || !ctype_digit(end($path))) continue;
        karpovka_visibility_apply($value, $path, (array)($row['signatures'] ?? []), !empty($row['hidden']), 0, $backup);
    }
    return $value;
}

foreach (array_unique(karpovka_visibility_roots()) as $visibility_key) {
    add_filter('sanitize_post_meta_'.$visibility_key, 'karpovka_visibility_save_meta', 100, 2);
}

function karpovka_visibility_archive($id, $keys, $reason = 'save') {
    $meta = [];
    foreach (array_unique($keys) as $key) {
        if (!in_array($key, karpovka_visibility_roots(), true)) continue;
        $data = karpovka_visibility_raw_meta($id, $key);
        if (is_array($data)) $meta[$key] = $data;
    }
    if (!$meta) return;
    $history = get_post_meta($id, '_karpovka_visibility_backups_v2', true);
    if (!is_array($history)) $history = [];
    array_unshift($history, ['at'=>current_time('mysql'), 'reason'=>$reason, 'meta'=>$meta]);
    update_post_meta($id, '_karpovka_visibility_backups_v2', array_slice($history,0,3));
}

// Runs before save_post_page and save_post callbacks sanitize the page fields.
add_action('pre_post_update', function ($id) {
    if (!is_string($_POST['karpovka_item_visibility_nonce'] ?? null) || !is_string($_POST['karpovka_item_visibility'] ?? null) ||
        !current_user_can('edit_post',$id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        !wp_verify_nonce($_POST['karpovka_item_visibility_nonce'],'karpovka_item_visibility_'.$id)) return;
    $rows = json_decode(wp_unslash($_POST['karpovka_item_visibility']),true);
    if (!is_array($rows)) return;
    $roots = karpovka_visibility_roots(); $keys = [];
    foreach ($rows as $row) if (is_array($row) && isset($roots[$row['root'] ?? ''])) $keys[] = $roots[$row['root']];
    if (isset($_POST['karpovka_reviews_json'])) $keys[] = 'karpovka_page_reviews';
    karpovka_visibility_archive($id,$keys);
}, 1);

function karpovka_visibility_hidden_paths($value, $path = [], &$out = []) {
    if (!is_array($value)) return $out;
    if (!empty($value['_kp_hidden'])) $out[] = $path;
    foreach ($value as $key => $child) {
        if (is_array($child)) karpovka_visibility_hidden_paths($child, array_merge($path, [(string)$key]), $out);
    }
    return $out;
}

add_action('admin_enqueue_scripts', function ($hook) {
    if (!in_array($hook, ['post.php','post-new.php'], true)) return;
    $id = (int)($_GET['post'] ?? ($GLOBALS['post']->ID ?? 0));
    if (!$id || !in_array(get_post_type($id), ['page','articles','karpovka_house'], true) || !current_user_can('edit_post', $id)) return;
    $states = [];
    foreach (karpovka_visibility_roots() as $root => $meta) {
        $paths = []; karpovka_visibility_hidden_paths(get_post_meta($id, $meta, true), [], $paths);
        $states[$root] = $paths;
    }
    wp_enqueue_style('karpovka-item-visibility', get_template_directory_uri().'/assets/admin/item-visibility.css', [], karpovka_asset_version(__DIR__.'/../assets/admin/item-visibility.css'));
    wp_enqueue_script('karpovka-item-visibility', get_template_directory_uri().'/assets/admin/item-visibility.js', ['jquery'], karpovka_asset_version(__DIR__.'/../assets/admin/item-visibility.js'), true);
    wp_localize_script('karpovka-item-visibility', 'karpovkaItemVisibility', ['roots'=>karpovka_visibility_roots(), 'hidden'=>$states]);
}, 110);

add_action('edit_form_top', function ($post) {
    if (in_array($post->post_type, ['page','articles','karpovka_house'], true) && current_user_can('edit_post',$post->ID)) {
        wp_nonce_field('karpovka_item_visibility_'.$post->ID, 'karpovka_item_visibility_nonce');
    }
});
