<?php
if (function_exists('karpovka_service_page') && karpovka_service_page()) { include __DIR__.'/service-request.php'; return; }
/**
 * Template: CTA Review Section + Callback & Booking Modals
 */
 $v = get_post_meta( get_the_ID(), 'cta_review', true ) ?: [];

 $eyebrow    = $v['eyebrow']    ?? '';
 $title      = $v['title']      ?? '';
 $gold_text  = $v['gold_text']  ?? '';
 $text       = $v['text']       ?? '';
 $phone      = $v['phone']      ?? '';
 $btn_text   = $v['btn_text']   ?? '';
 $btn2_text  = $v['btn2_text']  ?? '';
 $section_id = $v['section_id'] ?? 'cta';

if ( empty( $eyebrow ) && empty( $title ) && empty( $text ) ) return;
?>

<!-- ═══════════ CTA ═══════════ -->
<section class="c-cta-review" id="<?php echo esc_attr( $section_id ); ?>">
  <div class="container">
    <div class="c-cta-review__inner reveal">

      <?php if ( $eyebrow ) : ?>
      <p class="eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
      <?php endif; ?>

      <?php if ( $title || $gold_text ) : ?>
      <h2 class="section-title">
        <?php echo esc_html( $title ); ?>
        <?php if ( $gold_text ) : ?>
        <span class="gold-header"><em><?php echo esc_html( $gold_text ); ?></em></span>
        <?php endif; ?>
      </h2>
      <?php endif; ?>

      <?php if ( $text ) : ?>
      <p class="c-cta-review__text"><?php echo esc_html( $text ); ?></p>
      <?php endif; ?>

      <?php if ( $phone || $btn2_text ) : ?>
      <div class="c-cta-review__actions">
        <?php if ( $phone && $btn_text ) : ?>
        <a href="<?php echo esc_attr( $phone ); ?>" class="btn btn--gold"><?php echo esc_html( $btn_text ); ?></a>
        <?php endif; ?>
        <?php if ( $btn2_text ) : ?>
        <button type="button" class="btn btn--ghost js-open-modal-booking"><?php echo esc_html( $btn2_text ); ?></button>
        <?php endif; ?>
      </div>
      <?php endif; ?>

    </div>
  </div>
</section>

<?php include __DIR__.'/site-modals.php'; ?>
