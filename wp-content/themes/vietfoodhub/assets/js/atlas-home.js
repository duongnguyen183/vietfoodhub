/** Homepage Atlas animation, pinned viewport and reduced-motion behavior. */
(() => {
  'use strict';
  const atlas = document.querySelector('[data-vfh-atlas]');
  if (!atlas) return;
  const gsap = window.gsap;
  const ScrollTrigger = window.ScrollTrigger;

  const journey = atlas.querySelector('.vfh-a__journey');
  const stage = atlas.querySelector('.vfh-a__camera');
  const scenes = Array.from(atlas.querySelectorAll('[data-atlas-scene]'));
  const links = Array.from(atlas.querySelectorAll('[data-region-link]'));
  const map = atlas.querySelector('[data-map-art]');
  const pins = atlas.querySelector('.vfh-a__map-pins');
  const counter = atlas.querySelector('[data-progress-text]');
  const mapSvg = atlas.querySelector('svg.vfh-map-svg');
  const bowlOrigin = atlas.querySelector('[data-first-bowl-origin]');
  const sharedBowl = atlas.querySelector('[data-first-bowl]');
  const northHeroDesktop = atlas.querySelector('.vfh-a__scene--north .vfh-a__food--i0 .vfh-a__food-art');
  const northHeroMobile = atlas.querySelector('.vfh-a__scene--north .vfh-a__food--feature-0 .vfh-a__food-art');
  let bowlBounds = null;
  const motionButton = atlas.querySelector('[data-reduce-motion]');
  const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
  const mobileQuery = window.matchMedia('(max-width: 700px)');
  const names = ['intro', 'north', 'central', 'south'];
  // Bounded to keep the full silhouette visible, even on short laptop displays.
  // A modest, continuous camera journey. The entire country remains in the viewport.
  const camera = [
    { x: 0, y: 0, scale: 1 },
    { x: -8, y: 17, scale: 1.045 },
    { x: 4, y: -3, scale: 1.085 },
    { x: 8, y: -18, scale: 1.065 }
  ];
  let active = -1;
  let scheduled = false;
  let userReduced = false;
  let lastY = null;
  let lastX = null;
  let lastScale = null;
  let introTimeline = null;
  let introWasPlayed = false;
  let stageHeight = 0;
  let layoutMode = null;
  let scrollSync = null;

  const prefersReduced = () => userReduced || motionQuery.matches;
  // Geo and strip modules own their listeners; the scroll journey owns scene state.
  const geo = window.VFHAtlasGeo?.create(atlas, stage, mapSvg);

  // The cinematic opening happens once, never blocks links or scroll. It uses the
  // actual geographic SVG outline, not a replacement illustration or video.
  function cancelIntro() {
    if (introTimeline) {
      introTimeline.kill();
      introTimeline = null;
    }
    atlas.classList.remove('is-awakening');
    if (!mapSvg) return;
    for (const path of mapSvg.querySelectorAll('.vfh-map-outline')) {
      path.removeAttribute('stroke-dasharray');
      path.removeAttribute('stroke-dashoffset');
    }
    if (gsap) {
      if (sharedBowl) gsap.set(sharedBowl.querySelector('.vfh-a__first-bowl-picture'), { clearProps: 'opacity,transform' });
      gsap.set(mapSvg.querySelectorAll('.vfh-map-region'), { clearProps: 'opacity' });
      gsap.set(atlas.querySelectorAll('.vfh-a__reveal-inner, .vfh-a__scene--intro .vfh-a__food-art'), { clearProps: 'transform,opacity' });
    }
  }
  function beginIntro() {
    if (introWasPlayed || prefersReduced() || !mapSvg || !gsap || active !== 0) return;
    introWasPlayed = true;
    const outlines = [...mapSvg.querySelectorAll('.vfh-map-outline')];
    const regions = [...mapSvg.querySelectorAll('.vfh-map-region')];
    const heading = [...atlas.querySelectorAll('.vfh-a__scene--intro .vfh-a__reveal-inner')];
    const foodArt = sharedBowl ? [sharedBowl.querySelector('.vfh-a__first-bowl-picture')].filter(Boolean) : [];
    atlas.classList.add('is-awakening');
    for (const outline of outlines) {
      if (!outline.getTotalLength) continue;
      const len = Math.ceil(outline.getTotalLength()) + 5;
      outline.setAttribute('stroke-dasharray', String(len));
      outline.setAttribute('stroke-dashoffset', String(len));
    }
    introTimeline = gsap.timeline({ onComplete: cancelIntro });
    introTimeline.to(outlines, { attr: { 'stroke-dashoffset': 0 }, duration: .88, ease: 'power2.inOut' }, 0);
    introTimeline.fromTo(regions, { opacity: 0 }, { opacity: 1, duration: .48, stagger: .07, ease: 'power1.out' }, .23);
    introTimeline.fromTo(heading, { opacity: 0, yPercent: 95 }, { opacity: 1, yPercent: 0, duration: .56, stagger: .12, ease: 'power3.out' }, .22);
    // The LCP bowl must remain paintable from the first frame. Keep a small
    // transform-only entrance without hiding the image or changing its scale.
    introTimeline.fromTo(foodArt, { y: 8 }, { y: 0, duration: .36, ease: 'power2.out' }, 0);
  }
  // Animate the visual layers only; never overwrite the CSS transforms that
  // position the dishes within the approved desktop/mobile composition.
  function revealRegion(index) {
    if (!gsap || prefersReduced() || index === 0) return;
    const scene = scenes[index];
    if (!scene) return;
    const selector = mobileQuery.matches ? '.vfh-a__food--mobile-feature .vfh-a__food-art' : '.vfh-a__food--desktop .vfh-a__food-art';
    const arts = [...scene.querySelectorAll(selector)];
    if (!arts.length) return;
    gsap.killTweensOf(arts);
    gsap.fromTo(arts, { opacity: 0, y: 15, scale: .955 }, {
      opacity: 1, y: 0, scale: 1, duration: .39,
      stagger: { each: .034, from: 'start' }, ease: 'power2.out',
      onComplete: () => gsap.set(arts, { clearProps: 'opacity,transform' })
    });
  }

  // One R2 Phở bò DOM element, reused continuously between Intro and North.
  // The region's real WP anchor stays in place underneath, preserving direct navigation.
  function measureBowl() {
    const northHeroArt = mobileQuery.matches ? northHeroMobile : northHeroDesktop;
    if (!sharedBowl || !stage || !bowlOrigin || !northHeroArt || !atlas.classList.contains('has-shared-bowl')) return;
    const frame = stage.getBoundingClientRect();
    const from = bowlOrigin.getBoundingClientRect();
    const to = northHeroArt.getBoundingClientRect();
    if (!from.width || !to.width) return;
    bowlBounds = {
      sx: from.left - frame.left, sy: from.top - frame.top, sw: from.width,
      dx: to.left - frame.left, dy: to.top - frame.top, dw: to.width
    };
    sharedBowl.style.width = from.width + 'px';
    sharedBowl.style.height = from.height + 'px';
  }
  function updateBowl(progress) {
    if (!sharedBowl || !bowlBounds) return;
    const b = bowlBounds;
    // The morph begins after first paint and finishes before the first regional chapter settles.
    let t = Math.max(0, Math.min(1, (progress * 3 - .055) / .72));
    t = t * t * (3 - 2 * t);
    if (prefersReduced()) t = active === 0 ? 0 : 1;
    const x = b.sx + (b.dx - b.sx) * t;
    const y = b.sy + (b.dy - b.sy) * t;
    const scale = (b.sw + (b.dw - b.sw) * t) / b.sw;
    if (prefersReduced()) {
      // Even if a user stylesheet disables transforms with !important, the bowl is positioned correctly.
      sharedBowl.style.transform = 'none';
      sharedBowl.style.left = x.toFixed(1) + 'px';
      sharedBowl.style.top = y.toFixed(1) + 'px';
      sharedBowl.style.width = (b.sw * scale).toFixed(1) + 'px';
      sharedBowl.style.height = (b.sw * scale).toFixed(1) + 'px';
    } else {
      sharedBowl.style.left = '0px';
      sharedBowl.style.top = '0px';
      sharedBowl.style.width = b.sw + 'px';
      sharedBowl.style.height = b.sw + 'px';
      sharedBowl.style.transform = `translate3d(${x.toFixed(1)}px,${y.toFixed(1)}px,0) scale(${scale.toFixed(4)})`;
    }
  }
  // The regional description is in normal grid flow. Reframe the one shared
  // map and its pins to the actual available visual row, including long VI text.
  function measureVisual() {
    if (!mobileQuery.matches || active < 1 || !stage) return;
    const visual = scenes[active]?.querySelector('.vfh-a__mobile-featured');
    if (!visual) return;
    const frame = stage.getBoundingClientRect();
    const bounds = visual.getBoundingClientRect();
    stage.style.setProperty('--vfh-visual-top', `${bounds.top - frame.top}px`);
    stage.style.setProperty('--vfh-visual-height', `${bounds.height}px`);
  }
  function measure() {
    if (layoutMode !== 'pinned') return;
    stageHeight = stage ? stage.getBoundingClientRect().height : window.innerHeight;
    measureVisual();
    measureBowl();
    request();
  }
  function setupSharedBowl() {
    if (sharedBowl && stage && bowlOrigin && northHeroDesktop && northHeroMobile) {
      stage.appendChild(sharedBowl);
      atlas.classList.add('has-shared-bowl');
    }
  }
  function restoreSharedBowl() {
    if (sharedBowl && bowlOrigin && atlas.classList.contains('has-shared-bowl')) {
      bowlOrigin.appendChild(sharedBowl);
      for (const property of ['width', 'height', 'left', 'top', 'transform']) sharedBowl.style.removeProperty(property);
    }
    atlas.classList.remove('has-shared-bowl');
    bowlBounds = null;
  }
  function mobileLayoutFits() {
    if (!mobileQuery.matches) return true;
    if (!stage || stage.getBoundingClientRect().height < 540) return false;
    const frame = stage.getBoundingClientRect();
    return scenes.every((scene, index) => {
      const inner = scene.querySelector('.vfh-a__scene-inner');
      if (!inner) return true;
      const last = index === 0 ? scene.querySelector('.vfh-a__intro-copy')
        : (scene.querySelector('[data-quick-rail]') || scene.querySelector('.vfh-a__mobile-featured'));
      return !last || last.getBoundingClientRect().bottom <= frame.bottom - 4;
    });
  }
  function currentFlowScene() {
    const controls = atlas.querySelector('.vfh-a__controls');
    const threshold = Math.max( Math.min(window.innerHeight * .45, 240), (controls?.getBoundingClientRect().bottom || 0) + 8 );
    let index = 0;
    scenes.forEach((scene, i) => { if (scene.getBoundingClientRect().top <= threshold) index = i; });
    return index;
  }
  function syncLayout() {
    if (!stage || !journey) return;
    const prior = layoutMode;
    const frame = journey.getBoundingClientRect();
    const inJourney = frame.top < window.innerHeight && frame.bottom > 0;
    const previousIndex = prior === 'flow' ? currentFlowScene() : Math.max(0, active);
    // Recheck on resize/font load. Trial the grid without leaving inaccessible
    // inert chapters in the fallback mode. There is no nested vertical scroll.
    atlas.classList.add('is-enhanced');
    atlas.classList.remove('is-flow-layout');
    const fits = mobileLayoutFits();
    if (!fits) {
      if (prior !== 'flow') {
        cancelIntro();
        geo?.clear();
        geo?.hideFeedback();
        if (gsap) {
          const arts = atlas.querySelectorAll('.vfh-a__food-art');
          gsap.killTweensOf(arts);
          gsap.set(arts, { clearProps: 'opacity,transform' });
        }
      }
      layoutMode = 'flow';
      atlas.classList.remove('is-enhanced');
      atlas.classList.add('is-flow-layout');
      atlas.dataset.region = 'intro';
      restoreSharedBowl();
      for (const element of [map, pins]) {
        if (element) for (const property of ['--vfh-cam-y', '--vfh-cam-x', '--vfh-cam-scale']) element.style.removeProperty(property);
      }
      scenes.forEach((scene, i) => {
        scene.classList.toggle('is-active', i === 0);
        scene.removeAttribute('inert');
        scene.removeAttribute('aria-hidden');
      });
      links.forEach(link => link.removeAttribute('aria-current'));
      active = -1;
      if (scrollSync) {
        scrollSync.kill();
        scrollSync = null;
      }
      if (prior === 'pinned' && inJourney) scenes[previousIndex]?.scrollIntoView({ behavior: 'instant', block: 'start' });
      request();
      return;
    }
    layoutMode = 'pinned';
    if (prior !== 'pinned') {
      setupSharedBowl();
      active = -1;
      lastX = lastY = lastScale = null;
      setScene(previousIndex);
      if (prior === 'flow' && inJourney) {
        document.getElementById('vfh-scroll-' + names[previousIndex])?.scrollIntoView({ behavior: 'instant', block: 'start' });
      }
    }
    if (!scrollSync && gsap && ScrollTrigger && typeof ScrollTrigger.create === 'function') {
      gsap.registerPlugin(ScrollTrigger);
      scrollSync = ScrollTrigger.create({ trigger: journey, start: 'top top', end: 'bottom bottom', onUpdate: request, invalidateOnRefresh: true });
    }
    measure();
  }
  // Native lazy images in stacked, invisible chapters can otherwise all
  // intersect the viewport. Release each chapter once, and keep its art ready
  // for return navigation. Normal-flow/no-JS layout never uses this gate.
  function prepareSceneImages(index) {
    if (index > 0 && scenes[index]) scenes[index].classList.add('is-image-ready');
  }
  function setScene(index) {
    if (index === active) return;
    if (active === 0 && index !== 0 && introTimeline) cancelIntro();
    geo?.clear();
    geo?.hideFeedback();
    prepareSceneImages(index);
    active = index;
    const name = names[index];
    atlas.dataset.region = name;
    for (let i = 0; i < scenes.length; i++) {
      const visible = i === index;
      scenes[i].classList.toggle('is-active', visible);
      scenes[i].toggleAttribute('inert', !visible);
      scenes[i].setAttribute('aria-hidden', String(!visible));
    }
    for (const link of links) {
      if (link.dataset.regionLink === name) link.setAttribute('aria-current', 'step');
      else link.removeAttribute('aria-current');
    }
    if (counter) counter.textContent = String(index).padStart(2, '0') + ' / 03';
    measureVisual();
    if (index > 0) revealRegion(index);
  }
  function updateCamera(progress) {
    const distance = progress * 3;
    const segment = Math.min(2, Math.floor(distance));
    const t = Math.max(0, Math.min(1, distance - segment));
    const eased = t * t * (3 - 2 * t);
    const first = camera[segment];
    const next = camera[segment + 1];
    const small = mobileQuery.matches;
    const short = stageHeight < 610;
    const multiplier = (small ? .24 : short ? .48 : 1);
    const scale = prefersReduced() ? 1 : 1 + ((first.scale + (next.scale - first.scale) * eased) - 1) * multiplier;
    const y = prefersReduced() ? 0 : (first.y + (next.y - first.y) * eased) * multiplier;
    const x = prefersReduced() ? 0 : (first.x + (next.x - first.x) * eased) * multiplier;
    if (Math.abs(y - (lastY ?? Infinity)) < .12 && Math.abs(x - (lastX ?? Infinity)) < .12 && Math.abs(scale - (lastScale ?? Infinity)) < .0003) return;
    lastY = y;
    lastX = x;
    lastScale = scale;
    for (const element of [map, pins]) {
      if (!element) continue;
      element.style.setProperty('--vfh-cam-y', y.toFixed(2) + 'px');
      element.style.setProperty('--vfh-cam-x', x.toFixed(2) + 'px');
      element.style.setProperty('--vfh-cam-scale', scale.toFixed(4));
    }
  }
  function refresh() {
    scheduled = false;
    if (!journey) return;
    if (layoutMode === 'flow') {
      const name = names[currentFlowScene()];
      for (const link of links) {
        if (link.dataset.regionLink === name) link.setAttribute('aria-current', 'step');
        else link.removeAttribute('aria-current');
      }
      return;
    }
    if (layoutMode !== 'pinned') return;
    const rect = journey.getBoundingClientRect();
    const scrollable = Math.max(1, rect.height - (stageHeight || window.innerHeight));
    const progress = Math.max(0, Math.min(1, -rect.top / scrollable));
    const position = progress * 3;
    setScene(Math.min(3, Math.max(0, Math.round(position))));
    // Warm the adjacent chapter only as the visitor approaches its boundary.
    // Direct links, history and keyboard navigation release their target in setScene.
    if (position - active >= .25) prepareSceneImages(active + 1);
    if (active - position >= .25) prepareSceneImages(active - 1);
    updateCamera(progress);
    updateBowl(progress);
    if (active === 0 && !introWasPlayed && progress < .06) beginIntro();
    geo?.render();
  }
  function request() {
    if (!scheduled) {
      scheduled = true;
      window.requestAnimationFrame(refresh);
    }
  }
  // JS makes scenes exclusive. Without JS, CSS leaves all dishes readable in a regular page.
  syncLayout();
  // Commit the shared bowl position before the next paint, not a frame later.
  refresh();
  window.VFHAtlasStrip?.init(atlas, prefersReduced);
  // Enhanced Atlas uses physical scroll markers while its chapters share a pinned
  // stage. Native anchors still work if JavaScript is disabled. A deliberate jump
  // uses instant positioning so the target heading can receive focus reliably.
  function jumpToChapter(name, writeHistory = false) {
    const index = names.indexOf(name);
    const marker = layoutMode === 'flow' ? scenes[index] : document.getElementById('vfh-scroll-' + name);
    if (index < 0 || !marker) return false;
    if (writeHistory && window.location.hash !== '#vfh-region-' + name) {
      window.history.pushState(null, '', '#vfh-region-' + name);
    }
    marker.scrollIntoView({ behavior: 'instant', block: 'start' });
    if (layoutMode === 'pinned') setScene(index);
    request();
    const heading = atlas.querySelector('#vfh-title-' + name);
    if (heading) {
      // Commit visibility before focusing a newly activated chapter.
      heading.getBoundingClientRect();
      heading.focus({ preventScroll: true });
    }
    return true;
  }
  atlas.addEventListener('click', (event) => {
    const link = event.target.closest('a[href^="#vfh-region-"]');
    if (!link || !atlas.contains(link)) return;
    const name = link.getAttribute('href').slice('#vfh-region-'.length);
    if (!['north', 'central', 'south'].includes(name)) return;
    if (!document.getElementById('vfh-scroll-' + name)) return;
    event.preventDefault();
    jumpToChapter(name, true);
  });
  // Back/Forward and direct hash loads should lead to the same visible chapter.
  window.addEventListener('popstate', () => {
    // Native history restoration can reset focus after popstate; apply the
    // chapter jump after the browser finishes restoring the history entry.
    window.setTimeout(() => {
      const match = window.location.hash.match(/^#vfh-region-(north|central|south)$/);
      if (match) jumpToChapter(match[1]);
      else if (!window.location.hash) {
        const introMarker = layoutMode === 'flow' ? scenes[0] : document.getElementById('vfh-scroll-intro');
        if (introMarker) introMarker.scrollIntoView({ behavior: 'instant', block: 'start' });
        if (layoutMode === 'pinned') {
          setScene(0);
          request();
        }
        const introHeading = atlas.querySelector('#vfh-title');
        if (introHeading) introHeading.focus({ preventScroll: true });
      }
    }, 0);
  });
  window.addEventListener('load', () => {
    const match = window.location.hash.match(/^#vfh-region-(north|central|south)$/);
    if (match) jumpToChapter(match[1]);
  }, { once: true });

  motionButton?.addEventListener('click', () => {
    userReduced = !userReduced;
    atlas.dataset.reduceMotion = String(userReduced);
    motionButton.setAttribute('aria-pressed', String(userReduced));
    if (userReduced && introTimeline) cancelIntro();
    lastX = lastY = lastScale = null;
    request();
    geo?.render();
  });
  motionQuery.addEventListener?.('change', () => { if (motionQuery.matches && introTimeline) cancelIntro(); lastX = lastY = lastScale = null; request(); });
  // ScrollTrigger is used as an optional progress synchronizer; CSS sticky
  // owns the pin so mobile touch scroll remains native and predictable.
  window.addEventListener('scroll', request, { passive: true });
  window.addEventListener('resize', syncLayout, { passive: true });
  if ('ResizeObserver' in window && stage) {
    const observer = new ResizeObserver(() => {
      if (layoutMode === 'pinned' && !mobileLayoutFits()) syncLayout();
      else measure();
    });
    observer.observe(stage);
    scenes.forEach(scene => {
      const head = scene.querySelector('.vfh-a__chapter-head');
      if (head) observer.observe(head);
    });
  }
  document.fonts?.ready.then(syncLayout);
  measure();
  atlas.setAttribute('data-vfh-layout-ready', '');
  atlas.removeAttribute('data-vfh-layout-pending');
})();
