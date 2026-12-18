/* Sticky region navigation using the measured header height. */
(() => {
  'use strict';
  const collection = document.querySelector('[data-vfh-dishes]');
  const header = document.querySelector('[data-header]');
  const jump = collection?.querySelector('.vfh-dishes-jump');
  if (!collection || !header || !jump) return;

  const links = [...jump.querySelectorAll('[data-vfh-jump]')];
  const regions = links.map(link => ({
    link,
    section: document.getElementById('vfh-dishes-region-' + link.dataset.vfhJump)
  })).filter(({ section }) => Boolean(section));
  if (!regions.length) return;

  let scheduled = false;
  let lastOffset = -1;
  let lastJumpHeight = -1;
  const update = () => {
    scheduled = false;
    // header.bottom already includes the visible WP Admin Bar and real
    // responsive header height, including while the mobile toolbar scrolls away.
    const offset = Math.max(0, Math.ceil(header.getBoundingClientRect().bottom));
    const jumpHeight = Math.ceil(jump.getBoundingClientRect().height);
    if (offset !== lastOffset) {
      collection.style.setProperty('--vfh-dish-sticky-top', offset + 'px');
      lastOffset = offset;
    }
    if (jumpHeight !== lastJumpHeight) {
      collection.style.setProperty('--vfh-dish-jump-height', jumpHeight + 'px');
      lastJumpHeight = jumpHeight;
    }
    // Set the active region by its heading's actual viewport position. This
    // stays correct after resize, admin-bar changes and native hash scrolling.
    // WordPress reserves a top html margin for its admin toolbar. Native
    // hash scrolling includes that margin even once mobile admin UI leaves
    // the viewport, so include it when deciding which region is current.
    const htmlTop = parseFloat(window.getComputedStyle(document.documentElement).marginTop) || 0;
    const threshold = offset + jumpHeight + 22 + htmlTop;
    let current = null;
    for (const region of regions) {
      if (region.section.getBoundingClientRect().top <= threshold) {
        current = region;
      }
    }
    regions.forEach(({ link }) => {
      if (current && link === current.link) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    });
  };
  const schedule = () => {
    if (scheduled) return;
    scheduled = true;
    window.requestAnimationFrame(update);
  };
  window.addEventListener('scroll', schedule, { passive: true });
  window.addEventListener('resize', schedule, { passive: true });
  window.addEventListener('pageshow', schedule);
  window.addEventListener('hashchange', schedule);
  if ('ResizeObserver' in window) {
    const observer = new ResizeObserver(schedule);
    observer.observe(header);
    observer.observe(jump);
  }
  update();
})();

/* R17.6 — Progressive regional disclosure. No cards are hidden in server HTML.
 * Independent of sticky navigation; search/filtered/paginated results have no control. */
(() => {
  'use strict';
  const collection = document.querySelector('[data-vfh-dishes]');
  if (!collection || !window.matchMedia) return;
  const mobile = window.matchMedia('(max-width: 760px)');
  const groups = [...collection.querySelectorAll('[data-vfh-region-more]')].map(button => {
    const grid = document.getElementById(button.getAttribute('aria-controls'));
    const extra = grid ? [...grid.children].filter(card => card.classList.contains('vfh-dishes-card')).slice(4) : [];
    return { button, extra, expanded: false };
  }).filter(group => group.extra.length);
  const sync = group => {
    // Do not hide the focused card or the focused disclosure on viewport changes.
    const active = document.activeElement;
    if (mobile.matches && group.extra.some(card => card.contains(active))) group.expanded = true;
    const collapsed = mobile.matches && !group.expanded;
    group.extra.forEach(card => { card.hidden = collapsed; });
    group.button.setAttribute('aria-expanded', String(!collapsed));
    if (!collapsed && group.button === active) {
      const first = group.extra.find(card => card.matches('a[href]'));
      if (first) first.focus();
    }
    group.button.hidden = !collapsed;
  };
  const update = () => groups.forEach(sync);
  groups.forEach(group => {
    group.button.addEventListener('click', () => {
      group.expanded = true;
      sync(group);
    });
  });
  if (mobile.addEventListener) mobile.addEventListener('change', update);
  else if (mobile.addListener) mobile.addListener(update);
  window.addEventListener('pageshow', update);
  update();
  document.documentElement.removeAttribute('data-vfh-dish-layout-pending');
})();
