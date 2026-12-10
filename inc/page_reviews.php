<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/yandex_rating.php';

function karpovka_reviews_is_home($id) {
    return ((int)get_option('page_on_front') > 0 && (int)$id === (int)get_option('page_on_front')) || get_page_template_slug($id) === 'index.php';
}

function karpovka_review_topic_labels() {
    return ['accommodation'=>'Проживание', 'houses'=>'Дома', 'cafe'=>'Кафе', 'spa'=>'СПА',
        'bath'=>'Баня', 'events'=>'Мероприятия', 'activities'=>'Активный отдых'];
}

function karpovka_review_topics($row) {
    $labels = karpovka_review_topic_labels();
    // Пустой topics, сохранённый вручную, означает отсутствие тем.
    if (array_key_exists('topics', $row) && $row['topics'] === []) return [];
    $aliases = ['stay'=>'accommodation','rooms'=>'accommodation','проживание'=>'accommodation','номера'=>'accommodation',
        'house'=>'houses','cottages'=>'houses','дома'=>'houses','домики'=>'houses',
        'dining'=>'cafe','restaurant'=>'cafe','кафе'=>'cafe','ресторан'=>'cafe','спа'=>'spa',
        'banya'=>'bath','sauna'=>'spa','баня'=>'bath','banquet'=>'events','event'=>'events','мероприятия'=>'events',
        'recreation'=>'activities','active'=>'activities','fishing'=>'activities','рыбалка'=>'activities','активный отдых'=>'activities'];
    $values = [];
    $collect = static function ($value) use (&$collect, &$values) {
        if (is_array($value)) { foreach ($value as $child) $collect($child); }
        elseif (is_string($value)) foreach (preg_split('/[,;|]+/u',$value) as $part) $values[] = mb_strtolower(trim($part));
    };
    foreach (['topics','topic','categories','category','theme','themes','tags','tag','Темы','Тема'] as $key) if(isset($row[$key])) $collect($row[$key]);
    $topics = [];
    foreach ($values as $value) {
        $slug = isset($labels[$value]) ? $value : ($aliases[$value] ?? '');
        if ($slug) $topics[] = $slug;
    }
    if ($topics || array_key_exists('topics',$row)) return array_values(array_unique($topics));
    $text = mb_strtolower(wp_strip_all_tags(karpovka_review_value($row,['text.text','text','review_text','reviewText','comment','content','description','Текст','Отзыв'])));
    $patterns = [
        'accommodation'=>'/прожив|номер[а-я]*|заселен|заселён|гостиниц|размещен|размещён/u',
        'houses'=>'/домик|коттедж|экодом|эко[- ]дом|гостев[а-я]*\s+дом|(?<!\p{L})дом(?:а|ов|е|ом|ами)?(?!\p{L})/u',
        'cafe'=>'/кафе|ресторан|завтрак|обед|ужин|кухн|питан|меню|официант/u',
        'spa'=>'/спа|(?<![a-z])spa(?![a-z])|бассейн|массаж|саун|хамм?ам/u',
        'bath'=>'/бан[яиюеь]|банн|парн|веник|купел|(?<!\p{L})чан(?:е|ы|ом)?(?!\p{L})/u',
        'events'=>'/мероприят|свад|юбиле|банкет|корпорат|день\s+рожден|день\s+рождён|праздн/u',
        'activities'=>'/активн[а-я]*\s+отдых|рыбал|катамаран|лодк|велосипед|снегоход|прогул|прокат|спорт|теннис|квадро/u',
    ];
    foreach ($patterns as $slug=>$pattern) if (preg_match($pattern,$text)) $topics[] = $slug;
    return $topics;
}

function karpovka_reviews_for_topic($items,$topic) {
    if (!isset(karpovka_review_topic_labels()[$topic])) return array_values($items);
    return array_values(array_filter($items, static function ($review) use ($topic) {
        return in_array($topic,karpovka_review_topics($review),true);
    }));
}

function karpovka_review_value($row, $keys, $default = '') {
    foreach ($keys as $key) {
        $value = $row;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) { $value = null; break; }
            $value = $value[$part];
        }
        if (is_scalar($value) && (string)$value !== '') return (string)$value;
    }
    return $default;
}

