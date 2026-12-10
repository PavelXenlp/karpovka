<?php $promotions=karpovka_acc_promotions_settings(get_the_ID()); ?>
<section class="acc-promotions" id="accommodation-offers">
 <div class="container">
  <?php if ($promotions['eyebrow']) : ?><p class="eyebrow"><?php echo esc_html($promotions['eyebrow']); ?></p><?php endif; ?>
  <h2 class="section-title"><?php echo esc_html($promotions['title']); ?> <em><?php echo esc_html($promotions['gold']); ?></em></h2>
  <?php if ($promotions['text']) : ?><p class="acc-promotions__text"><?php echo nl2br(esc_html($promotions['text'])); ?></p><?php endif; ?>
  <?php if ($promotions['button_text']&&$promotions['button_url']) : ?><a class="btn btn--gold" href="<?php echo esc_url($promotions['button_url']); ?>"><?php echo esc_html($promotions['button_text']); ?></a><?php endif; ?>
 </div>
</section>
