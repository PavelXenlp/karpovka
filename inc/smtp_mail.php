<?php
if (!defined('ABSPATH')) exit;

function karpovka_smtp_defaults() {
    return ['enabled'=>0, 'host'=>'', 'port'=>465, 'encryption'=>'ssl', 'auth'=>1,
        'username'=>'', 'password'=>'', 'from_email'=>'', 'from_name'=>'Заявка с сайта'];
}

function karpovka_smtp_settings() {
    $saved = get_option('karpovka_smtp', []);
    return array_merge(karpovka_smtp_defaults(), is_array($saved) ? $saved : []);
}

// Пароль не выводится в HTML и хранится зашифрованным ключом из солей WordPress.
function karpovka_smtp_password_encrypt($password) {
    if ($password === '') return '';
    if (!function_exists('openssl_encrypt')) throw new RuntimeException('OpenSSL unavailable');
    $iv = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($password, 'aes-256-gcm', hash('sha256', wp_salt('auth'), true), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new RuntimeException('Encryption failed');
    return 'v1:'.base64_encode($iv.$tag.$cipher);
}

function karpovka_smtp_password_decrypt($stored) {
    if (!is_string($stored) || !str_starts_with($stored, 'v1:') || !function_exists('openssl_decrypt')) return '';
    $data = base64_decode(substr($stored, 3), true);
    if ($data === false || strlen($data) < 29) return '';
    $value = openssl_decrypt(substr($data, 28), 'aes-256-gcm', hash('sha256', wp_salt('auth'), true), OPENSSL_RAW_DATA, substr($data, 0, 12), substr($data, 12, 16));
    return $value === false ? '' : $value;
}

function karpovka_sanitize_smtp_settings($raw) {
    $old = karpovka_smtp_settings();
    $error = static function ($message) use ($old) {
        add_settings_error('karpovka_notifications', 'smtp_invalid', $message);
        return $old;
    };
    if (!is_array($raw)) return $error('Не удалось сохранить настройки SMTP. Проверьте заполнение полей.');
    foreach ($raw as $value) if (!is_scalar($value)) return $error('Некорректное значение в настройках SMTP.');
    $clean = karpovka_smtp_defaults();
    $clean['enabled'] = empty($raw['enabled']) ? 0 : 1;
    $clean['auth'] = empty($raw['auth']) ? 0 : 1;
    $clean['host'] = trim((string)($raw['host'] ?? ''));
    if ($clean['host'] !== '' && (strlen($clean['host']) > 253 || !preg_match('/\A[a-zA-Z0-9](?:[a-zA-Z0-9.-]*[a-zA-Z0-9])?\z/D', $clean['host']))) return $error('SMTP-сервер: укажите имя сервера без https://, порта и пробелов.');
    $port = (string)($raw['port'] ?? '465');
    if (!ctype_digit($port) || (int)$port < 1 || (int)$port > 65535) return $error('Порт SMTP должен быть числом от 1 до 65535.');
    $clean['port'] = (int)$port;
    $clean['encryption'] = (string)($raw['encryption'] ?? 'ssl');
    if (!in_array($clean['encryption'], ['ssl','tls',''], true)) return $error('Выберите шифрование SSL, TLS или «Без шифрования».');
    $clean['username'] = trim((string)($raw['username'] ?? ''));
    $clean['from_email'] = trim((string)($raw['from_email'] ?? ''));
    $clean['from_name'] = sanitize_text_field((string)($raw['from_name'] ?? ''));
    if (strlen($clean['username']) > 254 || preg_match('/[\r\n\x00]/', $clean['username'])) return $error('Проверьте логин SMTP.');
    if ($clean['from_email'] !== '' && !is_email($clean['from_email'])) return $error('Укажите корректный e-mail отправителя.');
    $password = (string)($raw['password'] ?? '');
    if (strlen($password) > 2048) return $error('Пароль SMTP слишком длинный.');
    try {
        // При первом создании опции WordPress может вызвать очистку повторно.
        $clean['password'] = $password === '' ? $old['password'] :
            (str_starts_with($password, 'v1:') && karpovka_smtp_password_decrypt($password) !== '' ? $password : karpovka_smtp_password_encrypt($password));
    } catch (Throwable $exception) { return $error('Не удалось безопасно сохранить пароль SMTP. Проверьте поддержку OpenSSL на хостинге.'); }
    if (!empty($raw['clear_password'])) $clean['password'] = '';
    if ($clean['enabled'] && ($clean['host'] === '' || $clean['from_email'] === '' ||
        ($clean['auth'] && ($clean['username'] === '' || karpovka_smtp_password_decrypt($clean['password']) === '')))) {
        return $error('Чтобы включить SMTP, заполните сервер и e-mail отправителя, а при авторизации — логин и пароль.');
    }
    return $clean;
}

add_action('admin_init', static function () {
    register_setting('karpovka_notifications', 'karpovka_smtp', [
        'type'=>'array', 'default'=>karpovka_smtp_defaults(), 'show_in_rest'=>false,
        'sanitize_callback'=>'karpovka_sanitize_smtp_settings',
    ]);
});

function karpovka_smtp_settings_fields() {
    $v = karpovka_smtp_settings();
    echo '<h2>SMTP почта</h2><p>Параметры отправки писем с сайта. Адреса получателей заявок и отзывов указываются ниже.</p>';
    echo '<table class="form-table" role="presentation"><tbody>';
    echo '<tr><th scope="row">Отправка через SMTP</th><td><label><input type="checkbox" name="karpovka_smtp[enabled]" value="1" '.checked($v['enabled'],1,false).'> Включить SMTP</label></td></tr>';
    $fields = ['host'=>['SMTP-сервер','text'], 'port'=>['Порт','number'],
        'username'=>['Логин','text'], 'password'=>['Пароль','password'],
        'from_email'=>['E-mail отправителя','email'], 'from_name'=>['Имя отправителя','text']];
    foreach ($fields as $key=>[$label,$type]) {
        if ($key === 'username') {
            echo '<tr><th scope="row"><label for="smtp-encryption">Шифрование</label></th><td><select id="smtp-encryption" name="karpovka_smtp[encryption]">';
            foreach (['ssl'=>'SSL','tls'=>'TLS (STARTTLS)',''=>'Без шифрования'] as $value=>$text) echo '<option value="'.esc_attr($value).'" '.selected($v['encryption'],$value,false).'>'.esc_html($text).'</option>';
            echo '</select></td></tr><tr><th scope="row">Авторизация SMTP</th><td><label><input type="checkbox" name="karpovka_smtp[auth]" value="1" '.checked($v['auth'],1,false).'> Использовать логин и пароль</label></td></tr>';
        }
        echo '<tr><th scope="row"><label for="smtp-'.esc_attr($key).'">'.esc_html($label).'</label></th><td>';
        echo '<input id="smtp-'.esc_attr($key).'" class="'.($key==='port'?'small-text':'regular-text').'" type="'.esc_attr($type).'" name="karpovka_smtp['.esc_attr($key).']" value="'.esc_attr($key==='password'?'':$v[$key]).'" '.($key==='port'?'min="1" max="65535"':($key==='password'?'autocomplete="new-password"':'')).'>';
        if ($key === 'password') {
            echo '<p class="description">Оставьте поле пустым, чтобы сохранить ранее введённый пароль. Для Яндекса используйте пароль приложения.</p>';
            if ($v['password'] !== '') echo '<p class="description">Пароль сохранён.</p><label><input type="checkbox" name="karpovka_smtp[clear_password]" value="1"> Удалить сохранённый пароль (сначала отключите SMTP)</label>';
        }
        if ($key === 'from_email') echo '<p class="description">Для Яндекса укажите тот же почтовый ящик, что и в поле «Логин».</p>';
        if ($key === 'from_name') echo '<p class="description">Общее имя отправителя. Для заявок и отзывов используются имена «Заявка с сайта», «Заявка_сертификат» и «Заявка_отзыв».</p>';
        echo '</td></tr>';
    }
    echo '</tbody></table><p class="description">Для Яндекса: smtp.yandex.ru, порт 465, SSL, авторизация включена. Подключение SMTP не гарантирует выбранную папку у получателя.</p>';
}

add_filter('wp_mail_from_name', static function ($name) {
    $v = karpovka_smtp_settings();
    return $v['enabled'] && $v['from_name'] !== '' ? $v['from_name'] : $name;
}, 20);

add_action('phpmailer_init', static function ($mailer) {
    $v = karpovka_smtp_settings();
    if (!$v['enabled']) return;
    $password = karpovka_smtp_password_decrypt($v['password']);
    if (!$v['host'] || !is_email($v['from_email']) || ($v['auth'] && (!$v['username'] || $password === ''))) {
        throw new \PHPMailer\PHPMailer\Exception('SMTP не настроен. Проверьте параметры в настройках уведомлений.');
    }
    $mailer->isSMTP();
    $mailer->Host = $v['host']; $mailer->Port = (int)$v['port'];
    $mailer->SMTPSecure = $v['encryption']; $mailer->SMTPAutoTLS = $v['encryption'] === 'tls';
    $mailer->SMTPAuth = (bool)$v['auth']; $mailer->Username = $v['username']; $mailer->Password = $password;
    $mailer->SMTPDebug = 0; $mailer->Timeout = 20;
    $mailer->setFrom($v['from_email'], $mailer->FromName, false);
    $mailer->Sender = $v['from_email'];
}, 100);

function karpovka_smtp_test_form() {
    $key = 'karpovka_smtp_test_'.get_current_user_id();
    $notice = get_transient($key);
    if ($notice) { delete_transient($key); echo '<div class="notice notice-'.(!empty($notice['ok'])?'success':'error').' inline"><p>'.esc_html($notice['message']).'</p></div>'; }
    echo '<div class="wrap"><h2>Проверка отправки</h2><p>Сначала сохраните настройки выше, затем отправьте тестовое письмо.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="karpovka_smtp_test">';
    wp_nonce_field('karpovka_smtp_test');
    echo '<label for="smtp-test-email">Кому отправить тестовое письмо</label> <input class="regular-text" id="smtp-test-email" type="email" name="test_email" required value="'.esc_attr(get_option('karpovka_requests_email','')).'">';
    submit_button('Отправить тестовое письмо','secondary');
    echo '</form></div>';
}

add_action('admin_post_karpovka_smtp_test', static function () {
    if (!current_user_can('manage_options')) wp_die('Недостаточно прав.');
    check_admin_referer('karpovka_smtp_test');
    $recipient = isset($_POST['test_email']) && is_string($_POST['test_email']) ? trim(wp_unslash($_POST['test_email'])) : '';
    $user = get_current_user_id(); $ok = false;
    if (get_transient('karpovka_smtp_test_limit_'.$user)) $message = 'Подождите 30 секунд перед повторной проверкой.';
    elseif (!is_email($recipient)) $message = 'Укажите корректную почту для проверки.';
    elseif (!karpovka_smtp_settings()['enabled']) $message = 'Сначала включите SMTP и сохраните настройки.';
    else {
        set_transient('karpovka_smtp_test_limit_'.$user, 1, 30);
        try { $ok = (bool)wp_mail($recipient, 'Проверка SMTP с сайта', 'Это тестовое письмо для проверки настроек отправки. Если вы его получили, SMTP-подключение работает.'); }
        catch (Throwable $exception) { $ok = false; }
        $message = $ok ? 'SMTP-сервер принял тестовое письмо. Проверьте почтовый ящик, включая папку «Спам».' : 'Письмо не отправлено. Проверьте сервер, порт, шифрование, логин, пароль приложения и доступность SMTP на хостинге.';
    }
    set_transient('karpovka_smtp_test_'.$user, ['ok'=>$ok,'message'=>$message], 120);
    wp_safe_redirect(admin_url('options-general.php?page=karpovka-notifications')); exit;
});