function karpovka_review_photo_urls($value) {
    $urls = [];
    $walk = static function ($item, $allow_id = true) use (&$walk, &$urls) {
        if (is_array($item)) {
            foreach (['originalUrl','original_url','original','url','src','image_url','large','full','href'] as $key) {
                if (!isset($item[$key])) continue;
                $before = count($urls); $walk($item[$key], false);
                if (count($urls) > $before) return;
            }
            foreach ($item as $key=>$child) $walk($child, is_int($key));
            return;
        }
        if (is_int($item) && $item > 0 && $allow_id) { $item = wp_get_attachment_image_url($item, 'large'); }
        if (!is_string($item)) return;
        foreach (preg_split('/\R/u', $item) as $line) {
            $url = esc_url_raw(trim($line), ['http','https']);
            if (preg_match('~^https?://~i', $url)) $urls[] = $url;
        }
    };
    $walk($value);
    return array_values(array_unique($urls));
}

function karpovka_normalize_review($row) {
    if (!is_array($row)) return null;
    $name = sanitize_text_field(karpovka_review_value($row, ['name','author.name','author.displayName','user.name','author_name','reviewer.displayName','author','Имя','Автор']));
    $text = wp_kses_post(karpovka_review_value($row, ['text.text','text','review_text','reviewText','comment','content','description','Текст','Отзыв']));
    $date = sanitize_text_field(karpovka_review_value($row, ['date','published_at','publishTime','date_created','reviewDate','relative_time_description','Дата']));
    if (ctype_digit($date) && strlen($date) >= 10) $date = wp_date('d.m.Y', (int)(strlen($date) > 10 ? (float)$date / 1000 : (int)$date));
    $rating = karpovka_review_value($row, ['stars','rating.value','rating','star_count','score','Оценка'], '5');
    $stars = max(1, min(5, (int)round(is_numeric($rating) ? (float)$rating : 5)));
    $photos = [];
    foreach (['photos','images','pictures','attachments','photo','Фото','Фотографии'] as $key) {
        if (isset($row[$key])) $photos = array_merge($photos, karpovka_review_photo_urls($row[$key]));
    }
    $photos = array_values(array_unique($photos));
    $avatar = karpovka_review_value($row, ['avatar','author.avatar','author.photoUrl','user.avatar','reviewer.profilePhotoUrl','profile_photo_url']);
    $avatar = karpovka_review_photo_urls($avatar)[0] ?? '';
    $source = sanitize_text_field(karpovka_review_value($row, ['source','platform','Источник']));
    $url = karpovka_review_photo_urls(karpovka_review_value($row, ['url','review_url','source_url']))[0] ?? '';
    $topics = karpovka_review_topics(array_merge($row,['text'=>$text]));
    if (!$name && !$text && !$photos) return null;
    $review = compact('name','text','date','stars','photos','avatar','source','url','topics');
    if (!empty($row['_kp_hidden'])) $review['_kp_hidden'] = 1;
    return $review;
}

function karpovka_review_display_text($text) {
    return wp_kses($text, [
        'p'=>[], 'br'=>[], 'strong'=>[], 'em'=>[], 'b'=>[], 'i'=>[],
        'ul'=>[], 'ol'=>[], 'li'=>[], 'a'=>['href'=>true,'title'=>true],
    ]);
}

function karpovka_parse_reviews_json($json) {
    if (!is_string($json) || strlen($json) > 5242880) return new WP_Error('reviews_size', 'Размер JSON не должен превышать 5 МБ.');
    $decoded = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $json), true, 64);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) return new WP_Error('reviews_json', 'Не удалось прочитать JSON: проверьте синтаксис файла.');
    $rows = null;
    foreach ([$decoded['reviews'] ?? null, $decoded['items'] ?? null, $decoded['data']['reviews'] ?? null, $decoded['data']['items'] ?? null, $decoded['result']['reviews'] ?? null, $decoded['results'] ?? null, $decoded['data'] ?? null] as $candidate) {
        if (is_array($candidate)) { $rows = $candidate; break; }
    }
    if ($rows === null && (isset($decoded[0]) || $decoded === [])) $rows = $decoded;
    if ($rows === null && (isset($decoded['text']) || isset($decoded['review_text']))) $rows = [$decoded];
    if ($rows === null) return new WP_Error('reviews_structure', 'Ожидается массив отзывов или объект с массивом reviews либо items. Пример формата приведён в секции.');
    $items = []; $skipped = 0;
    foreach ($rows as $row) {
        $review = karpovka_normalize_review($row);
        if ($review) $items[] = $review; else ++$skipped;
    }
    if (!$items && $rows) return new WP_Error('reviews_empty', 'В файле не найдены отзывы с текстом, автором или фотографиями. Текущие отзывы не изменены.');
    return ['items'=>$items, 'skipped'=>$skipped];
}

