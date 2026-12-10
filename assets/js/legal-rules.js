(() => {
  const content = document.querySelector('[data-rules-content]');
  const sidebar = document.querySelector('[data-rules-sidebar]');
  const toc = document.querySelector('[data-rules-toc]');
  if (!content || !sidebar || !toc) return;
  let headings = [...content.querySelectorAll('h2, h3')];
  // Поддержка перенесённых правил старого сайта, где пункты ещё не стали заголовками.
  if (!headings.length) {
    headings = [...content.querySelectorAll('p, div')].filter(node =>
      /^\d+\.\s/.test(node.textContent.trim()) && !node.querySelector('p, div')
    );
  }
  if (!headings.length) return;
  const links = new Map();
  headings.forEach((heading, index) => {
    if (!heading.id) {
      let id = `rules-section-${index + 1}`;
      while (document.getElementById(id)) id += '-item';
      heading.id = id;
    }
    heading.classList.add('legal-rules-anchor');
    const item = document.createElement('li');
    const link = document.createElement('a');
    link.href = '#' + encodeURIComponent(heading.id);
    const text = heading.textContent.trim();
    link.textContent = /^H[23]$/.test(heading.tagName) ? text : (text.length > 100 ? text.slice(0, 100) + '…' : text);
    if (heading.tagName === 'H3') item.classList.add('is-subsection');
    item.append(link);
    toc.append(item);
    links.set(heading, link);
    link.addEventListener('click', event => {
      event.preventDefault();
      heading.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'start' });
      history.replaceState(null, '', '#' + encodeURIComponent(heading.id));
      heading.setAttribute('tabindex', '-1');
      heading.focus({ preventScroll: true });
    });
  });
  sidebar.hidden = false;
  const activate = heading => {
    links.forEach((link, target) => {
      if (target === heading) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    });
    const active = links.get(heading);
    if (active) {
      const listBounds = toc.getBoundingClientRect();
      const linkBounds = active.getBoundingClientRect();
      if (linkBounds.top < listBounds.top || linkBounds.bottom > listBounds.bottom) toc.scrollTop += linkBounds.top - listBounds.top - 40;
    }
  };
  activate(headings[0]);
  let scheduled = false;
  addEventListener('scroll', () => {
    if (scheduled) return;
    scheduled = true;
    requestAnimationFrame(() => {
      let current = headings[0];
      for (const heading of headings) {
        if (heading.getBoundingClientRect().top <= 160) current = heading;
        else break;
      }
      activate(current);
      scheduled = false;
    });
  }, { passive: true });
})();
