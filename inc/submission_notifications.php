<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/smtp_mail.php';

function karpovka_notification_settings() {
    return ['karpovka_requests_email'=>'Почта для заявок', 'karpovka_reviews_email'=>'Почта для отзывов'];
}

function karpovka_sanitize_notification_email($value, $option) {
    if (is_string($value) && trim($value) === '') return '';
    if (!is_string($value) || !is_email(trim($value))) {
        add_settings_error('karpovka_notifications', $option.'_invalid', 'Укажите корректный адрес электронной почты или оставьте поле пустым.');
        return get_option($option, '');
    }
    return sanitize_email(trim($value));
}

add_action('admin_init', function () {
    foreach (karpovka_notification_settings() as $option=>$label) {
        register_setting('karpovka_notifications', $option, [
            'type'=>'string', 'default'=>'', 'show_in_rest'=>false,
            'sanitize_callback'=>static function ($value) use ($option) { return karpovka_sanitize_notification_email($value, $option); },
        ]);
    }
});

add_action('admin_menu', function () {
    add_options_page('Уведомления с сайта', 'Уведомления с сайта', 'manage_options', 'karpovka-notifications', 'karpovka_notification_settings_page');
});

function karpovka_notification_settings_page() {
    if (!current_user_can('manage_options')) return;
    echo '<div class="wrap"><h1>Уведомления с сайта</h1>';
    echo '<p>Заявки и отзывы всегда сохраняются в админке. Укажите адрес, чтобы дополнительно получать их на почту. Если поле пустое, письма не отправляются.</p>';
    settings_errors('karpovka_notifications');
    echo '<form method="post" action="options.php">';
    settings_fields('karpovka_notifications');
    karpovka_smtp_settings_fields();
    echo '<h2>Получатели уведомлений</h2>';
    echo '<table class="form-table" role="presentation"><tbody>';
    foreach (karpovka_notification_settings() as $option=>$label) {
        echo '<tr><th scope="row"><label for="'.esc_attr($option).'">'.esc_html($label).'</label></th><td>';
        echo '<input class="regular-text" type="email" id="'.esc_attr($option).'" name="'.esc_attr($option).'" value="'.esc_attr(get_option($option, '')).'" maxlength="254" autocomplete="email">';
        echo '<p class="description">'.($option === 'karpovka_requests_email' ? 'Все заявки с сайта, включая заявки на услуги (СПА, баня, активный отдых), бронирования, вопросы и подарочные сертификаты.' : 'Новые отзывы, оставленные через форму на сайте.').'</p>';
        echo '<p class="description">Один адрес. Пустое поле — сохранение только в админке.</p></td></tr>';
    }
    echo '</tbody></table>';
    submit_button('Сохранить изменения');
    echo '</form></div>';
    karpovka_smtp_test_form();
}

/** Вызывается после сохранения записи. Ошибка почты не отменяет заявку или отзыв. */
function karpovka_notify_saved_submission($id, $kind, $subject, $body, $attachments = []) {
    $option = $kind === 'review' ? 'karpovka_reviews_email' : 'karpovka_requests_email';
    $recipient = get_option($option, '');
    if (!is_string($recipient) || !is_email($recipient)) {
        update_post_meta($id, '_notification_sent', 'disabled');
        return null;
    }
    $sender_names = ['certificate'=>'Заявка_сертификат', 'review'=>'Заявка_отзыв', 'request'=>'Заявка с сайта'];
    $sender_name = $sender_names[$kind] ?? $sender_names['request'];
    // Меняем только имя этого уведомления, сохраняя настроенный SMTP-адрес отправителя.
    $from_name = static function ($name) use ($sender_name) { return $sender_name; };
    add_filter('wp_mail_from_name', $from_name, PHP_INT_MAX);
    try { $sent = (bool)wp_mail($recipient, $subject, $body, [], $attachments); }
    catch (Throwable $error) { $sent = false; }
    finally { remove_filter('wp_mail_from_name', $from_name, PHP_INT_MAX); }
    update_post_meta($id, '_notification_sent', $sent ? '1' : '0');
    update_post_meta($id, '_notification_recipient', $recipient);
    return $sent;
}
