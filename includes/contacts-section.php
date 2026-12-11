<?php
/**
 * Template: Contacts Section
 */
 karpovka_initialize_home_contacts( get_the_ID() );
require_once dirname(__DIR__).'/inc/contacts_corrections.php';
karpovka_contacts_corrections_20261210(get_the_ID());
 $v = get_post_meta( get_the_ID(), 'contacts_section', true ) ?: [];

 $eyebrow    = $v['eyebrow']    ?? '';
 $title      = $v['title']      ?? '';
 $section_id = $v['section_id'] ?? 'contacts';
 $address    = $v['address']    ?? '';
 $phones     = $v['phones']     ?? [];
 $email      = $v['email']      ?? '';
 $max_url    = ($v['max_url'] ?? '') ?: karpovka_social_defaults()['max'];
 $form_title = $v['form_title'] ?? '';
 $form_sub   = $v['form_sub']   ?? '';
 $form_btn   = $v['form_btn']   ?? '';

if ( empty( $eyebrow ) && empty( $title ) && empty( $address ) ) return;
?>

<section id="<?php echo esc_attr( $section_id ); ?>" class="section contacts-section">

  <div class="section-head reveal">
    <?php if ( $eyebrow ) : ?>
    <p class="eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
    <?php endif; ?>

    <?php if ( $title ) : ?>
    <h2 class="section-title"><?php echo esc_html( $title ); ?></h2>
    <?php endif; ?>
  </div>

  <div class="contacts2 reveal">

    <div class="contacts2__aside">
      <div class="contacts2__rows">

        <?php if ( $address ) : ?>
        <div class="contact-item">
          <div class="contact-item__label">Адрес</div>
          <div class="contact-item__value"><?php echo esc_html( $address ); ?></div>
        </div>
        <?php endif; ?>

        <?php if ( ! empty( $phones ) ) : ?>
        <div class="contact-item">
          <div class="contact-item__label">Телефон</div>
          <div class="contact-item__phones">
            <?php foreach ( $phones as $ph ) : ?>
            <a class="contact-item__value" href="<?php echo esc_attr( $ph['href'] ?? '' ); ?>"><?php echo esc_html( $ph['label'] ?? '' ); ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if ( $email ) : ?>
        <a class="contact-item contact-item--link" href="mailto:<?php echo esc_attr( $email ); ?>">
          <div class="contact-item__label">Email</div>
          <div class="contact-item__value"><?php echo esc_html( $email ); ?></div>
        </a>
        <?php endif; ?>

      <?php if ($max_url) : ?><div class="contact-item contact-item--socials">
        <div class="contact-item__label">Социальные сети</div>
        <div class="socials c-contacts-socials"><a class="social social--vk" href="https://vk.com/baza_otdyha_spa_perm" aria-label="ВКонтакте" target="_blank" rel="noopener"><svg class="social__icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><use href="#icon-vk"></use></svg></a><a class="social social--tg" href="https://t.me/karpovka59" aria-label="Telegram" target="_blank" rel="noopener"><svg class="social__icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><use href="#icon-tg"></use></svg></a><a class="social social--max" href="<?php echo esc_url( $max_url ); ?>" aria-label="MAX" target="_blank" rel="noopener"><svg class="social__icon" viewBox="0 0 100 100" fill="currentColor" aria-hidden="true"><path transform="translate(22 22) scale(.56)" fill-rule="evenodd" d="M139.285714 50A89.285714 89.285714 0 1 0 -39.285714 50A89.285714 89.285714 0 1 0 139.285714 50Z M50.7571 .261719C78.2929 .261719 99.8857 22.5974 99.8857 50.1474C99.8857 77.6974 77.6071 99.4903 51.0214 99.4903C41.5857 99.4903 37.0143 98.1617 29.65 92.9474C29.1429 92.5903 28.45 92.6831 28.0214 93.1403C22.3571 99.1831 7.85 103.426 7.18571 95.176C7.18571 80.7903 0 71.4474 0 49.876C0 21.5546 23.2214 .261719 50.7571 .261719ZM51.5286 24.8117C38.4643 24.126 28.2643 33.1974 26.0143 47.3831C24.15 59.1332 27.45 73.4546 30.2786 74.176C31.4786 74.4832 34.3571 72.276 36.4571 70.2974C36.85 69.926 37.45 69.8617 37.9071 70.1474C41.1786 72.1474 44.8786 73.6474 48.9571 73.8617C62.3714 74.5617 74.2571 64.0617 74.9643 50.6474C75.6643 37.2331 64.9429 25.5046 51.5286 24.8046V24.8117Z"></path></svg></a></div>
      </div><?php endif; ?>
      </div>
      <form data-form-key="contacts-callback" class="contacts2__form" data-callback-form>
        <?php if ( $form_title ) : ?>
        <h3 class="contacts2__form-title"><?php echo esc_html( $form_title ); ?></h3>
        <?php endif; ?>
        <?php if ( $form_sub ) : ?>
        <p class="contacts2__form-sub"><?php echo esc_html( $form_sub ); ?></p>
        <?php endif; ?>
        <div class="contacts2__fields">
          <input type="text" name="name" placeholder="Ваше имя" aria-label="Ваше имя" required />
          <input type="tel" name="phone" placeholder="Ваш телефон" aria-label="Ваш телефон" required />
        </div>
        <?php karpovka_form_consent('contacts-callback'); ?>
<button class="btn btn--gold" type="submit" disabled data-consent-submit><?php echo esc_html( $form_btn ?: 'Перезвоните мне' ); ?></button>
<?php karpovka_form_policy_link(); ?>
      </form>
    </div>

    <div class="contacts2__map">
      <iframe
        class="contacts2__map-frame"
        src="https://yandex.ru/map-widget/v1/?ll=54.869726%2C58.309505&mode=search&oid=1716447826&ol=biz&z=10.53"
        title="Карта — Парк-отель «Карповка»"
        allowfullscreen
        loading="lazy"
      ></iframe>
    </div>

  </div>
</section>
