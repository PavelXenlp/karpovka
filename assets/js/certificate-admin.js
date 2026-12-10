(() => {
  'use strict';
  document.querySelectorAll('[data-certificate-designs-editor]').forEach((source) => {
    if (source.dataset.ready) return;
    source.dataset.ready = '1';
    const wrap = document.createElement('div');
    const list = document.createElement('div');
    list.style.cssText = 'display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin:16px 0';
    const add = document.createElement('button');
    add.type = 'button'; add.className = 'button'; add.textContent = 'Добавить оформление';
    const addImages = document.createElement('button');
    addImages.type = 'button'; addImages.className = 'button button-primary'; addImages.textContent = 'Добавить изображения из медиатеки';
    addImages.style.marginRight = '10px';
    source.closest('p').after(wrap);
    wrap.append(list, addImages, add);
    source.hidden = true;
    const sync = () => {
      source.value = [...list.children].map((card) => [...card.querySelectorAll('input')].map((input) => input.value.replace(/[|\r\n]/g, ' ').trim()).join(' | ')).join('\n');
    };
    const row = (values) => {
      const card = document.createElement('div');
      card.style.cssText = 'padding:12px;border:1px solid #c3c4c7;background:#fff;min-width:0';
      const image = document.createElement('img');
      image.src = values[3] || ''; image.alt = ''; image.style.cssText = 'width:100%;height:130px;object-fit:cover;background:#eee';
      card.append(image);
      const inputs = [];
      ['ID оформления (латиницей, уникальный)', 'Название для администратора (необязательно)', 'Категория', 'URL изображения'].forEach((text, i) => {
        const label = document.createElement('label'); label.style.cssText = 'display:block;margin:8px 0';
        label.textContent = text;
        const input = document.createElement('input'); input.type = 'text'; input.value = values[i] || ''; input.style.width = '100%';
        if (i === 2) { label.hidden = true; input.type = 'hidden'; }
        label.append(input); card.append(label); inputs.push(input);
        input.addEventListener('input', () => { if (i === 3) image.src = input.value; sync(); });
      });
      const choose = document.createElement('button'); choose.type = 'button'; choose.className = 'button'; choose.textContent = 'Выбрать изображение';
      choose.addEventListener('click', () => {
        if (!window.wp?.media) return;
        const picker = window.wp.media({ title: 'Фон сертификата', button: { text: 'Использовать этот фон' }, library: { type: 'image' }, multiple: false });
        picker.on('select', () => { const attachment = picker.state().get('selection').first().toJSON(); inputs[3].value = attachment.url; image.src = attachment.url; sync(); });
        picker.open();
      });
      const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'button-link-delete'; remove.textContent = 'Удалить оформление'; remove.style.cssText = 'display:block;margin-top:12px';
      remove.addEventListener('click', () => { card.remove(); sync(); });
      const moveUp = document.createElement('button'); moveUp.type = 'button'; moveUp.className = 'button'; moveUp.textContent = 'Выше'; moveUp.style.margin = '10px 6px 0 0';
      const moveDown = document.createElement('button'); moveDown.type = 'button'; moveDown.className = 'button'; moveDown.textContent = 'Ниже';
      moveUp.addEventListener('click', () => { if (card.previousElementSibling) list.insertBefore(card, card.previousElementSibling); sync(); });
      moveDown.addEventListener('click', () => { if (card.nextElementSibling) list.insertBefore(card.nextElementSibling, card); sync(); });
      const order = document.createElement('div'); order.append(moveUp, moveDown);
      card.append(choose, order, remove); list.append(card);
    };
    source.value.split(/\r?\n/).forEach((line) => { const values = line.split('|').map((v) => v.trim()); if (values.length === 4) row(values); });
    add.addEventListener('click', () => { row([`design-${Date.now()}`, 'Новое оформление', 'Природа', '']); sync(); });
    addImages.addEventListener('click', () => {
      if (!window.wp?.media) return;
      const picker = window.wp.media({ title: 'Добавить фоны сертификата', button: { text: 'Добавить выбранные фоны' }, library: { type: 'image' }, multiple: true });
      picker.on('select', () => {
        picker.state().get('selection').toJSON().forEach((image, index) => row([`design-${Date.now()}-${index}`, image.title || 'Оформление сертификата', '', image.url]));
        sync();
      });
      picker.open();
    });
    source.form?.addEventListener('submit', sync);
  });
})();
