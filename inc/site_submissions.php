<?php
/** Приватный журнал обращений и отзывов посетителей. */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/submission_notifications.php';
require_once __DIR__.'/form_consent.php';

/** Пользователи админки могут читать/редактировать обращения; удаление — администраторы. */
function karpovka_submission_capabilities() {
    return array_fill_keys(['read','edit_posts','edit_others_posts','publish_posts','read_private_posts','edit_private_posts','edit_published_posts'],'read')
        + array_fill_keys(['delete_posts','delete_private_posts','delete_published_posts','delete_others_posts'],'manage_options')
        + ['edit_post'=>'edit_karpovka_submission','read_post'=>'read_karpovka_submission','delete_post'=>'delete_karpovka_submission','create_posts'=>'do_not_allow'];
}

add_action('init', function () {
    foreach (['karpovka_request'=>['Заявки','Заявка','dashicons-email-alt'], 'karpovka_site_review'=>['Отзывы с сайта','Отзыв с сайта','dashicons-star-filled']] as $type=>$labels) {
        register_post_type($type, [
            'labels'=>['name'=>$labels[0], 'singular_name'=>$labels[1], 'menu_name'=>$labels[0], 'all_items'=>$type==='karpovka_request'?'Все заявки':'Все отзывы с сайта', 'edit_item'=>'Просмотреть: '.$labels[1], 'search_items'=>'Поиск', 'not_found'=>'Записей пока нет'],
            'public'=>false, 'publicly_queryable'=>false, 'exclude_from_search'=>true,
            'show_ui'=>true, 'show_in_rest'=>false, 'show_in_menu'=>true, 'menu_icon'=>$labels[2],
            'supports'=>['title','editor'], 'map_meta_cap'=>true,
            'capabilities'=>karpovka_submission_capabilities(),
        ]);
    }
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_script('karpovka-booking-options',get_template_directory_uri().'/assets/js/booking-options.js',[],karpovka_asset_version(get_template_directory().'/assets/js/booking-options.js'),true);
    wp_enqueue_script('karpovka-site-submissions',get_template_directory_uri().'/assets/js/site-submissions.js',['karpovka-booking-options'],karpovka_asset_version(get_template_directory().'/assets/js/site-submissions.js'),true);
    wp_localize_script('karpovka-site-submissions','karpovkaSubmissions',[
        'url'=>admin_url('admin-ajax.php'), 'nonce'=>wp_create_nonce('karpovka_site_submission'),
        'pageId'=>get_queried_object_id(), 'pageTitle'=>get_the_title(get_queried_object_id()),
    ]);
});

function karpovka_submission_labels() {
    return ['name'=>'Имя','phone'=>'Телефон','email'=>'Электронная почта','checkin'=>'Заезд','checkout'=>'Выезд','date'=>'Даты',
        'guests'=>'Гости','rooms_count'=>'Количество номеров','house'=>'Объект','time'=>'Удобное время звонка',
        'topic'=>'Тема','format'=>'Формат проживания','comment'=>'Комментарий','message'=>'Сообщение','text'=>'Текст отзыва','rating'=>'Оценка','room_details'=>'Гости по номерам',
        'form_key'=>'Источник формы','request_subject'=>'На что заявка','request_section'=>'Блок на странице','trigger_label'=>'Кнопка',
        'consent'=>'Согласие на обработку данных','consent_purpose'=>'Цель согласия','publication_consent'=>'Согласие на публикацию отзыва'];
}

