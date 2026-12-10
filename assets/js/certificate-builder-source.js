(() => {
  'use strict';
  const validityDates = (start, months) => {
    const last = months % 10, lastTwo = months % 100;
    const word = lastTwo >= 11 && lastTwo <= 14 ? 'месяцев' : last === 1 ? 'месяц' : last >= 2 && last <= 4 ? 'месяца' : 'месяцев';
    return {createdDate: start, months, text: 'Дата создания: ' + start.split('-').reverse().join('.') + '. Срок действия — ' + months + ' ' + word + ' с момента оформления.'};
  };
  window.karpovkaCertificateValidityDates = validityDates;
  const validityToday = (root) => {
    try {
      const parts = new Intl.DateTimeFormat('en-CA', {timeZone: root.dataset.certTimezone || 'Asia/Yekaterinburg', year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
      const get = (type) => parts.find((part) => part.type === type).value;
      return get('year') + '-' + get('month') + '-' + get('day');
    } catch {
      const offset = /^([+-])(\d{2}):(\d{2})$/.exec(root.dataset.certTimezone || '');
      if (offset) return new Date(Date.now() + (offset[1] === '-' ? -1 : 1) * (Number(offset[2]) * 60 + Number(offset[3])) * 60000).toISOString().slice(0,10);
      return new Date().toISOString().slice(0,10);
    }
  };
  let selectCounter = 0;
  const enhanceSelect = (select) => {
    const wrap = document.createElement('span');
    wrap.className = 'certificate-select';
    const trigger = document.createElement('button');
    trigger.type = 'button'; trigger.className = 'certificate-select__trigger';
    trigger.setAttribute('aria-haspopup', 'listbox'); trigger.setAttribute('aria-expanded', 'false');
    const list = document.createElement('span');
    list.className = 'certificate-select__options'; list.id = `certificate-options-${++selectCounter}`;
    list.setAttribute('role', 'listbox'); list.setAttribute('aria-label', select.dataset.selectLabel); list.hidden = true;
    trigger.setAttribute('aria-controls', list.id);
    const choices = [...select.options].map((option, index) => {
      const choice = document.createElement('button');
      choice.type = 'button'; choice.tabIndex = -1; choice.setAttribute('role', 'option');
      choice.textContent = option.textContent;
      choice.addEventListener('click', () => { select.selectedIndex = index; select.dispatchEvent(new Event('change', { bubbles: true })); close(); trigger.focus(); });
      list.append(choice); return choice;
    });
    const sync = () => {
      trigger.textContent = select.options[select.selectedIndex]?.textContent || '';
      trigger.setAttribute('aria-label', `${select.dataset.selectLabel}: ${trigger.textContent}`);
      choices.forEach((choice, index) => choice.setAttribute('aria-selected', String(index === select.selectedIndex)));
    };
    const close = () => { list.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
    const open = () => { list.hidden = false; trigger.setAttribute('aria-expanded', 'true'); choices[select.selectedIndex]?.focus(); };
    trigger.addEventListener('click', () => { if (list.hidden) open(); else close(); });
    trigger.addEventListener('keydown', (event) => {
      if (['ArrowDown', 'ArrowUp'].includes(event.key)) { event.preventDefault(); open(); }
    });
    list.addEventListener('keydown', (event) => {
      const index = choices.indexOf(document.activeElement);
      if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        event.preventDefault();
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? choices.length - 1 : (index + (event.key === 'ArrowDown' ? 1 : -1) + choices.length) % choices.length;
        choices[next].focus();
      } else if (event.key === 'Escape') { event.preventDefault(); close(); trigger.focus(); }
    });
    document.addEventListener('click', (event) => { if (!wrap.contains(event.target)) close(); });
    wrap.addEventListener('focusout', (event) => { if (!wrap.contains(event.relatedTarget)) close(); });
    select.addEventListener('change', sync);
    select.after(wrap); wrap.append(trigger, list); select.hidden = true;
    sync();
  };
  document.querySelectorAll('[data-certificate-builder]').forEach((root) => {
    const form = root.querySelector('[data-certificate-form]');
    const field = (name) => form.elements.namedItem(name);
    const status = root.querySelector('[data-cert-status]');
    const money = new Intl.NumberFormat('ru-RU');
    const track = root.querySelector('[data-cert-designs]');
    const upload = root.querySelector('[data-cert-upload]');
    const uploadStatus = root.querySelector('[data-cert-upload-status]');
    const customTile = root.querySelector('[data-cert-custom-tile]');
    const customRadio = customTile.querySelector('input');
    const removeUpload = root.querySelector('[data-cert-remove-upload]');
    let customFile = null;
    let customUrl = '';
    let readingImage = false;
    let uploadVersion = 0;
    let submittedSignature = '';
    let submitLabel = '';
    const radios = () => [...track.querySelectorAll('input[name="design"]')].filter((input) => !input.disabled);
    const stage = root.querySelector('[data-cert-preview]');
    let reservation = null;
    const mediaStatus = root.querySelector('[data-cert-background-status]');
    const write = (selector, value) => { root.querySelector(selector).textContent = value; };
    const signature = () => JSON.stringify([
      form.querySelector('input[name="design"]:checked')?.value, customRadio.checked ? customUrl : '',
      ...['amount','text_layout','recipient','wish','name','phone','email','contact'].map(name => field(name)?.value || ''),
      ...['recipient','wish'].map(name => Boolean(field(`show_${name}`)?.checked))
    ]);
    const update = () => {
      if (reservation && reservation.signature !== signature()) reservation = null;
      const selected = form.querySelector('input[name="design"]:checked');
      if (selected) {
        const preview = root.querySelector('[data-cert-preview-image]');
        if (preview.getAttribute('src') !== selected.dataset.image) { preview.src = selected.dataset.image; mediaStatus.textContent = ''; }
        preview.hidden = false;
      }
      const available = radios();
      const index = available.indexOf(selected);
      write('[data-cert-position]', index >= 0 ? `${index + 1} / ${available.length}` : 'Выберите свою фотографию');
      root.querySelector('[data-cert-prev]').disabled = index < 0 || available.length < 2;
      root.querySelector('[data-cert-next]').disabled = index < 0 || available.length < 2;
      const amount = Number(field('amount').value);
      write('[data-cert-preview-amount]', Number.isFinite(amount) && amount > 0 ? `${money.format(amount)} ₽` : 'Ваша сумма');
      stage.dataset.layout = field('text_layout').value;
      stage.dataset.longWish = String(field('wish').value.length > 180);
      ['recipient', 'wish'].forEach((name) => {
        const enabled = field(`show_${name}`).checked;
        root.querySelector(`[data-cert-option-panel="${name}"]`).hidden = !enabled;
        field(name).disabled = !enabled;
        const value = field(name).value.trim();
        write(`[data-cert-preview-${name}]`, value);
        root.querySelector(`[data-cert-preview-${name}]`).hidden = !enabled || !value;
      });
      const recipientBlock = root.querySelector('[data-cert-recipient-block]');
      recipientBlock.hidden = !field('show_recipient').checked || !field('recipient').value.trim();
      const validity = validityDates(validityToday(root), Math.max(1, Math.min(120, Number(root.dataset.certValidityMonths) || 12)));
      write('[data-cert-preview-validity]', validity.text);
      root.querySelector('[data-cert-preview-validity]').hidden = false;
      root.querySelector('[data-cert-validity-note]').hidden = false;
      const number = root.querySelector('[data-cert-preview-number]');
      if (number) number.textContent = reservation ? `№ ${reservation.number}` : '№ —';
      const message = root.querySelector('[data-cert-personal]');
      const hasWish = field('show_wish').checked && Boolean(field('wish').value.trim());
      if (message) message.hidden = false;
      stage.dataset.simple = 'false';
      write('[data-cert-count]', [...field('wish').value].length);
      root.querySelectorAll('[data-cert-amount]').forEach((button) => button.setAttribute('aria-pressed', String(Number(button.dataset.certAmount) === amount)));
      field('email').required = field('contact').value === 'email';
      if (submittedSignature && form.dataset.submitting !== 'true') {
        const submit = form.querySelector('[type="submit"]');
        if (submit) {
          submit.disabled = submittedSignature === signature();
          submit.textContent = submit.disabled ? 'Заявка принята' : submitLabel;
        }
      }
      window.karpovkaRenderCertificate?.(stage).catch(error => { mediaStatus.textContent = error.message; });
    };
    const changeBackground = (step) => {
        const available = radios();
        const index = available.findIndex((input) => input.checked);
        if (index < 0 || available.length < 2) return;
        if (readingImage) {
          uploadVersion++;readingImage=false;upload.disabled=false;upload.value='';
          uploadStatus.textContent='Выбран другой фон.';
        }
        available[(index + step + available.length) % available.length].checked = true; update();
    };
    [['[data-cert-prev]', -1], ['[data-cert-next]', 1]].forEach(([selector, step]) => {
      root.querySelector(selector).addEventListener('click', () => changeBackground(step));
    });
    track.addEventListener('change', update);
    let pointerStart = null;
    stage.addEventListener('pointerdown', (event) => {
      if (!event.isPrimary || event.button !== 0 || form.dataset.submitting === 'true') return;
      pointerStart = { x: event.clientX, y: event.clientY };
      stage.setPointerCapture(event.pointerId);
    });
    stage.addEventListener('pointerup', (event) => {
      if (!pointerStart) return;
      const dx = event.clientX - pointerStart.x, dy = event.clientY - pointerStart.y;
      pointerStart = null;
      if (Math.abs(dx) >= 45 && Math.abs(dx) > Math.abs(dy)) changeBackground(dx < 0 ? 1 : -1);
    });
    stage.addEventListener('pointercancel', () => { pointerStart = null; });
    stage.addEventListener('keydown', (event) => {
      if (['ArrowLeft','ArrowRight'].includes(event.key) && form.dataset.submitting !== 'true') { event.preventDefault(); changeBackground(event.key === 'ArrowRight' ? 1 : -1); }
    });
    root.querySelector('[data-cert-preview-image]').addEventListener('error', () => { mediaStatus.textContent = 'Фон не загрузился. Перелистните сертификат или загрузите свою фотографию.'; });
    form.querySelectorAll('[name="text_layout"]').forEach((radio) => radio.addEventListener('change', () => {
      if (!radio.checked) return;
      field('show_recipient').checked = radio.value === 'personal';
      field('show_wish').checked = radio.value !== 'center';
      if (radio.value === 'greeting') {
        const choice = root.querySelector('[data-cert-wish]');
        if (choice.options[1]) { choice.selectedIndex = 1; choice.dispatchEvent(new Event('change', {bubbles:true})); }
      }
      update();
    }));
    upload.addEventListener('change', async () => {
      const file = upload.files[0];
      if (!file) return;
      if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > Number(upload.dataset.maxSize)) {
        uploadStatus.textContent = 'Выберите JPG, PNG или WebP допустимого размера.'; upload.value = ''; return;
      }
      readingImage = true;
      const version = ++uploadVersion;
      upload.disabled = true;
      uploadStatus.textContent = 'Проверяем фотографию…';
      const objectUrl = URL.createObjectURL(file);
      try {
        const image = new Image(); image.src = objectUrl; await image.decode();
        if (version !== uploadVersion) { URL.revokeObjectURL(objectUrl); return; }
        if (image.naturalWidth > 10000 || image.naturalHeight > 10000 || image.naturalWidth * image.naturalHeight > 40000000) throw new Error('Слишком большое разрешение изображения. Выберите фотографию меньшего размера.');
        if (customUrl) URL.revokeObjectURL(customUrl);
        customUrl = objectUrl; customFile = file;
        customRadio.dataset.image = objectUrl; customRadio.disabled = false; customRadio.checked = true;
        customTile.hidden = false; removeUpload.hidden = false;
        uploadStatus.textContent = 'Ваша фотография выбрана. Текст и сумма уже отображаются на ней.';
        update();
      } catch (error) {
        URL.revokeObjectURL(objectUrl);
        if (version === uploadVersion) uploadStatus.textContent = error.message?.includes('разрешение') ? error.message : 'Не удалось открыть фотографию. Выберите другое изображение.';
      } finally {
        if (version === uploadVersion) { readingImage = false; upload.disabled = false; upload.value = ''; }
      }
    });
    removeUpload.addEventListener('click', () => {
      uploadVersion++;readingImage=false;upload.disabled=false;
      if (customRadio.checked) {
        customRadio.checked = false;
        const preset = radios().find((input) => input !== customRadio);
        if (preset) preset.checked = true;
        else { const preview = root.querySelector('[data-cert-preview-image]'); preview.removeAttribute('src'); preview.hidden = true; }
      }
      customRadio.disabled = true; customTile.hidden = true; removeUpload.hidden = true;
      if (customUrl) URL.revokeObjectURL(customUrl);
      customUrl = ''; customFile = null; customRadio.dataset.image = ''; upload.value = '';
      uploadStatus.textContent = 'Ваша фотография удалена.'; update();
    });
    window.addEventListener('pagehide', (event) => { if (!event.persisted && customUrl) URL.revokeObjectURL(customUrl); });
    root.querySelectorAll('[data-cert-amount]').forEach((button) => {
      button.addEventListener('click', () => { field('amount').value = button.dataset.certAmount; update(); });
    });
    root.querySelector('[data-cert-wish]').addEventListener('change', (event) => {
      field('wish').value = event.target.value;
      update();
      if (!event.target.value) field('wish').focus();
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (form.dataset.submitting === 'true' || (submittedSignature && submittedSignature === signature())) return;
      update();
      if (readingImage) { status.textContent = 'Дождитесь проверки фотографии.'; return; }
      const selected = form.querySelector('input[name="design"]:checked');
      if (!selected || (selected === customRadio && !customFile)) { status.textContent = 'Выберите оформление или загрузите свою фотографию.'; return; }
      const phone = field('phone').value.replace(/\D/g, '');
      if (!/^7\d{10}$/.test(phone)) {
        status.textContent = 'Введите телефон полностью: +7 (000) 000 00 00.';
        field('phone').focus();
        return;
      }
      const button = form.querySelector('[type="submit"]');
      const original = button.textContent;
      submitLabel = original;
      button.disabled = true;
      form.dataset.submitting = 'true';
      button.textContent = 'Отправляем заявку…';
      status.textContent = '';
      let disabledState = null;
      try {
        if (!window.karpovkaCertificates) throw new Error('Обновите страницу и попробуйте ещё раз.');
        const body = new FormData(form);
        body.delete('custom_background');
        if (selected === customRadio) body.set('custom_background', customFile, customFile.name);
        body.set('action', 'karpovka_certificate_order');
        body.set('nonce', window.karpovkaCertificates.nonce);
        disabledState = new Map([...form.querySelectorAll('input, select, textarea, button')].map((input) => [input, input.disabled]));
        disabledState.forEach((wasDisabled, input) => { input.disabled = true; });
        body.set('show_validity', '1');
        // Настоящий номер записи получаем до снимка, чтобы PNG и заявка совпадали.
        if (!reservation || reservation.expires <= Date.now() / 1000) {
          status.textContent = 'Присваиваем номер сертификата…';
          const prepare = new FormData(form);
          for (const name of ['amount','design','text_layout','recipient','wish','name','phone','email','contact','consent','page_id','website','show_recipient','show_wish']) {
            const value = body.get(name); if (value !== null) prepare.set(name, value);
          }
          prepare.delete('custom_background');
          prepare.set('action', 'karpovka_certificate_order');
          prepare.set('nonce', window.karpovkaCertificates.nonce);
          prepare.set('show_validity', '1'); prepare.set('reserve_number', '1');
          const preparedResponse = await fetch(window.karpovkaCertificates.url, {method:'POST',body:prepare,credentials:'same-origin'});
          const prepared = await preparedResponse.json();
          if (!prepared.success || !prepared.data?.reservation) throw new Error(prepared.data?.message || 'Не удалось присвоить номер сертификата. Попробуйте ещё раз.');
          reservation = prepared.data.reservation;
          reservation.signature = signature();
          update();
          disabledState.forEach((wasDisabled, input) => { input.disabled = true; });
        }
        body.set('reserved_id', String(reservation.id));
        body.set('reserved_token', reservation.token);
        body.set('render_certificate_number', reservation.number);
        status.textContent = 'Сохраняем оформление сертификата…';
        body.set('render_created_date', validityToday(root));
        body.set('render_validity_months', root.dataset.certValidityMonths || '12');
        const postLimit = Number(window.karpovkaCertificates.maxPostBytes) || 0;
        const customSize = selected === customRadio ? customFile.size : 0;
        if (postLimit > 0 && customSize + 131072 > postLimit) throw new Error('Фотография превышает лимит загрузки. Загрузите фотографию меньшего размера.');
        try {
          if (typeof window.karpovkaCaptureCertificate !== 'function') throw new Error('Модуль подготовки изображения недоступен.');
          const artwork = await window.karpovkaCaptureCertificate(stage);
          if (postLimit > 0 && artwork.size + customSize + 131072 > postLimit) throw new Error('Изображение вместе с фотографией превышает лимит загрузки.');
          body.set('certificate_artwork', artwork, 'certificate.png');
          body.set('artwork_version', '2');
        } catch (captureError) {
          // Отсутствие картинки не должно лишать администратора самой заявки.
          body.delete('certificate_artwork');
          body.set('artwork_version', 'fallback');
          body.set('artwork_error', String(captureError.message || 'Не удалось подготовить изображение.').slice(0, 500));
        }
        status.textContent = 'Отправляем заявку…';
        const response = await fetch(window.karpovkaCertificates.url, { method: 'POST', body, credentials: 'same-origin' });
        let result;
        try { result = await response.json(); }
        catch (_) { throw new Error('Сервер не смог обработать заявку. Повторите отправку или свяжитесь с администратором.'); }
        if (!result.success) throw new Error(result.data?.message || 'Не удалось отправить заявку. Попробуйте ещё раз.');
        status.textContent = result.data.message;
        disabledState.forEach((wasDisabled, input) => { input.disabled = wasDisabled; });
        form.dataset.submitting = 'false';
        submittedSignature = signature();
        update();
        status.focus();
      } catch (error) {
        disabledState?.forEach((wasDisabled, input) => { input.disabled = wasDisabled; });
        status.textContent = error instanceof TypeError ? 'Нет связи с сервером. Проверьте подключение и попробуйте ещё раз.' : error.message;
        button.disabled = false;
        button.textContent = original;
        form.dataset.submitting = 'false';
        status.focus();
      }
    });
    root.querySelectorAll('[data-cert-select]').forEach(enhanceSelect);
    update();
    const follow = root.querySelector('[data-cert-follow]');
    const inner = follow?.querySelector('.certificate-builder__preview-inner');
    if (follow && inner) {
      let scheduled = false;
      let top = 102;
      const measureHeader = () => {
        const header = document.querySelector('#nav');
        const rect = header?.getBoundingClientRect();
        top = Math.max(0, header?.offsetHeight || rect?.height || rect?.bottom || 0) + 12;
        follow.style.setProperty('--cert-follow-top', `${top}px`);
      };
      const placePreview = () => {
        scheduled = false;
        if (window.innerWidth <= 900) {
          inner.style.setProperty('--cert-preview-offset', '0px');
          return;
        }
        const bounds = follow.getBoundingClientRect();
        const height = inner.getBoundingClientRect().height;
        // Элемент остаётся в потоке: его высота и ширина не меняются при закреплении.
        const offset = Math.min(Math.max(0, top - bounds.top), Math.max(0, bounds.height - height));
        inner.style.setProperty('--cert-preview-offset', `${offset}px`);
      };
      const schedule = () => { if (!scheduled) { scheduled = true; requestAnimationFrame(placePreview); } };
      window.addEventListener('scroll', schedule, {passive:true});
      window.addEventListener('resize', () => { measureHeader(); schedule(); });
      form.addEventListener('input', schedule);
      form.addEventListener('change', schedule);
      if ('ResizeObserver' in window) new ResizeObserver(schedule).observe(inner);
      measureHeader();
      schedule();
    }
  });
})();
