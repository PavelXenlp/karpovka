<?php
if (!defined('ABSPATH')) exit;
if (function_exists('karpovka_service_page') && karpovka_service_page()) {
    $service_form_id='site-booking-form';
    include __DIR__.'/service-form.php';
    return;
}
$booking_form_settings = isset($booking_form_settings) && is_array($booking_form_settings) ? $booking_form_settings : [];
$booking_label = static function ($key,$fallback) use ($booking_form_settings) {
    $value=$booking_form_settings[$key] ?? '';
    return is_string($value) && trim($value)!=='' ? $value : $fallback;
};
$m_date_l=esc_html($booking_label('m_date_l','Желаемые даты'));
$m_guests_l=esc_html($booking_label('m_guests_l','Количество гостей'));
?>
<form data-form-key="booking-modal" class="site-modal__form" id="site-booking-form" novalidate>
  <div class="site-modal__row">
    <div class="site-modal__field">
      <label class="site-modal__label" for="bk-name"><?php echo esc_html($booking_label('m_name_l','Имя *')); ?></label>
      <input class="site-modal__input" type="text" id="bk-name" name="name" autocomplete="name" placeholder="<?php echo esc_attr($booking_label('m_name_ph','Ваше имя')); ?>" required>
    </div>
    <div class="site-modal__field">
      <label class="site-modal__label" for="bk-phone"><?php echo esc_html($booking_label('m_phone_l','Телефон *')); ?></label>
      <input class="site-modal__input" type="tel" id="bk-phone" name="phone" autocomplete="tel" placeholder="<?php echo esc_attr($booking_label('m_phone_ph','+7 (000) 000 00 00')); ?>" required>
    </div>
  </div>
  <div class="site-modal__field">
    <label class="site-modal__label" for="bk-email"><?php echo esc_html($booking_label('m_email_l','E-mail')); ?></label>
    <input class="site-modal__input" type="email" id="bk-email" name="email" autocomplete="email" placeholder="<?php echo esc_attr($booking_label('m_email_ph','email@example.com')); ?>">
  </div>
  <?php include __DIR__.'/booking-options.php'; ?>
  <div class="site-modal__field">
    <label class="site-modal__label" for="bk-house">Дом или номер</label>
    <input class="site-modal__input" type="text" id="bk-house" name="house" placeholder="Если уже выбрали вариант проживания">
  </div>
  <div class="site-modal__field">
    <label class="site-modal__label" for="bk-msg"><?php echo esc_html($booking_label('m_msg_l','Комментарий')); ?></label>
    <textarea class="site-modal__textarea" id="bk-msg" name="message" placeholder="<?php echo esc_attr($booking_label('m_msg_ph','Пожелания, вопросы, предпочтения…')); ?>"></textarea>
  </div>
  <p class="site-modal__note"><?php echo esc_html($booking_label('m_req_note','* Поля, отмеченные звёздочкой, обязательны для заполнения')); ?></p>
  <div class="site-modal__submit"><?php karpovka_form_consent('booking-modal'); ?>
<button type="submit" disabled data-consent-submit class="btn btn--gold" style="width:100%;"><?php echo esc_html($booking_label('m_submit','Отправить заявку')); ?></button>
<?php karpovka_form_policy_link(); ?></div>
  
</form>
