(() => {
  'use strict';
  const pad = (value) => String(value).padStart(2, '0');
  const iso = (date) => date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
  const parse = (value) => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) return null;
    const [y, m, d] = value.split('-').map(Number);
    const date = new Date(y, m - 1, d, 12);
    return iso(date) === value ? date : null;
  };
  const short = (value) => { const date = parse(value); return date ? pad(date.getDate()) + '.' + pad(date.getMonth() + 1) + '.' + String(date.getFullYear()).slice(-2) : ''; };
  const rangeText = (start, end) => start && end ? short(start) + '-' + short(end) : '';
  const choose = (start, end, day) => !start || end || day <= start ? {start: day, end: ''} : {start, end: day};
  const monthDays = (year, month) => {
    const first = new Date(year, month, 1, 12);
    const offset = (first.getDay() + 6) % 7;
    return Array.from({length: 42}, (_, index) => new Date(year, month, 1 - offset + index, 12));
  };
  window.karpovkaBookingRangeMath = {parse, short, rangeText, choose, monthDays};
  document.querySelectorAll('[data-booking-range]').forEach((picker) => {
    const form = picker.closest('form');
    const input = picker.querySelector('[name="date"]');
    const arrival = picker.querySelector('[name="checkin"]');
    const departure = picker.querySelector('[name="checkout"]');
    const panel = picker.querySelector('[data-range-panel]');
    const grid = picker.querySelector('[data-range-grid]');
    const title = picker.querySelector('[data-range-month]');
    const hint = picker.querySelector('[data-range-hint]');
    const previous = picker.querySelector('[data-range-prev]');
    const today = iso(new Date());
    let start = '', end = '', preview = '';
    let view = new Date();
    const paint = () => {
      const last = end || preview;
      grid.querySelectorAll('[data-range-day]').forEach((button) => {
        const day = button.dataset.rangeDay;
        button.classList.toggle('is-between', Boolean(start && last && day >= start && day <= last));
        button.classList.toggle('is-start', day === start);
        button.classList.toggle('is-end', day === end);
        button.setAttribute('aria-pressed', day === start || day === end ? 'true' : 'false');
      });
    };
    const sync = () => {
      arrival.value = start;
      departure.value = end;
      input.value = rangeText(start, end) || (start ? short(start) + ' — выберите выезд' : '');
      hint.textContent = start && !end ? 'Теперь выберите дату выезда' : 'Выберите дату заезда, затем дату выезда';
      picker.querySelector('[data-range-close]').disabled = Boolean(start && !end);
    };
    const render = () => {
      title.textContent = view.toLocaleDateString('ru-RU', {month: 'long', year: 'numeric'});
      previous.disabled = view.getFullYear() * 12 + view.getMonth() <= new Date().getFullYear() * 12 + new Date().getMonth();
      grid.replaceChildren(...monthDays(view.getFullYear(), view.getMonth()).map((date) => {
        const button = document.createElement('button');
        const day = iso(date);
        button.type = 'button'; button.dataset.rangeDay = day;
        button.textContent = String(date.getDate());
        button.disabled = day < today;
        button.className = 'booking-range__day';
        button.classList.toggle('is-other-month', date.getMonth() !== view.getMonth());
        button.classList.toggle('is-today', day === today);
        button.setAttribute('aria-label', date.toLocaleDateString('ru-RU', {day: 'numeric', month: 'long', year: 'numeric'}));
        return button;
      }));
      paint();
    };
    const close = (focus = false) => {
      panel.hidden = true; input.setAttribute('aria-expanded', 'false'); preview = '';
      if (focus) input.focus();
    };
    const open = () => {
      panel.hidden = false; input.setAttribute('aria-expanded', 'true');
      const selected = parse(start);
      if (selected) view = selected;
      render();
    };
    picker.karpovkaRange = {
      setRange(from, to) {
        start = parse(from) ? from : '';
        end = start && parse(to) && to > start ? to : '';
        preview = ''; sync(); render();
      },
      isComplete: () => !start || Boolean(end), open,
    };
    input.addEventListener('click', () => panel.hidden ? open() : close());
    input.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); open(); grid.querySelector('button:not(:disabled)')?.focus(); }
    });
    picker.querySelector('[data-range-prev]').addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() - 1, 1, 12); render(); });
    picker.querySelector('[data-range-next]').addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() + 1, 1, 12); render(); });
    grid.addEventListener('click', (event) => {
      const button = event.target.closest('[data-range-day]');
      if (!button || button.disabled) return;
      ({start, end} = choose(start, end, button.dataset.rangeDay));
      preview = ''; sync(); paint();
      if (end) close(true);
    });
    grid.addEventListener('pointerover', (event) => {
      const button = event.target.closest('[data-range-day]');
      if (button && start && !end) { preview = button.dataset.rangeDay > start ? button.dataset.rangeDay : ''; paint(); }
    });
    grid.addEventListener('pointerleave', () => { preview = ''; paint(); });
    grid.addEventListener('keydown', (event) => {
      const offsets = {ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7};
      const button = event.target.closest('[data-range-day]');
      if (!button || !offsets[event.key]) return;
      event.preventDefault();
      const date = parse(button.dataset.rangeDay);
      date.setDate(date.getDate() + offsets[event.key]);
      if (iso(date) < today) return;
      view = date; render(); grid.querySelector('[data-range-day="' + iso(date) + '"]')?.focus();
    });
    picker.querySelector('[data-range-clear]').addEventListener('click', () => { picker.karpovkaRange.setRange('', ''); close(true); });
    picker.querySelector('[data-range-close]').addEventListener('click', () => close(true));
    picker.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !panel.hidden) { event.stopPropagation(); close(true); } });
    document.addEventListener('click', (event) => { if (!picker.contains(event.target)) close(); });
    form.addEventListener('reset', () => { picker.karpovkaRange.setRange('', ''); close(); });
    picker.karpovkaRange.setRange(arrival.value, departure.value);
  });
})();
