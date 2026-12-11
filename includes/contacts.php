<section id="contacts" class="section contacts-section">
      <div class="section-head reveal">
        <p class="eyebrow">Свяжитесь с нами</p>
        <h2 class="section-title">Контакты</h2>
      </div>

      <div class="contacts2 reveal">
        <div class="contacts2__aside">
          <div class="contacts2__rows">
            <div class="contact-item">
              <div class="contact-item__label">Адрес</div>
              <div class="contact-item__value">
                Пермский край, Карагайский район, деревня Карповка
              </div>
            </div>
            <div class="contact-item">
              <div class="contact-item__label">Телефон</div>
              <div class="contact-item__phones">
                <a class="contact-item__value" href="tel:+79850200203"
                  >+7 (985) 020-02-03</a
                >
                <a class="contact-item__value" href="tel:+79127813933"
                  >+7 (912) 781-39-33</a
                >
              </div>
            </div>
            <a
              class="contact-item contact-item--link"
              href="mailto:karpovka59ru@yandex.ru"
            >
              <div class="contact-item__label">Email</div>
              <div class="contact-item__value">karpovka59ru@yandex.ru</div>
            </a>
            <!-- <div class="contact-item">
                <div class="contact-item__label">Расстояние</div>
                <div class="contact-item__value">90 км от Перми</div>
              </div> -->
          </div>

          <form data-form-key="contacts-callback" class="contacts2__form" data-callback-form>
            <h3 class="contacts2__form-title">Остались вопросы?</h3>
            <p class="contacts2__form-sub">
              Оставьте контакты — перезвоним и поможем с бронированием.
            </p>
            <div class="contacts2__fields">
              <input
                type="text"
                name="name"
                placeholder="Ваше имя"
                aria-label="Ваше имя"
                required
              />
              <input
                type="tel"
                name="phone"
                placeholder="Ваш телефон"
                aria-label="Ваш телефон"
                required
              />
            </div>
            <?php karpovka_form_consent('contacts-callback'); ?>
<button class="btn btn--gold" type="submit" disabled data-consent-submit>Перезвоните мне</button>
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