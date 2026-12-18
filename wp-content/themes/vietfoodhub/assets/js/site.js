/* VietFoodHub frontend: navigation and optional scroll reveal. No legacy Hero Slider. */
(() => {
  'use strict';
  const header = document.querySelector('[data-header]');
  const toggle = document.querySelector('[data-menu-toggle]');
  const nav = document.querySelector('#main-nav');
  let scheduled = false;
  if (header) {
    const update = () => { header.classList.toggle('is-scrolled', window.scrollY > 40); scheduled = false; };
    window.addEventListener('scroll', () => {
      if (!scheduled) {
        requestAnimationFrame(update);
        scheduled = true;
      }
    }, { passive: true });
    update();
  }
  if (toggle && nav) {
    const close = () => { nav.classList.remove('is-open'); toggle.setAttribute('aria-expanded', 'false'); };
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', String(open));
      nav.classList.toggle('is-open', open);
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) {
        close();
        toggle.focus();
      }
    });
    nav.addEventListener('click', e => { if (e.target.closest('a')) close(); });
    const mobileMenuQuery = window.matchMedia('(max-width: 700px)');
    const syncMenuBreakpoint = () => { if (!mobileMenuQuery.matches) close(); };
    if (mobileMenuQuery.addEventListener) mobileMenuQuery.addEventListener('change', syncMenuBreakpoint);
    else if (mobileMenuQuery.addListener) mobileMenuQuery.addListener(syncMenuBreakpoint);
  }
  const gsap = window.gsap;
  if (!gsap || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if (window.ScrollTrigger) {
    gsap.registerPlugin(window.ScrollTrigger);
    gsap.utils.toArray('[data-reveal]').forEach(el => {
      gsap.from(el, {
        scrollTrigger: { trigger: el, start: 'top 93%', once: true },
        y: 20, duration: .6, ease: 'power2.out', clearProps: 'transform'
      });
    });
  }
})();
