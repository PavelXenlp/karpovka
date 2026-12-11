<?php if (!defined('ABSPATH')) exit; ?>
<div class="site-modal" id="site-modal-cafe-event" hidden>
  <div class="site-modal__overlay" data-cafe-event-close></div>
  <div class="site-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="cafe-event-title" tabindex="-1">
    <button class="site-modal__close" type="button" data-cafe-event-close aria-label="Закрыть">×</button>
    <div class="site-modal__body">
      <h2 class="site-modal__title" id="cafe-event-title"><?php echo esc_html(wp_strip_all_tags(str_replace(['<br>','<br/>','<br />'],' ',$title))); ?></h2>
      <?php if($desc) : ?><p class="site-modal__subtitle"><?php echo $desc; ?></p><?php endif; ?>
      <?php $feedback_form_prefix='cafe-event';include __DIR__.'/feedback-fields-form.php'; ?>
    </div>
  </div>
</div>
