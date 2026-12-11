<?php
/** Общие правила содержимого: пустые поля редактора и проверенные ссылки. */
if (!defined('ABSPATH')) exit;

/** Отсутствующий файл при неполной загрузке темы не вызывает PHP Warning. */
function karpovka_asset_version($file) {
    if (is_file($file)) {
        $modified = @filemtime($file);
        if ($modified !== false) return (string)$modified;
    }
    return '2026.11.16';
}

function karpovka_meta_default($id, $key, $value, $default = '') {
    return metadata_exists('post', $id, $key) ? $value : ($value !== '' ? $value : $default);
}

function karpovka_template_url($template, $fallback) {
    static $urls = [];
    if (!isset($urls[$template])) {
        $canonical = get_page_by_path(trim($fallback,'/'), OBJECT, 'page');
        if ($canonical && $canonical->post_status === 'publish' && get_page_template_slug($canonical->ID) === $template) {
            return $urls[$template] = get_permalink($canonical->ID);
        }
        $ids = get_posts(['post_type'=>'page', 'post_status'=>'publish', 'posts_per_page'=>1,
            'meta_key'=>'_wp_page_template', 'meta_value'=>$template, 'fields'=>'ids']);
        $urls[$template] = $ids ? get_permalink($ids[0]) : home_url($fallback);
    }
    return $urls[$template];
}

function karpovka_privacy_url() {
    $page=get_page_by_path('confidentiality',OBJECT,'page');
    if ($page && $page->post_status==='publish') return get_permalink($page->ID);
    $ids=get_posts(['post_type'=>'page','post_status'=>'publish','posts_per_page'=>-1,
        'meta_key'=>'_wp_page_template','meta_value'=>'confidentiality.php','fields'=>'ids','orderby'=>'ID','order'=>'ASC']);
    foreach ($ids as $id) {
        // The separate consent document shares the legal template but is not the policy.
        if (get_post_field('post_name',$id)==='soglasie-na-obrabotku-personalnyh-dannyh') continue;
        return get_permalink($id);
    }
    return home_url('/confidentiality/');
}

function karpovka_story_url($title, $url) {
    if ($url !== '' && $url[0] !== '#') return $url;
    $routes = [
        '/семейн/iu'=>['accommodation.php','/prozhivanie/'],
        '/активн/iu'=>['recreation.php','/aktivnyy-otdyh/'],
        '/компани/iu'=>['accommodation.php','/prozhivanie/','#guest-houses'],
        '/индивиду|расслаб|спа|spa/iu'=>['spa-page.php','/spa/'],
        '/мероприят|событи/iu'=>['events.php','/meropriyatiya/'],
        '/бан[яинь]/iu'=>['bath-page.php','/bannyy-kompleks/'],
        '/бесед/iu'=>['gazebos.php','/besedka/'],
    ];
    foreach ($routes as $pattern=>$route) if (preg_match($pattern, $title)) {
        return karpovka_template_url($route[0], $route[1]).($route[2] ?? '');
    }
    return $url;
}

/** Правим только известные старые адреса. Рабочие пользовательские ссылки сохраняем. */
function karpovka_content_url($url, $text = '', $id = 0) {
    $url = trim(html_entity_decode((string)$url, ENT_QUOTES, 'UTF-8'));
    if (preg_match('/политик.*конфиденц|обработк.*персональн/iu', strip_tags($text))
        && in_array($url, ['', '#', '/privacy-policy/', '/privacy-policy', '/confidentiality.html'], true)) {
        return karpovka_privacy_url();
    }
    if ($url === '/contacts.html') return karpovka_template_url('contacts.php','/contacts/');
    if (str_contains($url, 'yandex.ru/maps/org/karpovka/...')) return 'https://yandex.ru/maps/org/1716447826/reviews/';
    return $url;
}

function karpovka_claim_modal($name) {
    if (!empty($GLOBALS['karpovka_rendered_modals'][$name])) return false;
    $GLOBALS['karpovka_rendered_modals'][$name] = true;
    return true;
}

function karpovka_repair_section_links($parts, $id) {
    $ids = []; $first = [];
    foreach ($parts as $key=>$html) {
        preg_match_all('/\bid=["\']([^"\']+)["\']/i', $html, $matches);
        foreach ($matches[1] as $anchor) $ids[$anchor] = true;
        if (preg_match('/<section\b[^>]*\bid=["\']([^"\']+)["\']/i', $html, $match)) $first[$key] = $match[1];
    }
    $aliases = array_combine(array_keys($parts), array_keys($parts));
    $aliases = array_merge($aliases ?: [], ['reviews-list'=>isset($parts['list'])?'list':'reviews', 'pricing'=>'price']);
    $template = get_page_template_slug($id);
    if ($template === 'accommodation.php') $aliases['types'] = 'objects';
    if ($template === 'stock.php') $aliases['current'] = 'current';
    if ($template === 'fishing.php') $aliases['formats'] = 'offers';
    if ($template === 'spa-page.php') $aliases['accommodation'] = 'pools';
    foreach ($parts as $key=>$html) {
        if ($key === 'map' || $key === 'directions') continue;
        $parts[$key] = preg_replace_callback('/<a\b([^>]*\bhref\s*=\s*)(["\'])(.*?)\2([^>]*)>(.*?)<\/a>/si',
            static function ($m) use ($id,$ids,$first,$aliases,$key) {
                $href = karpovka_content_url($m[3], $m[5], $id);
                $tail = $m[4];
                if (($href === '' || str_starts_with($href,'#')) && preg_match('/\bjs-open-modal-(callback|booking)\b/', $m[1].$m[4], $action)) {
                    $href = '#site-modal-'.$action[1];
                }
                if ($href === '#' && $key === 'hero' && preg_match('/программ.*отдых/iu', strip_tags($m[5]))) {
                    $href = isset($first['formats']) ? '#'.$first['formats'] : karpovka_template_url('recreation.php','/aktivnyy-otdyh/');
                }
                if (str_starts_with($href, '#') && !isset($ids[substr($href,1)])) {
                    $anchor = substr($href,1);
                    $target = $first[$aliases[$anchor] ?? ''] ?? '';
                    if ($target) $href = '#'.$target;
                    elseif (in_array($anchor, ['feedback','booking','booking-modal','cta'],true)
                        || ($anchor === 'banquet' && $key === 'hero')
                        || ($anchor === '' && preg_match('/\bbtn(?:\s|--|["\'])/i',$m[1].$m[4]))) {
                        $name = $anchor === 'feedback' ? 'callback' : 'booking';
                        $href = '#site-modal-'.$name;
                        // Стандартные окна гарантированно выводятся в футере.
                        $tail .= ' data-open-site-modal="'.$name.'"';
                    }
                }
                if (in_array($href,['#site-modal-callback','#site-modal-booking'],true)
                    && !str_contains($m[1].$tail,'js-open-modal-') && !str_contains($tail,'data-open-site-modal=')) {
                    $tail .= ' data-open-site-modal="'.str_replace('#site-modal-','',$href).'"';
                }
                return '<a'.$m[1].$m[2].esc_url($href).$m[2].$tail.'>'.$m[5].'</a>';
            }, $html);
    }
    return implode('', $parts);
}