function karpovka_get_page_reviews($id) {
    if (metadata_exists('post', $id, 'karpovka_page_reviews')) {
        $saved = get_post_meta($id, 'karpovka_page_reviews', true);
        if (!is_array($saved)) return ['items'=>[]];
        $saved['items'] = array_values(array_filter(array_map('karpovka_normalize_review',is_array($saved['items'] ?? null) ? $saved['items'] : [])));
        return $saved;
    }
    $legacy = get_post_meta($id, 'reviews_list', true);
    if (get_page_template_slug($id) === 'reviews.php' && is_array($legacy)) {
        $rows = $legacy['reviews'] ?? [];
        $settings = ['eyebrow'=>$legacy['eyebrow'] ?? '', 'title'=>$legacy['title'] ?? 'Отзывы', 'gold'=>'', 'subtitle'=>''];
    } else {
        $rows = get_post_meta($id, 'spa_reviews_items', true);
        $settings = [];
        foreach (['eyebrow','title','gold','subtitle'] as $key) $settings[$key] = get_post_meta($id, 'spa_reviews_'.$key, true);
        $settings['title'] = karpovka_meta_default($id, 'spa_reviews_title', $settings['title'], 'Отзывы наших');
        $settings['gold'] = karpovka_meta_default($id, 'spa_reviews_gold', $settings['gold'], 'гостей');
    }
    $settings['items'] = [];
    foreach (is_array($rows) ? $rows : [] as $row) {
        $review = karpovka_normalize_review($row);
        if ($review) $settings['items'][] = $review;
    }
    return $settings;
}

