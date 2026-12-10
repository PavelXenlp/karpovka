<?php
if (!defined('ABSPATH')) exit;

/** One-time recovery requested for the first accommodation package card. */
function karpovka_restore_first_accommodation_package($id) {
    if (!current_user_can('edit_post',$id) || get_post_meta($id,'_karpovka_package_card_recovered_v2',true)) return false;
    $data = karpovka_visibility_raw_meta($id,'acc_offers');
    if (!is_array($data) || !function_exists('karpovka_stock_page_migration_data')) return false;
    $defaults = karpovka_stock_page_migration_data()['acc_offers']['cards'] ?? [];
    $original = $defaults[0] ?? null;
    if (!is_array($original)) return false;
    $cards = is_array($data['cards'] ?? null) ? array_values($data['cards']) : [];
    $source = 'исходные данные проекта';
    $found = null;
    foreach ($cards as $index=>$card) {
        if (($card['title'] ?? '') === ($original['title'] ?? '')) { $found=$index; break; }
    }
    if ($found !== null) {
        if (empty($cards[$found]['_kp_hidden'])) {
            update_post_meta($id,'_karpovka_package_card_recovered_v2',['status'=>'already_visible']);
            return false;
        }
        $original=$cards[$found]; array_splice($cards,$found,1); $source='сохранённая карточка';
    } elseif ($cards && !empty($cards[0]['_kp_hidden'])) {
        // A renamed original card may still exist: retain its actual fields.
        $original=array_shift($cards); $source='сохранённая карточка';
    } else {
        $history=get_post_meta($id,'_karpovka_visibility_backups_v2',true);
        foreach (is_array($history) ? $history : [] as $snapshot) {
            $candidate=$snapshot['meta']['acc_offers']['cards'][0] ?? null;
            if (!is_array($candidate) || empty($candidate['title'])) continue;
            $exists=false;
            foreach ($cards as $card) if (($card['title'] ?? '')===$candidate['title']) { $exists=true; break; }
            if (!$exists) { $original=$candidate; $source='резервная копия'; break; }
        }
    }
    karpovka_visibility_archive($id,['acc_offers'],'before_package_recovery');
    unset($original['_kp_hidden']); array_unshift($cards,$original); $data['cards']=$cards;
    update_post_meta($id,'acc_offers',$data);
    update_post_meta($id,'_karpovka_package_card_recovered_v2',['title'=>$original['title'] ?? '', 'source'=>$source]);
    return ['title'=>$original['title'] ?? '', 'source'=>$source];
}

add_action('admin_init', function () {
    $ids=get_posts(['post_type'=>'page','post_status'=>'any','posts_per_page'=>-1,'fields'=>'ids',
        'meta_key'=>'_wp_page_template','meta_value'=>'stock.php']);
    foreach ($ids as $id) {
        $result=karpovka_restore_first_accommodation_package((int)$id);
        if (!$result) continue;
        add_action('admin_notices', static function () use ($result) {
            echo '<div class="notice notice-success"><p>Первая карточка раздела «Пакеты размещения» восстановлена: <strong>'.esc_html($result['title']).'</strong> ('.esc_html($result['source']).'). Теперь её можно скрыть и вернуть кнопкой «Показать» без удаления данных.</p></div>';
        });
    }
},40);
