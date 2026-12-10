<?php
 $v = get_post_meta( get_the_ID(), 'hero_main', true );
if ( empty( $v ) ) return;

 $bg_img        = esc_url( $v['bg_img'] ?? '' );
 $bg_video      = esc_url( $v['bg_video'] ?? '' );
 $eyebrow       = esc_html( $v['eyebrow'] ?? '' );
 $slides        = $v['slides'] ?? [];
 $lead          = esc_html( $v['lead'] ?? '' );
 $buttons       = $v['buttons'] ?? [];
 $socials       = $v['socials'] ?? [];
 $bk_title      = esc_html( $v['bk_title'] ?? '' );
 $bk_checkin_l  = esc_html( $v['bk_checkin_l'] ?? 'Заезд' );
 $bk_checkout_l = esc_html( $v['bk_checkout_l'] ?? 'Выезд' );
 $bk_guests_l   = esc_html( $v['bk_guests_l'] ?? 'Гости' );
 $bk_submit     = esc_html( $v['bk_submit'] ?? 'Показать' );
// Modal
 $m_badge       = esc_html( $v['m_badge'] ?? '' );
 $m_title       = esc_html( $v['m_title'] ?? '' );
 $m_subtitle    = esc_html( $v['m_subtitle'] ?? '' );
 $m_name_l      = esc_html( $v['m_name_l'] ?? 'Имя *' );
 $m_name_ph     = esc_attr( $v['m_name_ph'] ?? '' );
 $m_phone_l     = esc_html( $v['m_phone_l'] ?? 'Телефон *' );
 $m_phone_ph    = esc_attr( $v['m_phone_ph'] ?? '' );
 $m_email_l     = esc_html( $v['m_email_l'] ?? 'E-mail' );
 $m_email_ph    = esc_attr( $v['m_email_ph'] ?? '' );
 $m_date_l      = esc_html( $v['m_date_l'] ?? 'Желаемые даты' );
 $m_date_ph     = esc_attr( $v['m_date_ph'] ?? '' );
 $m_guests_l    = esc_html( $v['m_guests_l'] ?? 'Количество гостей' );
 $m_guests_ph   = esc_attr( $v['m_guests_ph'] ?? '' );
 $m_msg_l       = esc_html( $v['m_msg_l'] ?? 'Комментарий' );
 $m_msg_ph      = esc_attr( $v['m_msg_ph'] ?? '' );
 $m_req_note    = esc_html( $v['m_req_note'] ?? '' );
 $m_submit      = esc_html( $v['m_submit'] ?? '' );
 $m_consent     = $v['m_consent'] ?? '';
 $m_consent_lnk = esc_html( $v['m_consent_lnk'] ?? '' );
 $m_consent_url = esc_url( $v['m_consent_url'] ?? '#' );
 $m_ok_title    = esc_html( $v['m_ok_title'] ?? '' );
 $m_ok_text     = esc_html( $v['m_ok_text'] ?? '' );

?>

<style>
.hero > .hero__bottom-gradient { position:absolute;inset:auto 0 0;height:90px;background:linear-gradient(to bottom,transparent,#103b32);pointer-events:none;z-index:1; }
@media(max-width:767px) { .hero > .hero__bottom-gradient { height:60px; } }

#block-search,
#block-search * {
  box-sizing: border-box;
}

#block-search {
  background: rgba(10, 40, 34, 0.4);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(200, 164, 108, 0.22);
}

.tl-container {
  padding: 0 26px;
}

