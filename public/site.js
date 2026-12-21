const menu = document.querySelector('#menu');
const catalogForm = document.querySelector('.catalog-filter');
const searchButton = catalogForm?.querySelector('button[type=submit], button:not([type])');
catalogForm?.addEventListener('submit', () => {
  catalogForm.setAttribute('aria-busy', 'true');
  if (searchButton) {
    searchButton.textContent = 'Mencari…';
    searchButton.disabled = true;
  }
});
window.addEventListener('pageshow', () => {
  catalogForm?.removeAttribute('aria-busy');
  if (searchButton) {
    searchButton.textContent = 'Cari';
    searchButton.disabled = false;
  }
});
const nav = document.querySelector('.nav-links');
function closeMenu() {
  nav?.classList.remove('open');
  menu?.setAttribute('aria-expanded', 'false');
  if (menu) menu.textContent = '☰';
}
menu?.addEventListener('click', () => {
  const open = nav.classList.toggle('open');
  menu.setAttribute('aria-expanded', String(open));
  menu.textContent = open ? '×' : '☰';
});
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && nav?.classList.contains('open')) {
    closeMenu();
    menu?.focus();
  }
});
nav?.addEventListener('click', event => {
  if (event.target.closest('a')) closeMenu();
});
document.querySelectorAll('[data-video-thumbnail]').forEach(image => {
  const markUnavailable = () => image.parentElement.classList.add('thumbnail-unavailable');
  image.addEventListener('error', markUnavailable);
  if (image.complete && image.naturalWidth === 0) markUnavailable();
});
const tabs = document.querySelectorAll('[data-preview]');
tabs.forEach(tab => tab.addEventListener('click', () => {
  tabs.forEach(other => {
    other.setAttribute('aria-pressed', String(tab === other));
    document.getElementById('preview-' + other.dataset.preview).hidden = tab !== other;
  });
}));
const hero = document.querySelector('[data-photos]');
if (hero) {
  const photos = JSON.parse(hero.dataset.photos);
  const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  async function rotate() {
    let visible = hero;
    let buffer = new Image();
    buffer.alt = '';
    buffer.className = 'hero-fade-image';
    hero.after(buffer);
    let index = 0;
    await hero.decode().catch(() => {});
    await wait(3000);
    while (hero.isConnected) {
      index = (index + 1) % photos.length;
      if (photos[index] === visible.getAttribute('src')) continue;
      buffer.src = photos[index];
      try {
        await buffer.decode();
      } catch {
        await wait(2000);
        continue;
      }
      if (document.hidden) {
        await new Promise(resolve => document.addEventListener('visibilitychange', resolve, { once: true }));
      }
      // Fade both layers together, with the outgoing photo above the incoming one.
      buffer.style.transition = 'none';
      buffer.classList.remove('is-visible');
      buffer.style.zIndex = '0';
      visible.style.zIndex = '1';
      await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
      buffer.style.transition = '';
      buffer.classList.add('is-visible');
      visible.classList.remove('is-visible');
      const transitions = buffer.getAnimations();
      await Promise.allSettled([...transitions, ...visible.getAnimations()].map(animation => animation.finished));
      visible.style.transition = 'none';
      void visible.offsetWidth;
      visible.style.transition = '';
      [visible, buffer] = [buffer, visible];
      await wait(reduced.matches ? 11000 : 4000);
    }
  }
  if (new Set(photos).size > 1) rotate();
}

const album = document.querySelector('[data-album]');
const viewer = document.querySelector('.album-viewer');
if (album && viewer && typeof viewer.showModal === 'function') {
  const photos = Array.from(album.querySelectorAll('[data-album-photo]'));
  let index = 0;
  const show = i => {
    index = (i + photos.length) % photos.length;
    viewer.querySelector('img').src = photos[index].href;
    viewer.querySelector('[data-count]').textContent = (index + 1) + ' / ' + photos.length;
  };
  photos.forEach((photo, i) => photo.addEventListener('click', event => {
    event.preventDefault();
    show(i);
    viewer.showModal();
  }));
  viewer.querySelector('[data-close]').onclick = () => viewer.close();
  viewer.querySelector('[data-prev]').onclick = () => show(index - 1);
  viewer.querySelector('[data-next]').onclick = () => show(index + 1);
  viewer.addEventListener('keydown', event => {
    if (event.key === 'ArrowLeft') show(index - 1);
    if (event.key === 'ArrowRight') show(index + 1);
  });
}
