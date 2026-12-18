/* Dish ingredient explorer and active section tracking. */
(() => {
  'use strict';
  const panel = document.querySelector('[data-dish-ingredient-panel]');
  const stage = document.querySelector('[data-dish-ingredient-stage]');
  if (panel) {
    const buttons = [...panel.querySelectorAll('[data-dish-ingredient]')];
    const label = panel.querySelector('[data-dish-ing-name]');
    const description = panel.querySelector('[data-dish-ing-note]');
    const frames = [...(stage?.querySelectorAll('[data-dish-ingredient-frame]') || [])];
    if (buttons.length && label && description) {
      function choose(button) {
        const index = buttons.indexOf(button);
        if (index < 0) return;
        buttons.forEach(item => {
          const active = item === button;
          item.classList.toggle('is-active', active);
          item.setAttribute('aria-pressed', String(active));
        });
        label.textContent = button.querySelector('.ing-main')?.textContent || '';
        description.textContent = button.dataset.note || '';
        frames.forEach((frame, i) => {
          frame.hidden = i !== index;
          frame.classList.toggle('is-current', i === index);
        });
      }
      buttons.forEach((button, index) => {
        button.addEventListener('click', () => choose(button));
        button.addEventListener('keydown', event => {
          if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
          event.preventDefault();
          const delta = event.key === 'ArrowDown' ? 1 : -1;
          const next = buttons[(index + delta + buttons.length) % buttons.length];
          next.focus();
          choose(next);
        });
      });
    }
  }

  const nav = document.querySelector('.vfh-dish .chapter-nav');
  if (!nav || !('IntersectionObserver' in window)) return;
  const links = [...nav.querySelectorAll('a[href^="#dish-"]')];
  const sections = links.map(a => document.querySelector(a.getAttribute('href')));
  const visible = new Map();
  function activate() {
    const candidates = sections.filter(section => section && visible.get(section.id));
    if (!candidates.length) return;
    const selected = candidates.slice().sort((a, b) => Math.abs(a.getBoundingClientRect().top - 170) - Math.abs(b.getBoundingClientRect().top - 170))[0];
    links.forEach(link => {
      if (link.hash === `#${selected.id}`) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    });
  }
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => visible.set(entry.target.id, entry.isIntersecting));
    activate();
  }, { rootMargin: '-125px 0px -55% 0px', threshold: 0 });
  sections.filter(Boolean).forEach(section => observer.observe(section));
  links.forEach(link => link.addEventListener('click', () => {
    links.forEach(a => a.removeAttribute('aria-current'));
    link.setAttribute('aria-current', 'location');
  }));
})();
