<?php
if (!defined('ABSPATH')) exit;

function karpovka_certificate_number($id) {
    $id = absint($id);
    if (!$id) return '';
    $saved = get_post_meta($id, '_certificate_number', true);
    if (is_string($saved) && $saved !== '') return $saved;
    // ID записи уникален в базе WordPress: отдельный счётчик и блокировки не нужны.
    $number = sprintf('K-%08d', $id);
    add_post_meta($id, '_certificate_number', $number, true);
    return $number;
}

function karpovka_certificate_reserve_number($page_id) {
    $rate_key = 'kr_cert_reserve_'.hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '').wp_salt());
    $count = (int)get_transient($rate_key);
    if ($count >= 10) wp_send_json_error(['message'=>'Слишком много попыток оформления. Попробуйте позднее.'], 429);
    $token = wp_generate_password(48, false, false);
    $expires = time() + 1800;
    $id = wp_insert_post([
        'post_type'=>'certificate_request', 'post_status'=>'auto-draft', 'post_title'=>'Подготовка сертификата',
        'meta_input'=>['_certificate_reservation'=>['hash'=>hash('sha256',$token),'page_id'=>$page_id,'expires'=>$expires]],
    ], true);
    if (is_wp_error($id) || !$id) wp_send_json_error(['message'=>'Не удалось присвоить номер сертификата. Попробуйте ещё раз.'], 500);
    set_transient($rate_key, $count + 1, 3600);
    wp_send_json_success(['reservation'=>['id'=>(int)$id,'token'=>$token,'number'=>karpovka_certificate_number($id),'expires'=>$expires]]);
}

function karpovka_certificate_reservation_valid($id, $token, $page_id) {
    $data = get_post_meta($id, '_certificate_reservation', true);
    return $id && is_array($data) && get_post_type($id) === 'certificate_request' &&
        (int)($data['page_id'] ?? 0) === $page_id && (int)($data['expires'] ?? 0) >= time() &&
        is_string($data['hash'] ?? null) && hash_equals($data['hash'], hash('sha256',$token));
}

function karpovka_validate_certificate_artwork($file) {
    if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        !is_string($file['tmp_name'] ?? null) || !is_file($file['tmp_name'])) {
        return new WP_Error('certificate_artwork', 'Не удалось получить изображение сертификата. Повторите отправку заявки.');
    }
    $size = filesize($file['tmp_name']);
    if (!$size || $size > karpovka_certificate_upload_limit()) return new WP_Error('certificate_artwork_size', 'Изображение сертификата слишком большое. Выберите другой фон.');
    $dimensions = wp_getimagesize($file['tmp_name']);
    if (wp_get_image_mime($file['tmp_name']) !== 'image/png' || !$dimensions ||
        $dimensions[0] < 300 || $dimensions[1] < 150 || $dimensions[0] > 4096 || $dimensions[1] > 8192 ||
        $dimensions[0] * $dimensions[1] > 16000000) {
        return new WP_Error('certificate_artwork_format', 'Не удалось прочитать изображение сертификата. Обновите страницу и повторите отправку.');
    }
    $file['name'] = 'certificate-preview-'.wp_generate_password(32, false, false).'.png';
    $file['type'] = 'image/png';
    $file['size'] = $size;
    return $file;
}

function karpovka_certificate_rows_from_text($text) {
    $rows = [];
    $labels = ['Номер сертификата','Сумма','Дизайн','Фон','Оформление текста','Получатель','Пожелание','Срок действия на сертификате',
        'Дата создания','Срок действия после оформления','Заказчик','Телефон','Почта','Предпочтительный способ связи',
        'Согласие на обработку персональных данных','От кого'];
    foreach (preg_split('/\R/u', (string)$text) as $line) {
        if (trim($line) === '') continue;
        // Пожелания могут содержать переносы строк — это продолжение предыдущего поля.
        $parts = explode(':', $line, 2);
        if (count($parts) === 2 && in_array(trim($parts[0]), $labels, true)) {
            $rows[] = ['label'=>trim($parts[0]), 'value'=>trim($parts[1])];
        } elseif ($rows) {
            $rows[count($rows)-1]['value'] .= "\n".$line;
        } else $rows[] = ['label'=>'Информация', 'value'=>$line];
    }
    return $rows;
}

