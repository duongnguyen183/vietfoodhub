/* Mobile Recipe disclosure without changing server pagination. */
(() => {
  'use strict';
  const list = document.querySelector('[data-vfh-recipe-list]');
  const button = document.querySelector('[data-vfh-recipe-more]');
  const count = document.querySelector('[data-vfh-recipes-count-value]');
  const release = () => {
    const archive = document.querySelector('main.vfh-recipes');
    if (!archive) return;
    archive.setAttribute('data-vfh-layout-ready', '');
    archive.removeAttribute('data-vfh-layout-pending');
  };
  if (!list || !button || !count || !window.matchMedia) {
    release();
    return;
  }

  const cards = [...list.querySelectorAll(':scope > .vfh-recipes-item')];
  const visibleCount = 6;
  if (cards.length <= visibleCount) {
    release();
    return;
  }

  const viewport = window.matchMedia('(max-width: 699px)');
  let expanded = false;
  const render = () => {
    const compact = viewport.matches && !expanded;
    cards.slice(visibleCount).forEach(card => { card.hidden = compact; });
    button.hidden = !viewport.matches;
    button.setAttribute('aria-expanded', String(!compact));
    button.textContent = compact
      ? button.dataset.expandLabel.replace('%d', String(cards.length - visibleCount))
      : button.dataset.collapseLabel;
    count.textContent = compact ? count.dataset.collapsedLabel : count.dataset.fullLabel;
  };

  button.addEventListener('click', () => {
    expanded = !expanded;
    render();
  });
  if (viewport.addEventListener) viewport.addEventListener('change', render);
  else if (viewport.addListener) viewport.addListener(render);
  render();
  // Swap the temporary CSS gate for native hidden attributes atomically.
  release();
})();
