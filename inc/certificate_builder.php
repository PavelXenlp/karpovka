<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/certificate_artwork.php';
require_once __DIR__.'/submission_notifications.php';
require_once __DIR__.'/form_consent.php';

function karpovka_certificate_defaults() {
    return [
        'eyebrow'=>'Подарок с заботой', 'title'=>'Подарочный <em>сертификат</em>',
        'lead'=>'Подарите время для отдыха. Выберите оформление, сумму и тёплые слова — мы поможем оформить персональный сертификат «Карповки».',
        'amounts'=>'5000, 10000, 15000, 25000', 'min_amount'=>1000, 'max_amount'=>100000,
        'wishes'=>"С днём рождения! Пусть впереди будет больше тёплых встреч и счастливых моментов.\nПодарок для тебя — время замедлиться, отдохнуть и побыть ближе к природе.\nДля вас двоих — тёплые воспоминания и маленькое путешествие вдали от суеты.\nСпасибо за всё! Пусть этот отдых подарит новые силы и хорошее настроение.",
        'designs'=>'', 'button'=>'Оформить сертификат',
        'note'=>'После заявки администратор свяжется с вами, подтвердит условия использования и подскажет порядок оплаты и получения сертификата.',
        'notification_email'=>'', 'validity_months'=>12,
    ];
}

function karpovka_certificate_settings($id) {
    $saved = get_post_meta($id, 'karpovka_certificate_builder', true);
    $settings=array_merge(karpovka_certificate_defaults(), is_array($saved) ? $saved : []);
    $settings['validity_months']=karpovka_certificate_validity_months($settings);
    return $settings;
}

function karpovka_certificate_designs($settings) {
    $designs = [];
    foreach (preg_split('/\R/u', $settings['designs']) as $line) {
        $parts = array_map('trim', explode('|', $line, 4));
        if (count($parts) !== 4) continue;
        [$id, $title, $category, $url] = $parts;
        $title = $title ?: 'Оформление сертификата';
        $id = sanitize_key($id);
        $url = esc_url_raw($url, ['http', 'https']);
        // Не показываем карточки с отсутствующими файлами из папки текущей темы.
        $asset_base = get_template_directory_uri().'/assets/';
        if (function_exists('get_template_directory') && str_starts_with($url, $asset_base)) {
            $asset_path = get_template_directory().'/assets/'.rawurldecode(substr($url, strlen($asset_base)));
            if (!is_file($asset_path)) continue;
        }
        if ($id && $id !== '__custom' && $title && $url) $designs[$id] = compact('id', 'title', 'category', 'url');
    }
    return $designs;
}

function karpovka_certificate_builder_box($post) {
    wp_nonce_field('karpovka_certificate_settings', 'karpovka_certificate_nonce');
    wp_enqueue_media();
    wp_enqueue_script('karpovka-certificate-admin', get_template_directory_uri().'/assets/js/certificate-admin.js', ['media-views'], karpovka_asset_version(get_template_directory().'/assets/js/certificate-admin.js'), true);
    $v = karpovka_certificate_settings($post->ID);
    $fields = [
        'eyebrow'=>['Надзаголовок',2], 'title'=>['Заголовок (золотую часть оберните в <em>)',2],
        'lead'=>['Описание',3], 'amounts'=>['Суммы быстрого выбора через запятую, в рублях',2],
        'min_amount'=>['Минимальная сумма',1], 'max_amount'=>['Максимальная сумма',1],
        'wishes'=>['Готовые пожелания — каждое с новой строки',6],
        'designs'=>['Фоны сертификата — добавляйте изображения из медиатеки кнопками ниже',12],
        'button'=>['Текст кнопки оформления',1], 'note'=>['Условия под кнопкой',3],
    ];
    echo '<p>Все заявки сохраняются в меню «Заявки на сертификаты». Фоны добавляются через кнопку «Добавить изображения из медиатеки» и выводятся на сайте в порядке карточек. Пользователь также может загрузить свою фотографию. Указанные лимиты суммы и номиналы можно изменить.</p>';
    echo '<p>Почта для заявок на сертификаты задаётся в разделе <a href="'.esc_url(admin_url('options-general.php?page=karpovka-notifications')).'">Настройки → Уведомления с сайта</a>.</p>';
    foreach ($fields as $key => [$label, $rows]) {
        echo '<p><label><strong>'.esc_html($label).'</strong><br><textarea '.($key === 'designs' ? 'data-certificate-designs-editor ' : '').'style="width:100%" rows="'.(int)$rows.'" name="karpovka_certificate_builder['.esc_attr($key).']">'.esc_textarea($v[$key]).'</textarea></label></p>';
    }
    $months=karpovka_certificate_validity_months($v);
    echo '<p><strong>Срок действия после оформления сертификата</strong></p><p><label>Лет <input type="number" min="0" max="10" step="1" name="karpovka_certificate_builder[validity_years]" value="'.intdiv($months,12).'" style="width:80px"></label> <label>Месяцев <input type="number" min="0" max="11" step="1" name="karpovka_certificate_builder[validity_extra_months]" value="'.($months%12).'" style="width:80px"></label></p>';
    echo '<p>По умолчанию — 12 месяцев. Максимум — 10 лет. Общий срок должен быть больше нуля. Новая настройка применяется только к новым заявкам: сохранённые даты ранее оформленных сертификатов не пересчитываются.</p>';
}