function karpovka_certificate_artwork_url($id, $download = false) {
    return wp_nonce_url(add_query_arg(['action'=>'karpovka_certificate_image', 'request_id'=>(int)$id,
        'download'=>$download ? '1' : '0'], admin_url('admin-post.php')), 'karpovka_certificate_image_'.$id);
}

function karpovka_certificate_details_box($post) {
    $rows = get_post_meta($post->ID, '_certificate_order_rows', true);
    if (!is_array($rows)) $rows = karpovka_certificate_rows_from_text($post->post_content);
    $rows = array_values(array_filter($rows, static function ($row) { return is_array($row) && ($row['label'] ?? '') !== 'Номер сертификата'; }));
    array_unshift($rows, ['label'=>'Номер сертификата', 'value'=>karpovka_certificate_number($post->ID)]);
    echo '<table class="widefat striped"><tbody>';
    foreach ($rows as $row) {
        if (!is_array($row)) continue;
        echo '<tr><th style="width:240px">'.esc_html($row['label'] ?? '').'</th><td style="white-space:pre-wrap;overflow-wrap:anywhere">'.esc_html(($row['value'] ?? '') !== '' ? $row['value'] : '—').'</td></tr>';
    }
    echo '</tbody></table>';
    $image = get_post_meta($post->ID, '_certificate_artwork', true);
    echo '<h3>Изображение сертификата</h3>';
    if (is_array($image) && !empty($image['file'])) {
        echo '<p><a href="'.esc_url(karpovka_certificate_artwork_url($post->ID)).'" target="_blank" rel="noopener" title="Открыть в полном размере"><img src="'.esc_url(karpovka_certificate_artwork_url($post->ID)).'" alt="Оформление сертификата из заявки" style="display:block;width:100%;max-width:560px;height:auto"></a></p>';
        echo '<p><a class="button button-primary" href="'.esc_url(karpovka_certificate_artwork_url($post->ID, true)).'">Скачать сертификат PNG</a></p>';
    } else {
        $error = get_post_meta($post->ID, '_certificate_artwork_error', true);
        if ($error) echo '<div class="notice notice-warning inline"><p>Заявка сохранена полностью, но браузер не подготовил изображение сертификата. Причина: '.esc_html($error).'</p></div>';
        else echo '<p>У этой заявки изображение не сохранено.</p>';
    }
}

add_action('add_meta_boxes', function () {
    add_meta_box('certificate_order_details', 'Данные сертификата и заказчика', 'karpovka_certificate_details_box', 'certificate_request', 'normal', 'high');
});

function karpovka_certificate_artwork_path($image) {
    if (!is_array($image) || !is_string($image['file'] ?? null) || !is_file($image['file'])) return false;
    $uploads = wp_upload_dir();
    $base = realpath($uploads['basedir']);
    $file = realpath($image['file']);
    if (!$base || !$file || !str_starts_with(wp_normalize_path($file), trailingslashit(wp_normalize_path($base))) ||
        strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'png' || !is_readable($file)) return false;
    return $file;
}

add_action('admin_post_karpovka_certificate_image', function () {
    $id = absint($_GET['request_id'] ?? 0);
    if (get_post_type($id) !== 'certificate_request' || !current_user_can('read_post', $id)) wp_die('Нет доступа к изображению сертификата.', '', ['response'=>403]);
    check_admin_referer('karpovka_certificate_image_'.$id);
    $path = karpovka_certificate_artwork_path(get_post_meta($id, '_certificate_artwork', true));
    if (!$path) wp_die('Изображение не найдено.', '', ['response'=>404]);
    nocache_headers();
    header('Content-Type: image/png');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: '.filesize($path));
    header('Content-Disposition: '.(($_GET['download'] ?? '') === '1' ? 'attachment' : 'inline').'; filename="certificate-'.sanitize_file_name(karpovka_certificate_number($id)).'.png"');
    readfile($path);
    exit;
});
