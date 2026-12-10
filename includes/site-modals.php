<?php if (!defined('ABSPATH')) exit; ?>
<!-- Модалка «Обратный звонок» -->
<?php if (karpovka_claim_modal('callback')) : ?>
<div class="site-modal" id="site-modal-callback" hidden>
  <div class="site-modal__overlay" data-site-modal-close></div>
  <div class="site-modal__dialog">
    <button class="site-modal__close" data-site-modal-close aria-label="Закрыть">&#10005;</button>
    <div class="site-modal__body">
      <div id="callback-form-wrap">
        <p class="site-modal__badge">Обратный звонок</p>
        <h3 class="site-modal__title">Заказать звонок</h3>
        <p class="site-modal__subtitle">Оставьте номер и мы перезвоним вам в течение 15 минут в рабочее время</p>
        <form data-form-key="callback-modal" class="site-modal__form" id="site-callback-form" novalidate>
          <div class="site-modal__row">
            <div class="site-modal__field">
              <label class="site-modal__label" for="cb-name">Имя *</label>
              <input class="site-modal__input" type="text" id="cb-name" name="name" placeholder="Ваше имя" required>
            </div>
            <div class="site-modal__field">
              <label class="site-modal__label" for="cb-phone">Телефон *</label>
              <input class="site-modal__input" type="tel" id="cb-phone" name="phone" placeholder="+7 (___) ___-__-__" required>
            </div>
          </div>
          <div class="site-modal__field">
            <label class="site-modal__label" for="cb-time">Удобное время для звонка</label>
            <input class="site-modal__input" type="text" id="cb-time" name="time" placeholder="Например: с 10:00 до 18:00">
          </div>
          <p class="site-modal__note">* Поля, отмеченные звёздочкой, обязательны для заполнения</p>
          <div class="site-modal__submit">
            <button type="submit" class="btn btn--gold">Перезвоните мне</button>
          </div>
          <p class="site-modal__consent">
            Нажимая кнопку, вы соглашаетесь с <a href="<?php echo esc_url(karpovka_privacy_url()); ?>">политикой конфиденциальности</a>
          </p>
        </form>
      </div>
      <div class="site-modal__success" id="callback-success">
        <div class="site-modal__success-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <h3 class="site-modal__success-title">Заявка принята</h3>
        <p class="site-modal__success-text">Мы перезвоним вам в течение 15 минут в указанное время</p>
      </div>
    </div>
  </div>
</div>

<!-- Модалка «Оставить заявку» -->
<?php endif; ?>
<?php if (karpovka_claim_modal('booking')) : ?>
<div class="site-modal" id="site-modal-booking" hidden>
  <div class="site-modal__overlay" data-site-modal-close></div>
  <div class="site-modal__dialog">
    <button class="site-modal__close" data-site-modal-close aria-label="Закрыть">&#10005;</button>
    <div class="site-modal__body">
      <div id="booking-form-wrap">
        <p class="site-modal__badge">Заявка</p>
        <h3 class="site-modal__title">Оставить заявку</h3>
        <p class="site-modal__subtitle">Заполните форму и мы свяжемся с вами в ближайшее время для подбора оптимального варианта</p>
        <form data-form-key="booking-modal" class="site-modal__form" id="site-booking-form" novalidate>
          <div class="site-modal__row">
            <div class="site-modal__field">
              <label class="site-modal__label" for="bk-name">Имя *</label>
              <input class="site-modal__input" type="text" id="bk-name" name="name" placeholder="Ваше имя" required>
            </div>
            <div class="site-modal__field">
              <label class="site-modal__label" for="bk-phone">Телефон *</label>
              <input class="site-modal__input" type="tel" id="bk-phone" name="phone" placeholder="+7 (___) ___-__-__" required>
            </div>
          </div>
          <div class="site-modal__field">
            <label class="site-modal__label" for="bk-email">E-mail</label>
            <input class="site-modal__input" type="email" id="bk-email" name="email" placeholder="email@example.com">
          </div>
          <?php include __DIR__ . '/booking-options.php'; ?>
                    <div class="site-modal__field">
            <label class="site-modal__label" for="bk-msg">Комментарий</label>
            <textarea class="site-modal__textarea" id="bk-msg" name="message" placeholder="Пожелания, вопросы, предпочтения..."></textarea>
          </div>
          <p class="site-modal__note">* Поля, отмеченные звёздочкой, обязательны для заполнения</p>
          <div class="site-modal__submit">
            <button type="submit" class="btn btn--gold" style="width:100%;">Отправить заявку</button>
          </div>
          <p class="site-modal__consent">
            Нажимая кнопку, вы соглашаетесь с <a href="<?php echo esc_url(karpovka_privacy_url()); ?>">политикой конфиденциальности</a>
          </p>
        </form>
      </div>
      <div class="site-modal__success" id="booking-success">
        <div class="site-modal__success-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <h3 class="site-modal__success-title">Заявка отправлена</h3>
        <p class="site-modal__success-text">Мы свяжемся с вами в ближайшее время для подтверждения бронирования</p>
      </div>
    </div>
  </div>
</div>

<?php endif; ?>
