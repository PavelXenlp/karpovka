<?php
if (!defined('ABSPATH')) exit;

function karpovka_review_platform($name, $url) {
    $value = $name.' '.$url;
    if (preg_match('/яндекс|yandex\./iu',$value)) return 'yandex';
    if (preg_match('/2гис|2gis\./iu',$value)) return '2gis';
    if (preg_match('/вконтакте|vk\.(?:ru|com)/iu',$value)) return 'vk';
    return '';
}
function karpovka_platform_reviews_url($provider) {
    return ['2gis'=>'https://2gis.ru/firm/70000001064340424','vk'=>'https://vk.ru/reviews-63241637'][$provider] ?? '';
}
function karpovka_platform_review_count($provider) {
    if ($provider === 'yandex') return karpovka_yandex_rating_stats()['review_count'];
    $saved = get_option('karpovka_external_review_counts', []);
    if (is_array($saved) && isset($saved[$provider]['count'])) return (int)$saved[$provider]['count'];
    // Проверено по публичной карточке 2ГИС 23.11.2026: 92 отзыва, не 127 оценок.
    return $provider === '2gis' ? 92 : null;
}
function karpovka_parse_platform_review_count($provider, $html) {
    if (!is_string($html) || !class_exists('DOMDocument')) return null;
    $old = libxml_use_internal_errors(true); $doc = new DOMDocument();
    $doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();libxml_use_internal_errors($old); $xpath = new DOMXPath($doc);
    $number = static function ($value) {
        $v = preg_replace('/[\s\x{00a0}\x{202f}]/u','',(string)$value);
        return ctype_digit($v) && (int)$v <= 10000000 ? (int)$v : null;
    };
    if ($provider === '2gis') {
        foreach ($xpath->query('//meta[@property="og:description"]') as $meta) {
            if (preg_match('/(?:^|[,;]\s*)([0-9][0-9\s\x{00a0}\x{202f}]*)\s+отзыв(?:а|ов)?(?:[.,;\s]|$)/ui',$meta->getAttribute('content'),$match)) return $number($match[1]);
        }
        return null;
    }
    if ($provider !== 'vk') return null;
    // Только явно обозначенное число отзывов. Подписчики, лайки и сообщения не подходят.
    foreach ($xpath->query('//*[@data-reviews-count]') as $node) {
        $count = $number($node->getAttribute('data-reviews-count')); if ($count !== null) return $count;
    }
    foreach ($xpath->query('//h1 | //h2') as $node) {
        if (preg_match('/^\s*Отзывы\s*[:(]?\s*([0-9][0-9\s\x{00a0}\x{202f}]*)\)?\s*$/ui',$node->textContent,$match)) return $number($match[1]);
    }
    $parsed = karpovka_yandex_parse_rating($html);
    return $parsed ? $parsed['review_count'] : null;
}
function karpovka_refresh_platform_review_counts() {
    if (get_transient('karpovka_platform_counts_lock')) return;
    set_transient('karpovka_platform_counts_lock',1,60);
    $saved = get_option('karpovka_external_review_counts',[]); if (!is_array($saved)) $saved=[];
    $errors=[];
    try {
        foreach (['2gis','vk'] as $provider) {
            try {
                $response = wp_remote_get(karpovka_platform_reviews_url($provider), ['timeout'=>12,'redirection'=>3,'limit_response_size'=>2*1024*1024]);
                $count = !is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200
                    ? karpovka_parse_platform_review_count($provider,wp_remote_retrieve_body($response)) : null;
            } catch (Throwable $exception) { $count = null; }
            if ($count === null) $errors[]=$provider === 'vk' ? 'VK не предоставил публичное число отзывов. Последние подтверждённые данные не менялись.' : 'Не удалось обновить число отзывов 2ГИС. Последние данные сохранены.';
            else { $saved[$provider]=['count'=>$count,'checked_at'=>time()]; update_option('karpovka_external_review_counts',$saved,false); }
        }
        if ($errors) set_transient('karpovka_platform_counts_error',implode(' ',$errors),6*3600);
        else delete_transient('karpovka_platform_counts_error');
    } finally { delete_transient('karpovka_platform_counts_lock'); }
}
add_action('karpovka_yandex_rating_refresh','karpovka_refresh_platform_review_counts');
add_action('karpovka_platform_counts_refresh','karpovka_refresh_platform_review_counts');
