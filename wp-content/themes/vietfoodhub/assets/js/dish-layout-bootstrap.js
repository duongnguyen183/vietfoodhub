/* Reserve mobile Dish disclosure geometry before first paint. */
(() => {
  'use strict';
  if (!window.matchMedia) return;
  const root = document.documentElement;
  root.setAttribute('data-vfh-dish-layout-pending', '');
  const release = () => root.removeAttribute('data-vfh-dish-layout-pending');
  const watchdog = window.setTimeout(release, 4000);
  document.addEventListener('DOMContentLoaded', () => {
    window.clearTimeout(watchdog);
    release();
  }, { once: true });
})();