function karpovka_page_reviews_box($post) {
    $v = karpovka_get_page_reviews($post->ID);
    wp_nonce_field('karpovka_save_page_reviews', 'karpovka_page_reviews_nonce');
    wp_enqueue_script('karpovka-reviews-admin', get_template_directory_uri().'/assets/js/page-reviews-admin.js', [], karpovka_asset_version(get_template_directory().'/assets/js/page-reviews-admin.js'), true);
    wp_localize_script('karpovka-reviews-admin','karpovkaReviewTopics',karpovka_review_topic_labels());
    ?>
    <div data-page-reviews-editor data-post-id="<?php echo (int)$post->ID; ?>" data-import-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-import-nonce="<?php echo esc_attr(wp_create_nonce('karpovka_import_page_reviews')); ?>">
    <p>Отзывы относятся только к этой странице. На сайте — сетка: сначала 6, далее «Показать ещё» по 6 и переход по страницам.</p>
    <?php foreach (['eyebrow'=>'Надзаголовок','title'=>'Заголовок','gold'=>'Золотая часть заголовка','subtitle'=>'Подзаголовок'] as $key=>$label) : ?>
    <p><label><strong><?php echo esc_html($label); ?></strong><br><input class="widefat" name="karpovka_reviews_heading[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($v[$key] ?? ''); ?>"></label></p>
    <?php endforeach; ?>
    <fieldset style="padding:16px;border:1px solid #c3c4c7;margin:16px 0">
     <legend><strong>Импорт отзывов из JSON</strong></legend>
     <label>Файл JSON (до 5 МБ) <input type="file" accept=".json,application/json" data-reviews-file></label>
     <label>Режим <select data-reviews-import-mode><option value="append">Добавить к текущим без дублей</option><option value="replace">Заменить текущий список</option></select></label>
     <p data-reviews-import-status role="status">После импорта проверьте отзывы и нажмите «Обновить» страницу.</p>
     <details><summary>Формат JSON</summary><pre style="white-space:pre-wrap">{"reviews":[{"name":"Имя автора","stars":5,"date":"05.11.2026","text":"Текст отзыва","source":"Яндекс"}]}</pre>
     <p>Также распознаются author.name, author_name, rating, review_text и другие распространённые поля. Отзывы выводятся без фотографий. Файл не привязывается к другим страницам.</p></details>
    </fieldset>
    <textarea name="karpovka_reviews_json" data-reviews-json hidden><?php echo esc_textarea(wp_json_encode($v['items'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?></textarea>
    <div data-reviews-admin-list></div>
    <p><button type="button" class="button" data-reviews-admin-prev>Назад</button> <span data-reviews-admin-count></span> <button type="button" class="button" data-reviews-admin-next>Далее</button> <button type="button" class="button button-primary" data-reviews-admin-add>Добавить отзыв</button></p>
    </div>
    <?php
}

function karpovka_page_reviews_slice($items, $page) {
    $total = count($items);
    $pages = max(1, (int)ceil($total / 6));
    $page = max(1, min($pages, (int)$page));
    $offset = ($page - 1) * 6;
    return ['page'=>$page, 'pages'=>$pages, 'total'=>$total, 'start'=>$total ? $offset + 1 : 0,
        'end'=>min($total, $offset + 6), 'items'=>array_slice($items, $offset, 6)];
}

add_action('wp_ajax_karpovka_import_page_reviews', function () {
    if (!check_ajax_referer('karpovka_import_page_reviews', 'nonce', false)) wp_send_json_error(['message'=>'Обновите страницу редактора.'], 403);
    $id = absint($_POST['post_id'] ?? 0);
    if (!$id || !current_user_can('edit_post', $id) || karpovka_reviews_is_home($id)) wp_send_json_error(['message'=>'Импорт доступен в редакторе внутренних страниц.'], 403);
    $json = isset($_POST['json']) && is_string($_POST['json']) ? wp_unslash($_POST['json']) : '';
    $result = karpovka_parse_reviews_json($json);
    if (is_wp_error($result)) wp_send_json_error(['message'=>$result->get_error_message()], 400);
    wp_send_json_success($result);
});

add_action('save_post', function ($id) {
    if (!isset($_POST['karpovka_page_reviews_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['karpovka_page_reviews_nonce'])), 'karpovka_save_page_reviews')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE || wp_is_post_revision($id) || !current_user_can('edit_post',$id) || karpovka_reviews_is_home($id)) return;
    if (!isset($_POST['karpovka_reviews_json']) || !is_string($_POST['karpovka_reviews_json'])) return;
    $parsed = karpovka_parse_reviews_json(wp_unslash($_POST['karpovka_reviews_json']));
    if (is_wp_error($parsed)) {
        set_transient('karpovka_reviews_error_'.get_current_user_id(), $parsed->get_error_message(), 120);
        return;
    }
    $heading = isset($_POST['karpovka_reviews_heading']) && is_array($_POST['karpovka_reviews_heading']) ? wp_unslash($_POST['karpovka_reviews_heading']) : [];
    $saved = ['items'=>$parsed['items']];
    foreach (['eyebrow','title','gold','subtitle'] as $key) $saved[$key] = isset($heading[$key]) && is_scalar($heading[$key]) ? ($key === 'title' ? wp_kses_post($heading[$key]) : sanitize_text_field($heading[$key])) : '';
    if (!metadata_exists('post', $id, '_karpovka_reviews_before_grid')) update_post_meta($id, '_karpovka_reviews_before_grid', wp_slash(karpovka_get_page_reviews($id)));
    update_post_meta($id, 'karpovka_page_reviews', wp_slash($saved));
});

add_action('admin_notices', function () {
    $key = 'karpovka_reviews_error_'.get_current_user_id();
    $error = get_transient($key);
    if ($error) { echo '<div class="notice notice-error"><p>Отзывы не сохранены: '.esc_html($error).'</p></div>'; delete_transient($key); }
});

add_action('wp_enqueue_scripts', function () {
    if (is_front_page()) return;
    $base = get_template_directory();
    wp_enqueue_style('karpovka-page-reviews', get_template_directory_uri().'/assets/css/page-reviews.css', ['amedia-custom-style'], karpovka_asset_version($base.'/assets/css/page-reviews.css'));
    wp_enqueue_script('karpovka-page-reviews', get_template_directory_uri().'/assets/js/page-reviews.js', [], karpovka_asset_version($base.'/assets/js/page-reviews.js'), true);
});
