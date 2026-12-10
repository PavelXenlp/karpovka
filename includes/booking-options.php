<?php if (!defined('ABSPATH')) exit; ?>
<div class="site-modal__field booking-range" data-booking-range>
  <label class="site-modal__label" for="bk-date"><?php echo $m_date_l ?? 'Желаемые даты'; ?></label>
  <input class="site-modal__input" type="text" id="bk-date" name="date" placeholder="ДД.ММ.ГГ–ДД.ММ.ГГ" readonly data-range-display aria-expanded="false" aria-controls="booking-range-calendar" aria-label="Выбрать даты заезда и выезда">
  <input type="hidden" name="checkin" data-range-start>
  <input type="hidden" name="checkout" data-range-end>
  <div class="booking-range__panel" id="booking-range-calendar" data-range-panel role="dialog" aria-label="Выбор дат" hidden>
    <div class="booking-range__head">
      <button type="button" data-range-prev aria-label="Предыдущий месяц">‹</button>
      <strong data-range-month aria-live="polite"></strong>
      <button type="button" data-range-next aria-label="Следующий месяц">›</button>
    </div>
    <p class="booking-range__hint" data-range-hint aria-live="polite">Выберите дату заезда</p>
    <div class="booking-range__week" aria-hidden="true"><span>Пн</span><span>Вт</span><span>Ср</span><span>Чт</span><span>Пт</span><span>Сб</span><span>Вс</span></div>
    <div class="booking-range__days" data-range-grid role="group" aria-label="Дни месяца"></div>
    <div class="booking-range__footer"><button type="button" data-range-clear>Очистить</button><button type="button" data-range-close>Готово</button></div>
  </div>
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
