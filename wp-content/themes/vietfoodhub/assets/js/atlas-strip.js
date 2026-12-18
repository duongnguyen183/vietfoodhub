/** Accessible controls for the mobile Dish strip. */
(() => {
  'use strict';
  window.VFHAtlasStrip = Object.freeze({ init(atlas, prefersReduced) {
  const stripButtons = Array.from(atlas.querySelectorAll('[data-strip-nav]'));

  // Mobile strip is swipeable, but also has one real, accessible next/back
  // button to make horizontal discovery evident without a large tutorial.
  for (const button of stripButtons) {
    const track = atlas.querySelector('#' + button.getAttribute('aria-controls'));
    if (!track) continue;
    const update = () => {
      const max = Math.max(0, track.scrollWidth - track.clientWidth);
      const canScroll = max > 3;
      button.hidden = !canScroll;
      // Do not ask users to swipe when every item is already visible (e.g.
      // a wide mobile or narrow-tablet viewport with six small dishes).
      const swipeHint = button.parentElement?.querySelector('.vfh-a__swipe-hint');
      if (swipeHint) swipeHint.hidden = !canScroll;
      const back = canScroll && track.scrollLeft >= max - 3;
      button.dataset.direction = back ? 'back' : 'next';
      button.querySelector('span').textContent = back ? '←' : '→';
      button.setAttribute('aria-label', back ? button.dataset.prevLabel : button.dataset.nextLabel);
    };
    const step = () => {
      const item = track.querySelector('.vfh-a__food--thumb');
      const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      return item ? (item.getBoundingClientRect().width + gap) * 2 : track.clientWidth * .7;
    };
    button.addEventListener('click', () => {
      const distance = step() * (button.dataset.direction === 'back' ? -1 : 1);
      track.scrollBy({ left: distance, behavior: prefersReduced() ? 'instant' : 'smooth' });
    });
    track.addEventListener('keydown', e => {
      if (e.target !== track || !['ArrowLeft', 'ArrowRight'].includes(e.key)) return;
      e.preventDefault();
      track.scrollBy({ left: step() * (e.key === 'ArrowLeft' ? -1 : 1), behavior: prefersReduced() ? 'instant' : 'smooth' });
    });
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update, { passive: true });
    update();
  }


  }});
})();
