/* Общая отправка форм. Сертификаты используют собственный обработчик. */
(() => {
  'use strict';
  const config = window.karpovkaSubmissions;
  if (!config) return;
  const selector = 'form[data-callback-form], form[data-booking-form], form[data-site-review], form#site-callback-form, form#site-booking-form';
  const token = () => window.crypto?.randomUUID?.() || Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + '-request';
  const contexts = new WeakMap();
  let pendingContext = null;
  const clean = (value) => String(value || '').replace(/\s+/g, ' ').trim().slice(0, 300);
  const heading = (element) => clean(element?.querySelector('h1, h2, h3')?.textContent);
  const formContext = (form) => contexts.get(form) || {
    form_key: form.dataset.formKey || '',
    request_subject: clean(form.querySelector('[name="house"]')?.value) || heading(form.closest('section')) || clean(config.pageTitle),
    request_section: heading(form.closest('section')),
    trigger_label: clean(form.querySelector('[type="submit"]')?.textContent),
  };
  document.addEventListener('click', (event) => {
    const target = event.target;
    const closer = target.closest?.('.site-modal__close, .site-modal__overlay, [data-site-modal-close]');
    if (closer) {
      const form = closer.closest('.site-modal')?.querySelector('form');
      if (form) contexts.delete(form);
      pendingContext = null;
      return;
    }
    const trigger = target.closest?.('.js-open-modal-booking, .js-open-modal-callback, [data-open-site-modal], [data-spa-modal-book], [data-acc-modal-book], [data-offers-modal-book], .dining-modal__cta, .events-modal__cta, .act-modal__cta');
    if (!trigger) return;
    const info = trigger.closest('.spa-prog-modal, .bath-modal, .dining-modal, .act-modal, .events-modal, .offers-modal, .acc-modal');
    const section = trigger.closest('section');
    let context = {request_subject: heading(info) || heading(trigger.closest('article')) || heading(section) || clean(config.pageTitle),
      request_section: heading(info) || heading(section), trigger_label: clean(trigger.textContent)};
    if (!info && pendingContext && Date.now() - pendingContext.time < 300000 && section?.id === pendingContext.target) context = pendingContext.value;
    const mode = trigger.matches('.js-open-modal-callback, [data-open-site-modal="callback"]') ? 'callback' : 'booking';
    const direct = trigger.matches('.js-open-modal-booking, .js-open-modal-callback, [data-open-site-modal]');
    if (direct) {
      const form = document.getElementById('site-' + mode + '-form');
      if (form) contexts.set(form, {...context, form_key: form.dataset.formKey || mode + '-modal'});
    } else {
      const href = trigger.getAttribute('href') || '';
      if (href.startsWith('#') && href.length > 1) {
        pendingContext = {value: context, target: href.slice(1), time: Date.now()};
        const form = document.getElementById(href.slice(1))?.querySelector('form');
        if (form) contexts.set(form, {...context, form_key: form.dataset.formKey || ''});
      }
    }
  }, true);
  const message = (form, text, error = false) => {
    let node = form.querySelector('[data-submission-message]');
    if (!node) {
      node = document.createElement('p');
      node.dataset.submissionMessage = '';
      node.className = 'site-submission-message';
      node.setAttribute('role', 'status');
      node.setAttribute('aria-live', 'polite');
      form.append(node);
    }
    node.classList.toggle('is-error', error);
    node.textContent = text;
  };
  document.querySelectorAll(selector).forEach((form) => {
    const trap = document.createElement('input');
    trap.type = 'text'; trap.name = 'website'; trap.tabIndex = -1; trap.autocomplete = 'off';
    trap.hidden = true; trap.setAttribute('aria-hidden', 'true');
    form.append(trap);
  });

  const refreshRating = (group, preview = null) => {
    const selected = group.querySelector('input:checked');
    const value = preview ?? Number(selected?.value || 0);
    group.querySelectorAll('.site-review-rating__choice').forEach((choice) => {
      choice.classList.toggle('is-filled', Number(choice.querySelector('input').value) <= value);
    });
    const caption = group.querySelector('[data-rating-caption]');
    if (caption) caption.textContent = selected ? 'Ваша оценка: ' + selected.value + ' из 5' : 'Выберите оценку от 1 до 5';
  };
  document.querySelectorAll('[data-site-rating]').forEach((group) => {
    group.addEventListener('change', () => refreshRating(group));
    group.querySelectorAll('.site-review-rating__choice').forEach((choice) => {
      choice.addEventListener('pointerenter', () => refreshRating(group, Number(choice.querySelector('input').value)));
    });
    group.addEventListener('pointerleave', () => refreshRating(group));
    refreshRating(group);
  });

  // Единая отправка срабатывает до локальных обработчиков валидации формы.
  document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches(selector) || form.matches('[data-certificate-form]')) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    if (form.dataset.submitting === '1') return;
    if (window.karpovkaForms ? !window.karpovkaForms.validate(form) : !form.reportValidity()) return;
    const range = form.querySelector('[data-booking-range]')?.karpovkaRange;
    if (range && !range.isComplete()) { message(form, 'Выберите дату выезда.', true); range.open(); return; }
    const values = new FormData(form);
    const phoneField = form.querySelector('[name="phone"]');
    if (phoneField && !/^[78]\d{10}$/.test(String(values.get('phone') || '').replace(/\D/g, ''))) {
      message(form, 'Введите телефон полностью: +7 (000) 000 00 00.', true);
      phoneField.focus(); return;
    }

    // Форма выбора дат сначала получает контакт через уже существующее окно.
    if (form.matches('[data-booking-form]') && !form.querySelector('[name="name"]')) {
      const modalForm = document.getElementById('site-booking-form');
      const checkin = String(values.get('checkin') || '');
      const checkout = String(values.get('checkout') || '');
      if (!checkin || !checkout || checkout <= checkin) {
        message(form, 'Выберите даты: выезд должен быть позже заезда.', true); return;
      }
      if (!modalForm) { message(form, 'Оставьте заявку по телефону: +7 (985) 020-02-03.', true); return; }
      const trigger = document.createElement('button');
      trigger.type = 'button'; trigger.hidden = true;
      trigger.setAttribute('data-open-site-modal', 'booking');
      document.body.append(trigger); trigger.click(); trigger.remove();
      contexts.set(modalForm, formContext(form));
      const set = (name, value) => {
        let field = modalForm.querySelector('[name="' + name + '"]');
        if (!field) { field = document.createElement('input'); field.type = 'hidden'; field.name = name; modalForm.append(field); }
        field.value = value;
      };
      ['checkin', 'checkout', 'guests', 'rooms_count', 'house','phone'].forEach((name) => set(name, String(values.get(name) || '')));
      const modalRange = modalForm.querySelector('[data-booking-range]')?.karpovkaRange;
      if (modalRange) modalRange.setRange(checkin, checkout);
      const roomInputs = Array.from(form.querySelectorAll('[data-booking-room]'));
      const rooms = roomInputs.map((room) => ({adults: Number(room.querySelector('[data-booking-input="adults"]').value), children: Number(room.querySelector('[data-booking-input="children"]').value)}));
      modalForm.querySelector('[data-booking-guests]')?.karpovkaGuests?.setRooms(rooms);
      modalForm.querySelector('[name="name"]')?.focus();
      return;
    }
    let type = form.matches('[data-site-review], .r-form') ? 'review' : 'callback';
    if (form.matches('[data-booking-form], #site-booking-form') || values.get('checkin') || values.get('format')) type = 'booking';
    else if (type !== 'review' && form.closest('.f-form')) type = 'question';
    else if (type !== 'review' && form.querySelector('textarea')) type = 'contact';
    const explicitType = {'site-review':'review','faq-question':'question','feedback':'contact','accommodation-selection':'booking','house-booking':'booking','hero-booking':'booking','contacts-callback':'callback','callback-modal':'callback','booking-modal':'booking'}[form.dataset.formKey];
    if (explicitType) type = explicitType;
    if (form.dataset.formKey === 'service-request') type = 'service';
    values.set('form_type', type);
    const context = formContext(form);
    if (form.dataset.formKey === 'service-request') {
      context.form_key = 'service-request';
      context.request_subject = clean(values.get('message')) || clean(config.pageTitle);
    }
    for (const [key, value] of Object.entries(context)) values.set(key, clean(value));
    values.set('action', 'karpovka_site_submission');
    values.set('nonce', config.nonce);
    values.set('page_id', String(config.pageId || 0));
    form.dataset.requestToken ||= token();
    values.set('request_token', form.dataset.requestToken);
    const button = form.querySelector('[type="submit"]');
    const label = button?.textContent;
    form.dataset.submitting = '1';
    if (button) { button.disabled = true; button.textContent = 'Отправляем…'; }
    form.setAttribute('aria-busy', 'true');
    form.querySelector('[data-submission-message]')?.remove();
    try {
      const response = await fetch(config.url, {method: 'POST', body: values, credentials: 'same-origin'});
      const result = await response.json();
      if (!response.ok || !result.success) {
        window.karpovkaForms?.showErrors(form,result.data?.fields||{});
        throw new Error(result.data?.message || 'Не удалось отправить форму. Повторите попытку.');
      }
      form.reset();
      contexts.delete(form);
      pendingContext = null;
      delete form.dataset.requestToken;
      form.querySelectorAll('[data-site-rating]').forEach((group) => refreshRating(group));
      window.karpovkaShowSubmissionSuccess?.(form);
    } catch (error) {
      message(form, error instanceof SyntaxError || error instanceof TypeError ? 'Не удалось связаться с сервером. Данные сохранены в форме — попробуйте ещё раз.' : error.message, true);
    } finally {
      form.dataset.submitting = '0';
      form.removeAttribute('aria-busy');
      if (button) { button.disabled = false; button.textContent = label; }
      window.karpovkaForms?.sync(form);
    }
  }, true);
})();
