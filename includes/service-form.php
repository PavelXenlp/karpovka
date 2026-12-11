<?php if (!defined('ABSPATH')) exit; $service_form_id=$service_form_id ?? 'service-request-bottom'; ?>
<form id="<?php echo esc_attr($service_form_id); ?>" class="site-modal__form<?php echo $service_form_id==='service-request-bottom' ? ' c-form' : ''; ?>" data-form-key="service-request" data-callback-form novalidate>
  <div class="site-modal__row">
    <div class="site-modal__field"><label class="site-modal__label" for="<?php echo esc_attr($service_form_id); ?>-name">Имя *</label><input class="site-modal__input" id="<?php echo esc_attr($service_form_id); ?>-name" name="name" autocomplete="name" required maxlength="100" placeholder="Ваше имя"></div>
    <div class="site-modal__field"><label class="site-modal__label" for="<?php echo esc_attr($service_form_id); ?>-phone">Телефон *</label><input class="site-modal__input" id="<?php echo esc_attr($service_form_id); ?>-phone" name="phone" type="tel" autocomplete="tel" required placeholder="+7 (000) 000 00 00"></div>
  </div>
  <div class="site-modal__field"><label class="site-modal__label" for="<?php echo esc_attr($service_form_id); ?>-email">Email</label><input class="site-modal__input" id="<?php echo esc_attr($service_form_id); ?>-email" name="email" type="email" autocomplete="email" placeholder="email@example.com"></div>
  <div class="site-modal__field"><label class="site-modal__label" for="<?php echo esc_attr($service_form_id); ?>-date">Желаемая дата</label><input class="site-modal__input" id="<?php echo esc_attr($service_form_id); ?>-date" name="date" type="date" min="<?php echo esc_attr(karpovka_form_today()); ?>"></div>
  <div class="site-modal__field"><label class="site-modal__label" for="<?php echo esc_attr($service_form_id); ?>-message">Комментарий</label><textarea class="site-modal__textarea" id="<?php echo esc_attr($service_form_id); ?>-message" name="message" rows="4" maxlength="5000" placeholder="Услуга, удобное время и ваши пожелания"></textarea></div>
  <?php karpovka_form_consent('service-request'); ?>
  <div class="site-modal__submit"><button type="submit" class="btn btn--gold" disabled data-consent-submit>Отправить заявку</button><?php karpovka_form_policy_link(); ?></div>
</form>
