<?php if (!defined('ABSPATH')) exit; $service=karpovka_service_settings(get_the_ID()); ?>
<section class="acc-booking kp-service-request" id="cta">
  <div class="container"><div class="acc-booking__inner">
    <div class="acc-booking__copy c-form-layout__text">
      <?php if ($service['eyebrow']) : ?><p class="c-form-layout__label"><?php echo esc_html($service['eyebrow']); ?></p><?php endif; ?>
      <?php if ($service['title']) : ?><h2 class="section-title acc-booking__title"><?php echo esc_html($service['title']); ?></h2><?php endif; ?>
      <?php if ($service['text']) : ?><p class="section-sub acc-booking__lead"><?php echo esc_html($service['text']); ?></p><?php endif; ?>
      <ul class="c-form-layout__contacts">
        <?php if ($service['phone']) : ?><li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.11 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg><a href="tel:<?php echo esc_attr(preg_replace('/[^+0-9]/','',$service['phone'])); ?>"><?php echo esc_html($service['phone']); ?></a></li><?php endif; ?>
        <?php if ($service['email']) : ?><li><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2" y="4" width="20" height="16"/><polyline points="22,6 12,13 2,6"/></svg><a href="mailto:<?php echo esc_attr($service['email']); ?>"><?php echo esc_html($service['email']); ?></a></li><?php endif; ?>
      </ul>
    </div>
    <div class="c-form-layout__form-wrap kp-service-request__form">
      <?php $service_form_id='service-request-bottom';include __DIR__.'/service-form.php'; ?>
    </div>
  </div></div>
</section>
