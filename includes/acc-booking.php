<?php
// Template: Бронирование (подбор проживания)
 $v = get_post_meta( get_the_ID(), 'acc_booking', true );
if ( empty( $v ) ) return;

 $eyebrow      = $v['eyebrow'] ?? '';
 $title        = $v['title'] ?? '';
 $lead         = $v['lead'] ?? '';
 $points       = $v['points'] ?? [];
 $phones       = $v['phones'] ?? [];
 $fields_raw   = $v['fields'] ?? [];
 $format_opts  = $v['format_opts'] ?? [];
 $submit_text  = $v['submit_text'] ?? 'Отправить заявку';
 $privacy_text = $v['privacy_text'] ?? '';
 $privacy_link = $v['privacy_link'] ?? '#';
 $bg_image     = $v['bg_image'] ?? (get_post_meta(get_the_ID(), 'hero_photo', true) ?: 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=1600&q=80');
 $email        = $v['email'] ?? 'karpovka59ru@yandex.ru';

// Индексируем поля по ключу для быстрого доступа
 $fields_idx = [];
foreach ( $fields_raw as $f ) {
    $fields_idx[ $f['key'] ?? '' ] = $f;
}
 $field = function( $key, $prop, $fallback = '' ) use ( $fields_idx ) {
    return $fields_idx[ $key ][ $prop ] ?? $fallback;
};
?>

<section class="acc-booking acc-booking--photo c-form-section" id="booking">
    <div class="c-form-section__bg" aria-hidden="true"><?php if ($bg_image) : ?><img class="c-form-section__image" src="<?php echo esc_url($bg_image); ?>" alt="" loading="lazy"><?php endif; ?></div>
    <div class="container">
    <div class="acc-booking__inner">
        <div class="acc-booking__copy c-form-layout__text reveal">
            <?php if ( $eyebrow ) : ?>
            <p class="c-form-layout__label"><?php echo esc_html( $eyebrow ); ?></p>
            <?php endif; ?>

            <?php if ( $title ) : ?>
            <h2 class="section-title acc-booking__title"><?php echo wp_kses_post( $title ); ?></h2>
            <?php endif; ?>

            <?php if ( $lead ) : ?>
            <p class="section-sub acc-booking__lead"><?php echo esc_html( $lead ); ?></p>
            <?php endif; ?>

            <?php if ( ! empty( $points ) ) : ?>
            <ul class="acc-booking__points">
                <?php foreach ( $points as $pt ) :
                    $t = $pt['text'] ?? '';
                    if ( $t === '' ) continue;
                ?>
                <li><svg class="icon" aria-hidden="true"><use href="#icon-check"></use></svg><?php echo esc_html( $t ); ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>

            <?php if ( ! empty( $phones ) || $email ) : ?>
            <ul class="c-form-layout__contacts">
                <?php foreach ( $phones as $ph ) :
                    $num  = $ph['number'] ?? '';
                    $disp = $ph['display'] ?? $num;
                    if ( $num === '' ) continue;
                ?>
                <li>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.11 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    <a href="tel:<?php echo esc_attr( $num ); ?>"><?php echo esc_html( $disp ); ?></a>
                </li>
                <?php endforeach; ?>
                <?php if ($email) : ?><li>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><polyline points="22,6 12,13 2,6"/></svg>
                    <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
                </li><?php endif; ?>
            </ul>
            <?php endif; ?>
        </div>

        <div class="acc-form c-form-layout__form-wrap reveal">
            <form class="c-form" data-form-key="accommodation-selection" data-callback-form>
                <div class="c-form__row c-form__row--2col">
                    <div class="c-form__field">
                        <label for="af-name"><?php echo esc_html( $field( 'name', 'label', 'Ваше имя' ) ); ?></label>
                        <input type="text" id="af-name" name="name" placeholder="<?php echo esc_attr( $field( 'name', 'placeholder', '' ) ); ?>" required />
                    </div>
                    <div class="c-form__field">
                        <label for="af-phone"><?php echo esc_html( $field( 'phone', 'label', 'Телефон' ) ); ?></label>
                        <input type="tel" id="af-phone" name="phone" placeholder="<?php echo esc_attr( $field( 'phone', 'placeholder', '' ) ); ?>" required />
                    </div>
                </div>

                <div class="c-form__row c-form__row--2col">
                    <div class="c-form__field">
                        <label for="af-checkin"><?php echo esc_html( $field( 'checkin', 'label', 'Заезд' ) ); ?></label>
                        <input type="date" id="af-checkin" name="checkin" min="<?php echo esc_attr(karpovka_form_today()); ?>" />
                    </div>
                    <div class="c-form__field">
                        <label for="af-checkout"><?php echo esc_html( $field( 'checkout', 'label', 'Выезд' ) ); ?></label>
                        <input type="date" id="af-checkout" name="checkout" min="<?php echo esc_attr(karpovka_form_tomorrow()); ?>" />
                    </div>
                </div>

                <div class="c-form__row c-form__row--2col">
                    <div class="c-form__field">
                        <label for="af-guests"><?php echo esc_html( $field( 'guests', 'label', 'Гостей' ) ); ?></label>
                        <input type="number" id="af-guests" name="guests" min="1" max="103" placeholder="<?php echo esc_attr( $field( 'guests', 'placeholder', '' ) ); ?>" />
                    </div>
                    <div class="c-form__field">
                        <label for="af-format"><?php echo esc_html( $field( 'format', 'label', 'Формат' ) ); ?></label>
                        <div class="c-form__select-wrap"><select id="af-format" name="format">
                            <?php foreach ( $format_opts as $opt ) : ?>
                            <option value="<?php echo esc_attr( $opt['value'] ?? '' ); ?>"><?php echo esc_html( $opt['text'] ?? '' ); ?></option>
                            <?php endforeach; ?>
                        </select><svg class="c-form__select-arrow" width="14" height="8" viewBox="0 0 14 8" fill="none" aria-hidden="true"><path d="M1 1.5L7 6.5L13 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
                    </div>
                </div>

                <div class="c-form__row">
                    <div class="c-form__field">
                        <label for="af-comment"><?php echo esc_html( $field( 'comment', 'label', 'Комментарий' ) ); ?></label>
                        <textarea id="af-comment" name="comment" rows="4" placeholder="<?php echo esc_attr( $field( 'comment', 'placeholder', '' ) ); ?>"></textarea>
                    </div>
                </div>

                <?php karpovka_form_consent('accommodation-selection'); ?>
<button class="btn btn--gold c-form__submit" type="submit" disabled data-consent-submit><?php echo esc_html( $submit_text ); ?></button>
<?php karpovka_form_policy_link(); ?>
                <?php if ( $privacy_text ) : ?>
                
                <?php endif; ?>
            </form>
        </div>
    </div>
    </div>
</section>
