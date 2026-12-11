<?php if (!defined('ABSPATH')) exit; ?>
<div class="site-modal__row">
  <div class="site-modal__field"><label class="site-modal__label" for="bk-checkin">Дата заезда</label><input class="site-modal__input" id="bk-checkin" name="checkin" type="date" min="<?php echo esc_attr(karpovka_form_today()); ?>"></div>
  <div class="site-modal__field"><label class="site-modal__label" for="bk-checkout">Дата выезда</label><input class="site-modal__input" id="bk-checkout" name="checkout" type="date" min="<?php echo esc_attr(karpovka_form_tomorrow()); ?>"></div>
</div>
<div class="site-modal__field booking__field--guests" data-booking-guests>
  <label class="site-modal__label" id="modal-guests-label"><?php echo $m_guests_l ?? 'Количество гостей'; ?></label>
  <button class="booking__guests-trigger site-modal__input" type="button" aria-expanded="false" aria-controls="modal-guests-panel" aria-labelledby="modal-guests-label modal-guests-summary" data-booking-guests-toggle>
    <span id="modal-guests-summary" data-booking-guests-summary>2 взрослых, 1 номер</span><span class="booking__guests-chevron" aria-hidden="true"></span>
  </button>
  <div class="booking-guests" id="modal-guests-panel" hidden data-booking-guests-panel>
    <div class="booking-guests__head"><strong>Количество гостей</strong><button type="button" class="booking-guests__close" aria-label="Закрыть выбор гостей" data-booking-guests-close>×</button></div>
    <div class="booking-guests__rooms" data-booking-rooms></div>
    <div class="booking-guests__footer"><button type="button" class="booking-guests__add" data-booking-room-add>Добавить номер</button><button type="button" class="booking-guests__done" data-booking-guests-done>Готово</button></div>
  </div>
  <input type="hidden" name="guests" value="2 взрослых, 1 номер" data-booking-guests-value>
  <input type="hidden" name="rooms_count" value="1" data-booking-rooms-count>
</div>
