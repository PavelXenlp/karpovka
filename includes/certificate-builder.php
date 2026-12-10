<?php
$v = karpovka_certificate_settings(get_the_ID());
$designs = karpovka_certificate_designs($v);
$first = $designs ? reset($designs) : null;
$upload_limit = karpovka_certificate_upload_limit();
$amounts = array_values(array_filter(array_map('absint', explode(',', $v['amounts'])), static function ($a) use ($v) { return $a >= $v['min_amount'] && $a <= $v['max_amount']; }));
$initial_amount = $amounts[0] ?? (int)$v['min_amount'];
$wishes = array_values(array_filter(array_map('trim', preg_split('/\R/u', $v['wishes']))));
$privacy = function_exists('get_privacy_policy_url') ? get_privacy_policy_url() : '';
if (!$privacy) $privacy = home_url('/confidentiality/');
?>
<section class="certificate-builder section" id="gift-one" data-certificate-builder data-cert-validity-months="<?php echo (int)$v['validity_months']; ?>" data-cert-timezone="<?php echo esc_attr(current_datetime()->getTimezone()->getName()); ?>" data-cert-today="<?php echo esc_attr(current_datetime()->format('Y-m-d')); ?>">
 <div class="container">
  <header class="section-head section-head--center">
   <p class="eyebrow"><?php echo esc_html($v['eyebrow']); ?></p>
   <h2 class="section-title"><?php echo wp_kses_post($v['title']); ?></h2>
   <p class="section-sub"><?php echo wp_kses_post($v['lead']); ?></p>
  </header>
  <form data-form-key="certificate-builder" class="certificate-builder__layout" data-certificate-form enctype="multipart/form-data">
   <div class="certificate-builder__controls">
    <fieldset><legend><span>01</span> Выберите оформление</legend>
     <p class="certificate-builder__hint">Листайте сертификаты стрелками или свайпом на предпросмотре. Выберите готовый фон или загрузите свою фотографию.</p>
     <div class="certificate-builder__designs" data-cert-designs hidden>
      <?php foreach ($designs as $design) : ?><label class="certificate-design">
       <input type="radio" name="design" value="<?php echo esc_attr($design['id']); ?>" data-image="<?php echo esc_url($design['url']); ?>" <?php checked($design['id'], $first['id']); ?> required>
      </label><?php endforeach; ?>
      <label class="certificate-design" data-cert-custom-tile hidden>
       <input type="radio" name="design" value="__custom" data-image="" disabled required>
      </label>
     </div>
     <div class="certificate-upload">
      <label class="certificate-upload__button"><span aria-hidden="true">＋</span> Загрузить свою фотографию<input type="file" name="custom_background" accept="image/jpeg,image/png,image/webp" data-cert-upload data-max-size="<?php echo (int)$upload_limit; ?>"></label>
      <button type="button" class="certificate-upload__remove" data-cert-remove-upload hidden>Удалить мою фотографию</button>
      <p class="certificate-builder__hint">JPG, PNG или WebP до <?php echo esc_html(round($upload_limit / 1048576, 1)); ?> МБ. Лучше всего подойдёт горизонтальное изображение.</p>
      <p class="certificate-upload__status" data-cert-upload-status role="status" aria-live="polite"></p>
     </div>
    </fieldset>
    <fieldset><legend><span>02</span> Укажите сумму</legend>
     <div class="certificate-builder__amounts" role="group" aria-label="Быстрый выбор суммы">
      <?php foreach ($amounts as $amount) : ?><button type="button" data-cert-amount="<?php echo (int)$amount; ?>" aria-pressed="<?php echo $amount === $initial_amount ? 'true' : 'false'; ?>"><?php echo esc_html(number_format($amount, 0, '.', ' ')); ?> ₽</button><?php endforeach; ?>
     </div>
     <label class="certificate-field">Или своя сумма, ₽<input type="number" inputmode="numeric" name="amount" min="<?php echo (int)$v['min_amount']; ?>" max="<?php echo (int)$v['max_amount']; ?>" step="1" value="<?php echo (int)$initial_amount; ?>" required></label>
     <p class="certificate-builder__hint">От <?php echo esc_html(number_format($v['min_amount'], 0, '.', ' ')); ?> до <?php echo esc_html(number_format($v['max_amount'], 0, '.', ' ')); ?> ₽</p>
    </fieldset>
    <fieldset><legend><span>03</span> Выберите оформление текста</legend>
     <div class="certificate-layouts" role="group" aria-label="Расположение текста">
      <label><input type="radio" name="text_layout" value="center" checked><span><b>Номинал по центру</b><small>Крупная золотая сумма</small></span></label>
      <label><input type="radio" name="text_layout" value="personal"><span><b>Личное поздравление</b><small>Ваши слова слева</small></span></label>
      <label><input type="radio" name="text_layout" value="greeting"><span><b>Готовое пожелание</b><small>Тёплые слова по центру</small></span></label>
     </div>
     <div class="certificate-options">
      <label><input type="checkbox" name="show_recipient" value="1"> Добавить имя получателя</label>
      <label><input type="checkbox" name="show_wish" value="1"> Добавить поздравление</label>
      <input type="hidden" name="show_validity" value="1">
     </div>
     <div data-cert-option-panel="recipient" hidden><label class="certificate-field">Кому<input type="text" name="recipient" placeholder="Имя получателя" maxlength="80" disabled></label></div>
     <div data-cert-option-panel="wish" hidden>
     <label class="certificate-field">Пожелание<select data-cert-wish data-cert-select data-select-label="Пожелание"><option value="">Написать самостоятельно</option><?php foreach ($wishes as $i => $wish) : ?><option value="<?php echo esc_attr($wish); ?>">Вариант <?php echo (int)$i+1; ?> — <?php echo esc_html(mb_substr($wish, 0, 55)); ?>…</option><?php endforeach; ?></select></label>
     <label class="certificate-field">Ваш текст<textarea name="wish" rows="4" maxlength="350" placeholder="Напишите несколько тёплых слов"></textarea></label>
     <p class="certificate-builder__hint"><span data-cert-count>0</span> / 350 символов</p>
     </div>
     <p class="certificate-builder__hint" data-cert-validity-note>Дата оформления и срок действия всегда указаны на сертификате. Срок считается с момента оформления. Изменения на сайте не затрагивают ранее оформленные сертификаты.</p>
    </fieldset>
    <fieldset id="certificate-order"><legend><span>04</span> Оформите заявку</legend>
     <div class="certificate-builder__row">
      <label class="certificate-field">Контактное имя *<input name="name" autocomplete="name" maxlength="100" required></label>
      <label class="certificate-field">Телефон *<input type="tel" name="phone" autocomplete="tel" placeholder="+7 (000) 000 00 00" required></label>
     </div>
     <label class="certificate-field">Как удобнее связаться?<select name="contact" data-cert-select data-select-label="Способ связи"><option value="phone">По телефону</option><option value="email">По электронной почте</option></select></label>
     <label class="certificate-field">Электронная почта<input type="email" name="email" autocomplete="email" maxlength="180" placeholder="mail@example.ru"></label>
     <label class="certificate-builder__trap" aria-hidden="true">Сайт<input name="website" tabindex="-1" autocomplete="off"></label>
     <label class="certificate-builder__consent"><input type="checkbox" name="consent" value="1" required><span>Я согласен с <a href="<?php echo esc_url($privacy); ?>" target="_blank" rel="noopener">политикой обработки персональных данных</a> и даю согласие на обработку данных для оформления заявки.</span></label>
     <button class="btn btn--gold" type="submit"><?php echo esc_html($v['button']); ?></button>
     <p class="certificate-builder__hint"><?php echo wp_kses_post($v['note']); ?></p>
     <p class="certificate-builder__status" role="status" aria-live="polite" tabindex="-1" data-cert-status></p>
    </fieldset>
   </div>
   <aside class="certificate-builder__preview" data-cert-follow>
    <div class="certificate-builder__preview-inner">
    <div class="certificate-builder__preview-head"><p class="eyebrow">Ваш подарок</p><span>Предпросмотр</span></div>
    <div class="certificate-preview" data-cert-preview data-layout="center" tabindex="0" role="region" aria-label="Предпросмотр сертификата. Стрелки влево и вправо меняют фон.">
     <img <?php if ($first) : ?>src="<?php echo esc_url($first['url']); ?>"<?php else : ?>hidden<?php endif; ?> alt="Выбранное оформление сертификата" data-cert-preview-image draggable="false" width="900" height="600">
     <img class="certificate-preview__logo" src="<?php echo esc_url(get_template_directory_uri().'/assets/img/logo.png'); ?>" alt="Карповка" draggable="false">
     <div class="certificate-preview__copy">
      <span class="certificate-preview__label">Подарочный сертификат</span>
      <strong data-cert-preview-amount><?php echo esc_html(number_format($initial_amount, 0, '.', ' ')); ?> ₽</strong>
      <div class="certificate-preview__personal" data-cert-personal>
      <p data-cert-preview-wish hidden></p>
      <small class="certificate-preview__validity" data-cert-preview-validity><?php echo esc_html(karpovka_certificate_validity_text($v)); ?></small>
      </div>
     <div class="certificate-preview__recipient" data-cert-footer>
      <div data-cert-recipient-block hidden><small>Получатель</small><span data-cert-preview-recipient hidden></span></div>
      <span class="certificate-preview__number" data-cert-preview-number>№ —</span>
     </div>
     </div>
    </div>
    <div class="certificate-builder__gallery-nav">
     <span data-cert-position aria-live="polite"><?php echo $designs ? '1 / '.count($designs) : 'Загрузите свою фотографию'; ?></span>
     <div><button type="button" data-cert-prev aria-label="Предыдущее оформление">←</button><button type="button" data-cert-next aria-label="Следующее оформление">→</button></div>
    </div>
    <p class="certificate-builder__hint" data-cert-background-status role="status"></p>
    <p class="certificate-builder__hint">Предпросмотр оформления. Условия использования и окончательный вид сертификата подтвердит администратор.</p>
    </div>
   </aside>
   <input type="hidden" name="page_id" value="<?php echo (int)get_the_ID(); ?>">
  </form>
 </div>
</section>
