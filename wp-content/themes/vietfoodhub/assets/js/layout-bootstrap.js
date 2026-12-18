/* Reserve first-paint geometry without requiring JavaScript to read content. */
(() => {
  'use strict';
  if (!window.MutationObserver || !window.matchMedia) return;
  let pending = null;
  let watchdog = 0;
  const release = () => {
    if (!pending) return;
    if (pending.hasAttribute('data-vfh-layout-pending')) {
      pending.removeAttribute('data-vfh-layout-pending');
      pending.classList.remove('is-enhanced', 'has-shared-bowl');
      const origin = pending.querySelector('[data-first-bowl-origin]');
      const bowl = pending.querySelector('[data-first-bowl]');
      if (origin && bowl && bowl.parentNode !== origin) {
        origin.appendChild(bowl);
        for (const name of ['width', 'height', 'left', 'top', 'transform']) bowl.style.removeProperty(name);
      }
      pending.querySelectorAll('[data-atlas-scene]').forEach((scene, index) => {
        scene.removeAttribute('inert');
        scene.removeAttribute('aria-hidden');
        scene.classList.toggle('is-active', index === 0);
      });
      if (pending.matches('[data-vfh-atlas]')) pending.dataset.region = 'intro';
    }
    window.clearTimeout(watchdog);
    pending = null;
  };
  const observer = new MutationObserver(() => {
    const atlas = document.querySelector('[data-vfh-atlas]');
    const recipes = document.querySelector('main.vfh-recipes');
    if (!atlas && !recipes) return;
    observer.disconnect();
    if ((atlas || recipes).hasAttribute('data-vfh-layout-ready')) return;
    // Very short phone viewports start in readable flow; the full runtime
    // still validates content fit, including font changes and admin toolbars.
    if (atlas && !window.matchMedia('(min-width: 701px), (min-height: 605px)').matches) return;
    pending = atlas || recipes;
    pending.setAttribute('data-vfh-layout-pending', '');
    if (atlas) atlas.classList.add('is-enhanced');
    watchdog = window.setTimeout(release, 4000);
  });
  observer.observe(document.documentElement, { childList: true, subtree: true });
  // If a runtime is missing/blocked, restore ordinary links and readable flow.
  document.addEventListener('DOMContentLoaded', () => { observer.disconnect(); release(); }, { once: true });
  // Early interaction must not require an uninitialized Atlas scroll handler.
  document.addEventListener('click', event => {
    if (pending && pending.hasAttribute('data-vfh-layout-pending') && pending.contains(event.target)) release();
  }, true);
})();