add_action('save_post_page', function ($id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE || wp_is_post_revision($id)) return;
    if (!current_user_can('edit_post', $id) || !isset($_POST['karpovka_certificate_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['karpovka_certificate_nonce'])), 'karpovka_certificate_settings')) return;
    $raw = wp_unslash($_POST['karpovka_certificate_builder'] ?? []);
    if (!is_array($raw)) return;
    $clean = [];
    foreach (karpovka_certificate_defaults() as $key => $default) {
        $value = $raw[$key] ?? $default;
        if (!is_scalar($value)) $value = $default;
        $clean[$key] = in_array($key, ['title','lead','note'], true) ? wp_kses_post($value) : sanitize_textarea_field($value);
    }
    $clean['min_amount'] = max(1, absint($clean['min_amount']));
    $clean['max_amount'] = max($clean['min_amount'], absint($clean['max_amount']));
    $clean['notification_email'] = sanitize_email($clean['notification_email']);
    if (isset($raw['validity_years']) || isset($raw['validity_extra_months'])) {
        $years=is_scalar($raw['validity_years'] ?? null)?(int)$raw['validity_years']:0;
        $extra=is_scalar($raw['validity_extra_months'] ?? null)?(int)$raw['validity_extra_months']:0;
        $total=max(0,min(10,$years))*12+max(0,min(11,$extra));
        $clean['validity_months']=$total>0?min(120,$total):karpovka_certificate_settings($id)['validity_months'];
    }
    $clean['validity_months']=karpovka_certificate_validity_months($clean);
    update_post_meta($id, 'karpovka_certificate_builder', $clean);
});

add_action('wp_enqueue_scripts', function () {
    if (!is_page_template('gift-page.php')) return;
    $base = get_template_directory();
    wp_enqueue_style('karpovka-certificates', get_template_directory_uri().'/assets/css/certificate-builder.css', ['amedia-custom-style'], karpovka_asset_version($base.'/assets/css/certificate-builder.css'));
    // Библиотека снимка и обработчик изображения включены в этот файл.
    wp_enqueue_script('karpovka-certificates', get_template_directory_uri().'/assets/js/certificate-builder.js', [], karpovka_asset_version($base.'/assets/js/certificate-builder.js'), true);
    wp_localize_script('karpovka-certificates', 'karpovkaCertificates', ['url'=>admin_url('admin-ajax.php'), 'nonce'=>wp_create_nonce('karpovka_certificate_order'),
        'maxPostBytes'=>function_exists('wp_convert_hr_to_bytes') ? wp_convert_hr_to_bytes(ini_get('post_max_size')) : 0]);
});

add_action('init', function () {
    register_post_type('certificate_request', [
        'labels'=>['name'=>'Заявки на сертификаты','singular_name'=>'Заявка на сертификат'],
        'show_in_menu'=>'edit.php?post_type=karpovka_request',
        'public'=>false, 'show_ui'=>true, 'show_in_rest'=>false, 'menu_icon'=>'dashicons-tickets-alt',
        'supports'=>['title'], 'capability_type'=>'post', 'capabilities'=>function_exists('karpovka_submission_capabilities') ? karpovka_submission_capabilities() : ['create_posts'=>'do_not_allow'], 'map_meta_cap'=>true,
    ]);
});

function karpovka_certificate_validity_months($settings) {
    $months=is_scalar($settings['validity_months'] ?? null)?(int)$settings['validity_months']:12;
    return $months>0?min(120,$months):12;
}
function karpovka_certificate_period_text($months) {
    $last=$months%10;$last_two=$months%100;
    $word=$last_two>=11&&$last_two<=14?'месяцев':($last===1?'месяц':($last>=2&&$last<=4?'месяца':'месяцев'));
    return $months.' '.$word;
}
function karpovka_certificate_validity_snapshot($settings,$today=null) {
    $created=$today instanceof DateTimeImmutable?$today:current_datetime();
    $months=karpovka_certificate_validity_months($settings);
    return ['version'=>2,'created_date'=>$created->format('Y-m-d'),'months'=>$months,'starts_at'=>'issue',
        'text'=>'Дата создания: '.$created->format('d.m.Y').'. Срок действия — '.karpovka_certificate_period_text($months).' с момента оформления.'];
}
function karpovka_certificate_validity_text($settings) {
    return karpovka_certificate_validity_snapshot($settings)['text'];
}

function karpovka_certificate_upload_limit() {
    $server_limit = function_exists('wp_max_upload_size') ? wp_max_upload_size() : 8388608;
    return min(8388608, $server_limit);
}

function karpovka_validate_certificate_background($file) {
    if (!is_array($file) || !isset($file['error']) || (int)$file['error'] !== UPLOAD_ERR_OK || !isset($file['tmp_name']) || !is_string($file['tmp_name']) || !is_file($file['tmp_name'])) {
        return new WP_Error('certificate_upload', 'Не удалось загрузить фотографию. Выберите файл ещё раз.');
    }
    $size = filesize($file['tmp_name']);
    if (!$size || $size > karpovka_certificate_upload_limit()) return new WP_Error('certificate_size', 'Изображение слишком большое. Выберите файл меньшего размера.');
    $mime = wp_get_image_mime($file['tmp_name']);
    $extensions = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    if (!isset($extensions[$mime])) return new WP_Error('certificate_type', 'Поддерживаются только изображения JPG, PNG и WebP.');
    $dimensions = wp_getimagesize($file['tmp_name']);
    if (!$dimensions || $dimensions[0] < 1 || $dimensions[1] < 1 || $dimensions[0] > 10000 || $dimensions[1] > 10000 || $dimensions[0] * $dimensions[1] > 40000000) {
        return new WP_Error('certificate_dimensions', 'Не удалось прочитать изображение или его разрешение слишком большое. Выберите другое фото.');
    }
    $file['name'] = 'certificate-'.wp_generate_password(24, false, false).'.'.$extensions[$mime];
    $file['type'] = $mime;
    $file['size'] = $size;
    return $file;
}

function karpovka_certificate_order() {
    if (!check_ajax_referer('karpovka_certificate_order', 'nonce', false)) wp_send_json_error(['message'=>'Обновите страницу и попробуйте ещё раз.'], 403);
    $raw = wp_unslash($_POST);
    $consent_check=karpovka_validate_form_consent($raw,'certificate');
    if (is_wp_error($consent_check)) wp_send_json_error(array_merge(['message'=>$consent_check->get_error_message()],(array)$consent_check->get_error_data()),400);
    $page_id = absint($raw['page_id'] ?? 0);
    if (get_page_template_slug($page_id) !== 'gift-page.php' || get_post_status($page_id) !== 'publish') wp_send_json_error(['message'=>'Страница сертификатов недоступна.'], 400);
    $v = karpovka_certificate_settings($page_id);
    $designs = karpovka_certificate_designs($v);
    $get = static function ($key) use ($raw) { return isset($raw[$key]) && is_scalar($raw[$key]) ? sanitize_text_field($raw[$key]) : ''; };
    $design = $get('design'); $amount_raw = $get('amount'); $amount = (int)$amount_raw;
    $phone = preg_replace('/\D/', '', $get('phone'));
    if (strlen($phone)===11 && $phone[0]==='8') $phone='7'.substr($phone,1);
    $email = sanitize_email($get('email'));
    $contact = $get('contact');
    $layout = $get('text_layout') ?: 'center';
    $layout_names = ['center'=>'Номинал по центру', 'personal'=>'Личное поздравление', 'greeting'=>'Готовое пожелание'];
    $field_errors=[];
    if (mb_strlen($get('name'))<2 || mb_strlen($get('name'))>100) $field_errors['name']='Укажите имя от 2 до 100 символов.';
    if (!preg_match('/^7\d{10}$/D',$phone)) $field_errors['phone']='Введите телефон полностью: +7 (000) 000 00 00.';
    if (($get('email')!=='' && !is_email($get('email'))) || ($contact==='email' && !is_email($email))) $field_errors['email']='Укажите корректный адрес электронной почты.';
    if (!preg_match('/^\d+$/D',$amount_raw) || $amount<(int)$v['min_amount'] || $amount>(int)$v['max_amount']) $field_errors['amount']='Укажите сумму в допустимом диапазоне.';
    if ($field_errors) wp_send_json_error(['message'=>reset($field_errors),'fields'=>$field_errors],400);
    if (!isset($layout_names[$layout])) wp_send_json_error(['message'=>'Выберите оформление текста сертификата.'], 400);
    $options = [];
    foreach (['recipient','wish','validity'] as $option) {
        $flag = $get('show_'.$option);
        if (!in_array($flag, ['', '0', '1'], true)) wp_send_json_error(['message'=>'Проверьте параметры оформления сертификата.'], 400);
        $options[$option] = $flag === '1';
    }
    $options['validity'] = true;
    $custom_background = $design === '__custom';
    if ($get('website') !== '' || (!$custom_background && !isset($designs[$design])) || !preg_match('/^\d+$/', $amount_raw) || $amount < (int)$v['min_amount'] || $amount > (int)$v['max_amount'] || !preg_match('/^7\d{10}$/', $phone) || !$get('name') || $get('consent') !== '1' || !in_array($contact, ['phone','email'], true) || ($get('email') !== '' && !is_email($get('email'))) || ($contact === 'email' && !is_email($email))) {
        wp_send_json_error(['message'=>'Проверьте сумму, имя, телефон и согласие на обработку данных. Для связи по почте укажите корректный e-mail.'], 400);
    }
    $wish = isset($raw['wish']) && is_scalar($raw['wish']) ? sanitize_textarea_field($raw['wish']) : '';
    if (mb_strlen($wish) > 350 || mb_strlen($get('recipient')) > 80 || mb_strlen($get('name')) > 100) wp_send_json_error(['message'=>'Сократите пожелание до 350 символов, имя получателя — до 80 символов.'], 400);
    $reserved_id = absint($get('reserved_id'));
    if ($reserved_id) {
        if (!karpovka_certificate_reservation_valid($reserved_id, $get('reserved_token'), $page_id) ||
            $get('render_certificate_number') !== karpovka_certificate_number($reserved_id)) {
            wp_send_json_error(['message'=>'Не удалось подтвердить номер сертификата. Обновите страницу и повторите оформление.'], 409);
        }
        if (get_post_meta($reserved_id, '_certificate_submitted', true)) {
            wp_send_json_success(['message'=>'Заявка на сертификат '.karpovka_certificate_number($reserved_id).' уже принята. Администратор свяжется с вами.', 'certificate_number'=>karpovka_certificate_number($reserved_id)]);
        }
        if (get_post_status($reserved_id) !== 'auto-draft') wp_send_json_error(['message'=>'Номер сертификата недоступен. Повторите оформление.'], 409);
    }
    $rate_key = 'kr_cert_'.hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . wp_salt());
    if (get_transient($rate_key)) wp_send_json_error(['message'=>'Пожалуйста, подождите минуту перед повторной заявкой.'], 429);
    if ($get('reserve_number') === '1') karpovka_certificate_reserve_number($page_id);
    if ($get('artwork_version') === '2' && !$reserved_id) wp_send_json_error(['message'=>'Сначала необходимо присвоить номер сертификата. Повторите оформление.'], 409);
    $artwork = null;
    $artwork_file = null;
    $validity = karpovka_certificate_validity_snapshot($v);
    if (in_array($get('artwork_version'), ['1','2'], true) || isset($_FILES['certificate_artwork'])) {
        $artwork_file = karpovka_validate_certificate_artwork($_FILES['certificate_artwork'] ?? null);
        if (is_wp_error($artwork_file)) wp_send_json_error(['message'=>$artwork_file->get_error_message()], 400);
        if ($get('render_created_date') !== $validity['created_date'] || (int)$get('render_validity_months') !== $validity['months']) {
            wp_send_json_error(['message'=>'Дата или условия сертификата обновились. Обновите страницу и оформите заявку ещё раз.'], 409);
        }
    }
    $uploaded = null;
    if ($custom_background) {
        $file = karpovka_validate_certificate_background($_FILES['custom_background'] ?? null);
        if (is_wp_error($file)) wp_send_json_error(['message'=>$file->get_error_message()], 400);
        if (!function_exists('wp_handle_upload')) require_once ABSPATH.'wp-admin/includes/file.php';
        $uploaded = wp_handle_upload($file, ['test_form'=>false, 'mimes'=>['jpg|jpeg'=>'image/jpeg', 'png'=>'image/png', 'webp'=>'image/webp']]);
        if (!empty($uploaded['error']) || empty($uploaded['url']) || empty($uploaded['file'])) wp_send_json_error(['message'=>'Не удалось сохранить фотографию. Попробуйте ещё раз или выберите готовый фон.'], 400);
    }
    if ($artwork_file) {
        if (!function_exists('wp_handle_upload')) require_once ABSPATH.'wp-admin/includes/file.php';
        $artwork = wp_handle_upload($artwork_file, ['test_form'=>false, 'mimes'=>['png'=>'image/png']]);
        if (!empty($artwork['error']) || empty($artwork['url']) || empty($artwork['file'])) {
            if ($uploaded) wp_delete_file($uploaded['file']);
            wp_send_json_error(['message'=>'Не удалось сохранить изображение сертификата. Повторите отправку заявки.'], 500);
        }
    }
    $background_title = $custom_background ? 'Фотография заказчика' : $designs[$design]['title'];
    $background_url = $custom_background ? $uploaded['url'] : $designs[$design]['url'];
    $values = [
        'Сумма'=>number_format($amount, 0, '.', ' ').' ₽', 'Дизайн'=>$background_title,
        'Фон'=>$background_url, 'Оформление текста'=>$layout_names[$layout],
        'Получатель'=>$options['recipient'] ? $get('recipient') : 'не показывать',
        'Пожелание'=>$options['wish'] ? $wish : 'не показывать',
        'Срок действия на сертификате'=>$options['validity'] ? $validity['text'] : 'не показывать',
        'Дата создания'=>$validity['created_date'], 'Срок действия после оформления'=>karpovka_certificate_period_text($validity['months']),
        'Заказчик'=>$get('name'), 'Телефон'=>'+'.$phone, 'Почта'=>$email,
        'Предпочтительный способ связи'=>$contact === 'email' ? 'Электронная почта' : 'Телефон',
        'Согласие на обработку персональных данных'=>'получено',
    ];
    $rows = []; $lines = [];
    foreach ($values as $label=>$value) { $rows[] = ['label'=>$label,'value'=>$value]; $lines[] = $label.': '.$value; }
    $text = implode("\n", $lines);
    $lock = $reserved_id ? 'kr_cert_finalize_'.$reserved_id : '';
    if ($lock && ($locked = get_option($lock)) && (int)$locked < time() - 120) delete_option($lock);
    if ($lock && !add_option($lock, time(), '', false)) {
        if ($uploaded) wp_delete_file($uploaded['file']);
        if ($artwork) wp_delete_file($artwork['file']);
        wp_send_json_error(['message'=>'Эта заявка уже сохраняется. Подождите и повторите отправку.'], 409);
    }
    // Повторная проверка под блокировкой: параллельный запрос мог уже завершить сохранение.
    if ($lock && get_post_meta($reserved_id, '_certificate_submitted', true)) {
        delete_option($lock);
        if ($uploaded) wp_delete_file($uploaded['file']);
        if ($artwork) wp_delete_file($artwork['file']);
        wp_send_json_success(['message'=>'Заявка на сертификат '.karpovka_certificate_number($reserved_id).' уже принята. Администратор свяжется с вами.', 'certificate_number'=>karpovka_certificate_number($reserved_id)]);
    }
    $request = wp_insert_post(wp_slash([
        'ID'=>$reserved_id,
        'post_type'=>'certificate_request', 'post_status'=>'private',
        'post_title'=>'Сертификат — '.$get('name').' — '.number_format($amount, 0, '.', ' ').' ₽', 'post_content'=>$text,
        'meta_input'=>['_site_source'=>get_permalink($page_id),'_site_page_id'=>$page_id,'_site_form_type'=>'Сертификат',
            '_certificate_validity_snapshot'=>$validity,'_site_consent'=>karpovka_consent_snapshot('certificate'),
            '_certificate_order_rows'=>$rows,
            '_certificate_artwork_status'=>$artwork ? 'saved' : ($get('artwork_version') === 'fallback' ? 'failed' : 'legacy'),
            '_certificate_artwork_error'=>$get('artwork_version') === 'fallback' ? mb_substr($get('artwork_error'), 0, 500) : '',
            '_site_fields'=>['name'=>$get('name'),'phone'=>'+'.$phone,'email'=>$email,'form_key'=>'certificate-builder',
                'request_subject'=>'Сертификат на '.number_format($amount,0,'.',' ').' ₽','request_section'=>'Конструктор сертификата']],
    ]), true);
    if (is_wp_error($request) || !$request) {
        if ($lock) delete_option($lock);
        if ($uploaded) wp_delete_file($uploaded['file']);
        if ($artwork) wp_delete_file($artwork['file']);
        wp_send_json_error(['message'=>'Не удалось сохранить заявку. Попробуйте ещё раз или свяжитесь с администратором.'], 500);
    }
    $number = karpovka_certificate_number($request);
    array_unshift($rows, ['label'=>'Номер сертификата', 'value'=>$number]);
    $text = 'Номер сертификата: '.$number."\n".$text;
    update_post_meta($request, '_certificate_order_rows', $rows);
    wp_update_post(wp_slash(['ID'=>$request,
        'post_title'=>'Сертификат '.$number.' — '.$get('name').' — '.number_format($amount,0,'.',' ').' ₽',
        'post_content'=>$text]));
    update_post_meta($request, '_certificate_background_url', $background_url);
    update_post_meta($request, '_certificate_presentation', ['layout'=>$layout, 'options'=>$options]);
    if ($artwork) update_post_meta($request, '_certificate_artwork', ['version'=>1, 'url'=>$artwork['url'], 'file'=>$artwork['file'], 'mime'=>'image/png']);
    if ($reserved_id) update_post_meta($request, '_certificate_submitted', '1');
    if ($lock) delete_option($lock);
    if (function_exists('karpovka_categorize_request')) karpovka_categorize_request($request,'certificate',['form_key'=>'certificate-builder','request_subject'=>'Сертификат на '.number_format($amount,0,'.',' ').' ₽'],$page_id);
    set_transient($rate_key, 1, MINUTE_IN_SECONDS);
    $attachment = $artwork ? karpovka_certificate_artwork_path($artwork) : false;
    karpovka_notify_saved_submission($request, 'certificate', 'Заявка на сертификат '.$number, $text, $attachment ? [$attachment] : []);
    $message = 'Заявка на сертификат '.$number.' принята. Администратор свяжется с вами для подтверждения и оформления сертификата.';
    if ($get('artwork_version') === 'fallback') $message .= ' Изображение подготовить не удалось, но выбранное оформление и все данные заявки сохранены.';
    wp_send_json_success(['message'=>$message,'certificate_number'=>$number]);
}
add_action('wp_ajax_karpovka_certificate_order', 'karpovka_certificate_order');
add_action('wp_ajax_nopriv_karpovka_certificate_order', 'karpovka_certificate_order');
