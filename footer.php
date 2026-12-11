<footer class="footer">
  <div class="footer__grid grid-4responsive">
    <div class="footer__brand">
      <a class="footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Карповка — парк-отель">
        <img class="footer__logo-img" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo.png' ); ?>" alt="Парк-отель Карповка" />
      </a>
      <div class="footer__phones">
        <a href="tel:+79850200203" class="footer__phone">+7 (985) 020-02-03</a>
        <a href="tel:+79127813933" class="footer__phone">+7 (912) 781-39-33</a>
      </div>
      <?php echo karpovka_social_links_html([], 'footer__socials'); ?>
      <?php karpovka_footer_legal_html(); ?>
    </div>
    <div class="footer__col">
      <div class="footer__col-title">Размещение</div>
      <a href="<?php echo esc_url( karpovka_template_url( 'accommodation.php', '/prozhivanie/' ) . '#eco-houses' ); ?>">Эко-дома</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'accommodation.php', '/prozhivanie/' ) . '#hotel-rooms' ); ?>">Номера</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'accommodation.php', '/prozhivanie/' ) . '#guest-houses' ); ?>">Гостевые дома</a>
    </div>
    <div class="footer__col">
      <div class="footer__col-title">Услуги</div>
      <a href="<?php echo esc_url( karpovka_template_url( 'spa-page.php', '/spa/' ) ); ?>">СПА-центр</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'bath-page.php', '/bannyy-kompleks/' ) ); ?>">Банный комплекс</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'dining.php', '/kafe/' ) ); ?>">Кафе и банкет</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'gazebos.php', '/besedka/' ) ); ?>">Беседки</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'recreation.php', '/aktivnyy-otdyh/' ) ); ?>">Активный отдых</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'fishing.php', '/fishing/' ) ); ?>">Рыбалка</a>
    </div>
    <div class="footer__col">
      <div class="footer__col-title">Гостям</div>
      <a href="<?php echo esc_url( karpovka_template_url( 'articles.php', '/articles/' ) ); ?>">Статьи</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'reviews.php', '/review/' ) ); ?>">Отзывы</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'contacts.php', '/contacts/' ) ); ?>">Как добраться</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'stock.php', '/stock/' ) ); ?>">Акции</a>
      <a href="<?php echo esc_url( karpovka_privacy_url() ); ?>">Политика конфиденциальности</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'soglasie-na-obrabotku-personalnyh-dannyh.php', '/soglasie-na-obrabotku-personalnyh-dannyh/' ) ); ?>">Согласие на обработку персональных данных</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'oferta.php', '/oferta/' ) ); ?>">Договор оферты</a>
      <a href="<?php echo esc_url( karpovka_template_url( 'rules-page.php', '/pravila/' ) ); ?>">Правила проживания</a>
      <button class="cookie-settings" type="button" data-cookie-settings>Настройки cookie</button>
    </div>
  </div>
  <div class="footer__bottom">
    <span>&copy; <?php echo esc_html(wp_date('Y')); ?> Парк-отель Карповка. Все права защищены.</span>
    <span>Пермский край, Карагайский район</span>
  </div>
</footer>
<?php include __DIR__ . '/includes/site-modals.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="<?php echo esc_url( get_template_directory_uri() . '/assets/js/script.js' ); ?>?v=<?php echo time(); ?>"></script>
<?php if (function_exists('karpovka_render_cookie_consent')) karpovka_render_cookie_consent(); ?>

</body>

</html>