/** Возвращает результат после сохранения; уведомление отправляется по настройкам сайта. */
function karpovka_save_site_submission($raw) {
    $types=['review'=>'Отзыв','callback'=>'Обратный звонок','booking'=>'Бронирование','question'=>'Вопрос','contact'=>'Обращение','service'=>'Заявка на услуги'];
    $type=$raw['form_type'] ?? '';
    if (!is_string($type) || !isset($types[$type])) return new WP_Error('invalid','Не удалось определить форму. Обновите страницу.');
    $consent_page=isset($raw['page_id']) && is_scalar($raw['page_id']) ? absint($raw['page_id']) : 0;
    $consent_key=isset($raw['form_key']) && is_string($raw['form_key']) ? $raw['form_key'] : '';
    $purpose=karpovka_form_consent_purpose($consent_key,$consent_page,$type);
    $consent_check=karpovka_validate_form_consent($raw,$purpose);
    if (is_wp_error($consent_check)) return $consent_check;
    if (!empty($raw['website'])) return new WP_Error('invalid','Не удалось отправить форму.');
    $token=$raw['request_token'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-zA-Z0-9-]{16,80}$/D',$token)) return new WP_Error('invalid','Обновите страницу и повторите отправку.');
    $fields=[];
    foreach (karpovka_submission_labels() as $key=>$label) {
        $value=$raw[$key] ?? '';
        if (!is_scalar($value)) return new WP_Error('invalid','Некорректные поля формы.');
        $value=trim((string)$value);
        $limit=in_array($key,['message','comment','text'],true)?5000:300;
        if (mb_strlen($value)>$limit) return karpovka_form_field_error($key,'Поле «'.$label.'» слишком длинное. Максимум: '.$limit.' символов.');
        $fields[$key]=in_array($key,['message','comment','text'],true)?sanitize_textarea_field($value):sanitize_text_field($value);
    }
    $fields['consent']='1';$fields['consent_purpose']=$purpose;
    $fields['publication_consent']=$type==='review' ? (($raw['publication_consent'] ?? '')==='1' ? '1' : '0') : '';
    if (mb_strlen($fields['name'])<2 || mb_strlen($fields['name'])>100) return karpovka_form_field_error('name','Укажите имя (от 2 до 100 символов).');
    $phone=preg_replace('/\D/','',$fields['phone']);
    if (strlen($phone)===11 && $phone[0]==='8') $phone='7'.substr($phone,1);
    if (!preg_match('/^7\d{10}$/D',$phone)) return karpovka_form_field_error('phone','Введите телефон полностью: +7 (000) 000 00 00.');
    $fields['phone']='+'.$phone;
    if ($fields['email']!=='' && !is_email($fields['email'])) return karpovka_form_field_error('email','Проверьте адрес электронной почты.');
    if ($type==='review') {
        if (!preg_match('/^[1-5]$/D',$fields['rating'])) return karpovka_form_field_error('rating','Выберите оценку от 1 до 5 звёзд.');
        if (mb_strlen($fields['text'])<10) return karpovka_form_field_error('text','Напишите отзыв — минимум 10 символов.');
    } else {
        $fields['rating']='';
    }
    $date_check=karpovka_validate_request_dates($fields);
    if (is_wp_error($date_check)) return $date_check;
    foreach (['checkin','checkout'] as $key) {
        if ($fields[$key]==='') continue;
        $date=DateTime::createFromFormat('!Y-m-d',$fields[$key]);
        if (!$date || $date->format('Y-m-d')!==$fields[$key]) return karpovka_form_field_error($key,'Проверьте даты заезда и выезда.');
    }
    if ($fields['checkin'] && $fields['checkout'] && $fields['checkout']<=$fields['checkin']) return karpovka_form_field_error('checkout','Дата выезда должна быть позже даты заезда.');
    if ((bool)$fields['checkin'] !== (bool)$fields['checkout']) return karpovka_form_field_error($fields['checkin'] ? 'checkout' : 'checkin','Выберите обе даты: заезд и выезд.');
    if ($fields['checkin'] && $fields['checkout']) $fields['date']=DateTime::createFromFormat('!Y-m-d',$fields['checkin'])->format('d.m.y').'-'.DateTime::createFromFormat('!Y-m-d',$fields['checkout'])->format('d.m.y');
    $fields['room_details']='';
    if (isset($raw['rooms'])) {
        if (!is_array($raw['rooms']) || !$raw['rooms'] || count($raw['rooms'])>5) return new WP_Error('invalid','Проверьте количество номеров.');
        $details=[];
        foreach (array_values($raw['rooms']) as $i=>$room) {
            if (!is_array($room) || !isset($room['adults'],$room['children']) || !is_scalar($room['adults']) || !is_scalar($room['children'])
                || !preg_match('/^[1-8]$/D',(string)$room['adults']) || !preg_match('/^[0-6]$/D',(string)$room['children'])) return new WP_Error('invalid','Проверьте количество взрослых и детей.');
            $details[]='Номер '.($i+1).': взрослых — '.$room['adults'].', детей — '.$room['children'];
        }
        $fields['room_details']=implode("\n",$details);
        $fields['rooms_count']=(string)count($details);
    }
    $page=isset($raw['page_id']) && is_scalar($raw['page_id'])?absint($raw['page_id']):0;
    $source=$page && get_post_status($page)==='publish'?get_permalink($page):home_url('/');
    $visitor=hash_hmac('sha256',$_SERVER['REMOTE_ADDR'] ?? '',wp_salt());
    $key=hash('sha256',$visitor.$token.wp_json_encode([$type,$fields,$source]));
    if ($saved=get_transient('ks_done_'.$key)) return ['id'=>(int)$saved,'type'=>$type];
    $rate_key='ks_rate_'.$visitor;
    $count=(int)get_transient($rate_key);
    if ($count>=10) return new WP_Error('rate','Слишком много обращений. Пожалуйста, повторите через 10 минут.');
    $lock='ks_lock_'.$key;
    $locked=get_option($lock);
    if ($locked && (int)$locked<time()-60) delete_option($lock);
    if (!add_option($lock,time(),'','no')) return new WP_Error('busy','Эта форма уже отправляется. Подождите несколько секунд.');
    try {
        $lines=[];
        foreach (karpovka_submission_labels() as $field=>$label) if ($fields[$field]!=='') $lines[]=$label.': '.$fields[$field];
        $lines[]='Страница отправки: '.$source;
        $result=wp_insert_post(wp_slash([
            'post_type'=>$type==='review'?'karpovka_site_review':'karpovka_request',
            'post_status'=>$type==='review'?'pending':'private',
            'post_title'=>$types[$type].' — '.(($fields['request_subject'] ?: $fields['house'])?mb_substr($fields['request_subject'] ?: $fields['house'],0,120).' — ':'').($fields['name'] ?: $fields['phone']),
            'post_content'=>$type==='review'?$fields['text']:implode("\n\n",$lines),
            'meta_input'=>['_site_fields'=>$fields,'_site_source'=>$source,'_site_page_id'=>$page,'_site_form_type'=>$types[$type],'_site_request_state'=>'new',
                '_site_consent'=>karpovka_consent_snapshot($purpose,$fields['publication_consent']==='1')],
        ]),true);
        if (is_wp_error($result) || !$result) return new WP_Error('storage','Не удалось сохранить данные. Попробуйте ещё раз — форма останется заполненной.');
        if ($type!=='review' && function_exists('karpovka_categorize_request')) karpovka_categorize_request($result,$type,$fields,$page);
        set_transient('ks_done_'.$key,(int)$result,DAY_IN_SECONDS);
        set_transient($rate_key,$count+1,10*MINUTE_IN_SECONDS);
        karpovka_notify_saved_submission($result, $type === 'review' ? 'review' : 'request',
            $types[$type].' №'.$result, implode("\n\n", $lines));
        return ['id'=>(int)$result,'type'=>$type];
    } finally { delete_option($lock); }
}

