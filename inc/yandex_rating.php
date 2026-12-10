<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/platform_review_counts.php';

function karpovka_yandex_rating_url() {
    return 'https://yandex.ru/maps/org/park_otel_karpovka/1716447826/reviews/';
}

function karpovka_yandex_rating_stats() {
    $saved = get_option('karpovka_yandex_rating_1716447826', []);
    // Начальный снимок проверен по публичной карточке 23.11.2026.
    $initial = ['rating'=>5.0, 'review_count'=>752, 'checked_at'=>0, 'verified_date'=>'23.11.2026'];
    return is_array($saved) && isset($saved['rating'], $saved['review_count']) ? $saved : $initial;
}

function karpovka_yandex_parse_rating($html) {
    if (!is_string($html) || !class_exists('DOMDocument')) return false;
    $old = libxml_use_internal_errors(true);
    $doc = new DOMDocument();
    $loaded = $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors(); libxml_use_internal_errors($old);
    if (!$loaded) return false;
    $xpath = new DOMXPath($doc);
    $lower = 'translate(@itemprop,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")';
    foreach ($xpath->query('//*['.$lower.'="aggregaterating"]') as $aggregate) {
        $get = static function ($name) use ($xpath, $aggregate, $lower) {
            $node = $xpath->query('.//*['.$lower.'="'.$name.'"]', $aggregate)->item(0);
            return $node ? ($node->getAttribute('content') ?: $node->textContent) : '';
        };
        $rating = str_replace(',', '.', trim($get('ratingvalue')));
        // ratingCount — число оценок, его нельзя выдавать за количество отзывов.
        $count = preg_replace('/[\s\x{00a0}\x{202f}]/u', '', $get('reviewcount'));
        if (!is_numeric($rating) || (float)$rating < 1 || (float)$rating > 5 || !ctype_digit($count) || (int)$count > 10000000) continue;
        return ['rating'=>(float)$rating, 'review_count'=>(int)$count];
    }
    return false;
}

function karpovka_yandex_refresh_rating() {
    if (get_transient('karpovka_yandex_rating_lock')) return false;
    set_transient('karpovka_yandex_rating_lock', 1, 60);
    try {
        $response = wp_remote_get(karpovka_yandex_rating_url(), [
            'timeout'=>15, 'redirection'=>3, 'limit_response_size'=>2 * 1024 * 1024,
            'headers'=>['Accept-Language'=>'ru-RU,ru;q=0.9'],
        ]);
        $stats = !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200
            ? karpovka_yandex_parse_rating(wp_remote_retrieve_body($response)) : false;
        if (!$stats) {
            set_transient('karpovka_yandex_rating_error', 'Не удалось получить данные Яндекса. На сайте сохранены последние успешно полученные значения.', 6 * 3600);
            return false;
        }
        $stats['checked_at'] = time();
        update_option('karpovka_yandex_rating_1716447826', $stats, false);
        delete_transient('karpovka_yandex_rating_error');
        return true;
    } catch (Throwable $exception) {
        set_transient('karpovka_yandex_rating_error', 'Не удалось обновить рейтинг. Последние данные сохранены.', 6 * 3600);
        return false;
    } finally { delete_transient('karpovka_yandex_rating_lock'); }
}

add_filter('cron_schedules', static function ($schedules) {
    $schedules['karpovka_six_hours'] = ['interval'=>6 * 3600, 'display'=>'Раз в 6 часов'];
    return $schedules;
});
add_action('init', static function () {
    if (!wp_next_scheduled('karpovka_yandex_rating_refresh')) wp_schedule_event(time() + 60, 'karpovka_six_hours', 'karpovka_yandex_rating_refresh');
});
add_action('karpovka_yandex_rating_refresh', 'karpovka_yandex_refresh_rating');

function karpovka_yandex_review_count_text($count) {
    $last = $count % 10; $last_two = $count % 100;
    $word = $last_two >= 11 && $last_two <= 14 ? 'отзывов' : ($last === 1 ? 'отзыв' : ($last >= 2 && $last <= 4 ? 'отзыва' : 'отзывов'));
    return number_format($count, 0, '.', ' ').' '.$word;
}

function karpovka_yandex_rating_box($post) {
    $v = karpovka_yandex_rating_stats();
    $date = !empty($v['checked_at']) ? wp_date('d.m.Y H:i', $v['checked_at']) : $v['verified_date'];
    echo '<p>Яндекс Карты: <strong>'.esc_html(number_format($v['rating'],1,',',' ')).'</strong> · '.esc_html(karpovka_yandex_review_count_text($v['review_count'])).'</p>';
    echo '<p>Проверено: '.esc_html($date).'. Автообновление — раз в 6 часов через WordPress Cron. Число оценок и число отзывов учитываются отдельно.</p>';
    if ($error = get_transient('karpovka_yandex_rating_error')) echo '<p>'.esc_html($error).'</p>';
    $vk_count = karpovka_platform_review_count('vk');
    echo '<p>2ГИС: '.esc_html(karpovka_yandex_review_count_text(karpovka_platform_review_count('2gis'))).'. VK: '.esc_html($vk_count === null ? 'число ещё не получено' : karpovka_yandex_review_count_text($vk_count)).'.</p>';
    if ($error = get_transient('karpovka_platform_counts_error')) echo '<p>'.esc_html($error).'</p>';
    if (current_user_can('manage_options')) {
        $url = wp_nonce_url(add_query_arg(['action'=>'karpovka_yandex_rating_update','post_id'=>$post->ID],admin_url('admin-post.php')), 'karpovka_yandex_rating_update');
        echo '<p><a class="button" href="'.esc_url($url).'">Обновить данные Яндекса</a></p>';
    }
}
add_action('admin_post_karpovka_yandex_rating_update', static function () {
    if (!current_user_can('manage_options')) wp_die('Недостаточно прав.');
    check_admin_referer('karpovka_yandex_rating_update');
    karpovka_yandex_refresh_rating();
    if (!wp_next_scheduled('karpovka_platform_counts_refresh')) wp_schedule_single_event(time(),'karpovka_platform_counts_refresh');
    $id = absint($_GET['post_id'] ?? 0);
    wp_safe_redirect($id && current_user_can('edit_post',$id) ? get_edit_post_link($id,'raw') : admin_url()); exit;
});
