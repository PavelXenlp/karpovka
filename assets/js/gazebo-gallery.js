(() => {
  const initialize = () => {
  document.querySelectorAll('[data-gazebo-gallery]').forEach(gallery => {
    if (gallery.dataset.galleryReady) return;
    const track = gallery.querySelector('.c-bath-detail__gallery-track');
    const slides = [...gallery.querySelectorAll('.c-bath-detail__gallery-slide')];
    if (!track || !slides.length) return;
    gallery.dataset.galleryReady = '1';
    gallery.setAttribute('role', 'region');
    gallery.setAttribute('aria-label', 'Фотографии беседки');
    gallery.tabIndex = 0;
    gallery.querySelectorAll('button').forEach(button => { button.disabled = slides.length < 2; });
    slides.forEach(slide => slide.querySelectorAll('img').forEach(img => { img.draggable = false; }));
    let current = 0;
    const show = index => {
      current = (index + slides.length) % slides.length;
      track.style.transform = `translateX(-${current * 100}%)`;
      slides.forEach((slide, i) => slide.setAttribute('aria-hidden', String(i !== current)));
    };
    gallery.querySelector('.c-bath-detail__gallery-prev')?.addEventListener('click', () => show(current - 1));
    gallery.querySelector('.c-bath-detail__gallery-next')?.addEventListener('click', () => show(current + 1));
    gallery.addEventListener('keydown', event => {
      if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
      event.preventDefault();
      show(current + (event.key === 'ArrowLeft' ? -1 : 1));
    });
    let start = null;
    gallery.addEventListener('pointerdown', event => {
      if (event.target.closest('button') || !event.isPrimary) return;
      start = { x: event.clientX, y: event.clientY, id: event.pointerId };
      gallery.setPointerCapture(event.pointerId);
    });
    gallery.addEventListener('pointerup', event => {
      if (!start || start.id !== event.pointerId) return;
      const dx = event.clientX - start.x, dy = event.clientY - start.y;
      start = null;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) show(current + (dx < 0 ? 1 : -1));
    });
    gallery.addEventListener('pointercancel', () => { start = null; });
    show(0);
  });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
  else initialize();
})();