function karpovka_submit_site_form() {
    if (!check_ajax_referer('karpovka_site_submission','nonce',false)) wp_send_json_error(['message'=>'Срок действия формы истёк. Обновите страницу и повторите отправку.'],403);
    if (strlen(wp_json_encode($_POST))>40000) wp_send_json_error(['message'=>'Слишком большой объём данных.'],413);
    $result=karpovka_save_site_submission(wp_unslash($_POST));
    if (is_wp_error($result)) wp_send_json_error(array_merge(['message'=>$result->get_error_message()],(array)$result->get_error_data()),$result->get_error_code()==='storage'?500:400);
    wp_send_json_success(['message'=>$result['type']==='review'?'Спасибо! Ваш отзыв сохранён и отправлен на проверку.':'Заявка сохранена. Администратор свяжется с вами.']);
}
add_action('wp_ajax_karpovka_site_submission','karpovka_submit_site_form');
add_action('wp_ajax_nopriv_karpovka_site_submission','karpovka_submit_site_form');

add_action('add_meta_boxes',function () {
    foreach (['karpovka_request','karpovka_site_review'] as $type) add_meta_box('site_submission_details','Данные с сайта',function ($post) {
        $fields=get_post_meta($post->ID,'_site_fields',true);
        echo '<table class="widefat striped"><tbody>';
        foreach (karpovka_submission_labels() as $key=>$label) if (isset($fields[$key]) && $fields[$key]!=='') {
            $value=$fields[$key];
            if ($key==='consent' || $key==='publication_consent') $value=$value==='1' ? 'Получено' : 'Не получено';
            if ($key==='consent_purpose') $value=karpovka_consent_definitions()[$value]['title'] ?? $value;
            if ($key==='form_key' && function_exists('karpovka_request_forms')) $value=karpovka_request_forms()[$value] ?? $value;
            echo '<tr><th>'.esc_html($label).'</th><td style="white-space:pre-wrap;overflow-wrap:anywhere">'.esc_html($value).'</td></tr>';
        }
        echo '<tr><th>Страница отправки</th><td><a href="'.esc_url(get_post_meta($post->ID,'_site_source',true)).'" target="_blank" rel="noopener">Открыть страницу</a></td></tr></tbody></table>';
    },$type,'normal','high');
});

foreach (['karpovka_request','karpovka_site_review'] as $type) {
    add_filter('manage_'.$type.'_posts_columns',function ($columns) {
        return ['cb'=>$columns['cb'],'title'=>'Обращение','site_rating'=>'Оценка','site_phone'=>'Телефон','site_source'=>'Страница','date'=>'Дата'];
    });
    add_action('manage_'.$type.'_posts_custom_column',function ($column,$id) {
        $fields=get_post_meta($id,'_site_fields',true);
        if ($column==='site_rating') echo !empty($fields['rating'])?esc_html($fields['rating'].' / 5'):'—';
        if ($column==='site_phone') echo esc_html($fields['phone'] ?? '');
        if ($column==='site_source' && get_post_type($id)==='karpovka_site_review') echo '<a href="'.esc_url(get_post_meta($id,'_site_source',true)).'" target="_blank" rel="noopener">Открыть</a>';
    },10,2);
}