</style>
<section class="hero">
    <div class="hero__bottom-gradient" aria-hidden="true"></div>
    <div class="hero__bg">
        <?php if ( $bg_video ) : ?>
            <video autoplay muted loop playsinline preload="metadata"<?php echo $bg_img ? ' poster="' . esc_attr( $bg_img ) . '"' : ''; ?> aria-hidden="true">
                <source src="<?php echo $bg_video; ?>">
            </video>
        <?php elseif ( $bg_img ) : ?>
            <img src="<?php echo $bg_img; ?>" alt="" />
        <?php endif; ?>
        <div class="hero__overlay"></div>
    </div>

    <div class="container hero__content">
        <div class="hero__text">
            <?php if ( $eyebrow ) : ?>
                <p class="eyebrow eyebrow--wide"><?php echo $eyebrow; ?></p>
            <?php endif; ?>

            <?php if ( ! empty( $slides ) ) : ?>
                <div class="hero__title" id="heroTitle">
                    <?php foreach ( $slides as $si => $slide ) :
                        $class = 'hero__title-slide';
                        if ( $si === 0 ) $class .= ' is-active';
                        $hidden = ( $si > 0 ) ? ' aria-hidden="true"' : '';
                    ?>
                        <span class="<?php echo $class; ?>"<?php echo $hidden; ?>>
                            <?php echo wp_kses_post( $slide['text'] ?? '' ); ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ( $lead ) : ?>
                <p class="section-sub hero__lead"><?php echo $lead; ?></p>
            <?php endif; ?>

            <?php if ( ! empty( $buttons ) ) : ?>
                <div class="hero__actions">
                    <?php foreach ( $buttons as $b ) :
                        $cls = ( $b['style'] ?? '' ) === 'ghost' ? 'btn btn--ghost' : 'btn btn--gold';
                        $link = (string) ( $b['link'] ?? '#' );
                        $is_booking_modal = in_array( $link, [ '#booking', '#booking-modal', 'modal:booking' ], true )
                            || (in_array($link, ['', '#'], true) && preg_match('/заброни|бронир/iu', $b['text'] ?? ''));
                    ?>
                        <?php if ( $is_booking_modal ) : ?>
                            <button type="button" class="<?php echo esc_attr( $cls . ' js-open-modal-booking' ); ?>"><?php echo esc_html( $b['text'] ?? '' ); ?></button>
                        <?php else : ?>
                            <a href="<?php echo esc_url( $link ?: '#' ); ?>" class="<?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $b['text'] ?? '' ); ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php echo karpovka_social_links_html(karpovka_hero_social_links(get_the_ID(), $socials), 'hero__socials'); ?>
        </div>

        <div id="block-search">
  <div id="tl-search-form" class="tl-container">
    <noindex><a href="https://www.travelline.ru/products/tl-hotel/" rel="nofollow" target="_blank">TravelLine</a></noindex>
  </div>
</div>
    </div>

    <style>
#block-search,
#block-search * {
  box-sizing: border-box;
}

#block-search {
  background: rgba(10, 40, 34, 0.4);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(200, 164, 108, 0.22);
}

.tl-container {
  padding: 0 26px;
}
</style>
<!-- start TL Search form script -->
<div id="block-search">
  <div id="tl-search-form" class="tl-container">
    <noindex><a href="https://www.travelline.ru/products/tl-hotel/" rel="nofollow" target="_blank">TravelLine</a></noindex>
  </div>
</div>
<!-- end TL Search form script -->
</section>

<?php if ( $m_title && karpovka_claim_modal('booking') ) : ?>
<div class="site-modal" id="site-modal-booking" hidden>
    <div class="site-modal__overlay" data-site-modal-close></div>
    <div class="site-modal__dialog">
        <button class="site-modal__close" data-site-modal-close aria-label="Закрыть">&#10005;</button>
        <div class="site-modal__body">
            <div id="booking-form-wrap">
                <?php if ( $m_badge ) : ?>
                    <p class="site-modal__badge"><?php echo $m_badge; ?></p>
                <?php endif; ?>
                <h3 class="site-modal__title"><?php echo $m_title; ?></h3>
                <?php if ( $m_subtitle ) : ?>
                    <p class="site-modal__subtitle"><?php echo $m_subtitle; ?></p>
                <?php endif; ?>
                
                

            </div>
            <div class="site-modal__success" id="booking-success">
                <div class="site-modal__success-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <?php if ( $m_ok_title ) : ?>
                    <h3 class="site-modal__success-title"><?php echo $m_ok_title; ?></h3>
                <?php endif; ?>
                <?php if ( $m_ok_text ) : ?>
                    <p class="site-modal__success-text"><?php echo $m_ok_text; ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
