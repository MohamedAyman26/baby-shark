// Accessible photo lightbox for the trip detail gallery.
import { openDialog, closeDialog } from './app.js';

function initGallery() {
  const gallery = document.querySelector('[data-gallery]');
  const lightbox = document.querySelector('[data-lightbox]');
  if (!gallery || !lightbox) {
    return;
  }

  const triggers = Array.from(gallery.querySelectorAll('[data-gallery-index]'));
  if (triggers.length === 0) {
    return;
  }

  const items = triggers.map((btn) => ({
    src: btn.getAttribute('data-full-src') || '',
    alt: btn.getAttribute('data-caption') || '',
  }));

  const imgEl = lightbox.querySelector('[data-lightbox-img]');
  const captionEl = lightbox.querySelector('[data-lightbox-caption]');
  const counterEl = lightbox.querySelector('[data-lightbox-counter]');
  const prevBtn = lightbox.querySelector('[data-lightbox-prev]');
  const nextBtn = lightbox.querySelector('[data-lightbox-next]');
  const isRtl = document.documentElement.dir === 'rtl';

  let currentIndex = 0;

  function renderSlide(index) {
    currentIndex = (index + items.length) % items.length;
    const item = items[currentIndex];
    if (imgEl) {
      imgEl.src = item.src;
      imgEl.alt = item.alt;
    }
    if (captionEl) {
      captionEl.textContent = item.alt;
    }
    if (counterEl) {
      counterEl.textContent = `${currentIndex + 1} / ${items.length}`;
    }
  }

  triggers.forEach((btn) => {
    btn.addEventListener('click', () => {
      const idx = Number.parseInt(btn.getAttribute('data-gallery-index') || '0', 10);
      renderSlide(Number.isNaN(idx) ? 0 : idx);
      openDialog(lightbox, btn);
    });
  });

  lightbox.querySelectorAll('[data-lightbox-close]').forEach((el) => {
    el.addEventListener('click', () => closeDialog(lightbox));
  });

  if (prevBtn) {
    prevBtn.addEventListener('click', () => renderSlide(currentIndex - 1));
  }
  if (nextBtn) {
    nextBtn.addEventListener('click', () => renderSlide(currentIndex + 1));
  }

  document.addEventListener('keydown', (event) => {
    if (lightbox.hidden) {
      return;
    }
    if (event.key === 'ArrowRight') {
      renderSlide(isRtl ? currentIndex - 1 : currentIndex + 1);
    } else if (event.key === 'ArrowLeft') {
      renderSlide(isRtl ? currentIndex + 1 : currentIndex - 1);
    }
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initGallery);
} else {
  initGallery();
}
